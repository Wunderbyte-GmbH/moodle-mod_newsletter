<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace mod_newsletter\local\render;

use mod_newsletter\local\placeholders;
use mod_newsletter\local\section\issue_sections;
use mod_newsletter\local\section\section;
use mod_newsletter\newsletter;
use mod_newsletter\userfilter;
use moodle_url;
use stdClass;

/**
 * Renders section issues as email-safe html documents with a plain text version.
 *
 * The same renderer serves the preview, the read page and the mails. Every section is rendered
 * once per renderer and language; per recipient only the visible sections are put together, in
 * the recipient's language, the unsubscribe link added and the placeholders replaced.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class issue_renderer {
    /** @var render_context the newsletter, issue and style. */
    private $context;

    /** @var array[] by language: the rendered sections in order (section, html, text, content). */
    private $rendered = [];

    /** @var array[] by section id: user id => whether the user is in the section's audience. */
    private $audiences = [];

    /**
     * Create the renderer of an issue.
     *
     * @param newsletter $newsletter the newsletter
     * @param stdClass $issue the issue
     */
    public function __construct(newsletter $newsletter, stdClass $issue) {
        $this->context = render_context::for_issue($newsletter, $issue);
    }

    /**
     * The render context.
     *
     * @return render_context
     */
    public function get_context(): render_context {
        return $this->context;
    }

    /**
     * Render the issue as a whole, or as a recipient gets it.
     *
     * @param stdClass|null $recipient the recipient: their sections, placeholders and unsubscribe link;
     *      null for all sections as written
     * @param bool $unsublink whether a recipient gets the unsubscribe link
     * @param bool $requirecontent whether to return null when the recipient would get no content section
     * @return rendered_issue|null null when the recipient would get no content section
     */
    public function render(?stdClass $recipient = null, bool $unsublink = true, bool $requirecontent = true): ?rendered_issue {
        $lang = $recipient ? self::get_language($recipient) : null;
        if ($lang === null) {
            return $this->render_in_current_language($recipient, $unsublink, $requirecontent);
        }
        $previous = force_current_language($lang);
        try {
            return $this->render_in_current_language($recipient, $unsublink, $requirecontent);
        } finally {
            force_current_language($previous);
        }
    }

    /**
     * The language of a recipient, when it is installed and not the current language.
     *
     * @param stdClass $recipient the recipient
     * @return string|null
     */
    private static function get_language(stdClass $recipient): ?string {
        $lang = (string) ($recipient->lang ?? '');
        if ($lang === '' || $lang === current_language() || !get_string_manager()->translation_exists($lang, false)) {
            return null;
        }
        return $lang;
    }

    /**
     * Render the issue in the current language.
     *
     * @param stdClass|null $recipient see render()
     * @param bool $unsublink see render()
     * @param bool $requirecontent see render()
     * @return rendered_issue|null
     */
    private function render_in_current_language(?stdClass $recipient, bool $unsublink, bool $requirecontent): ?rendered_issue {
        $visible = [];
        $hascontent = false;
        foreach ($this->get_rendered_sections() as $rendered) {
            if ($recipient && !$this->in_audience($rendered->section, (int) $recipient->id)) {
                continue;
            }
            $visible[] = $rendered;
            $hascontent = $hascontent || $rendered->content;
        }
        if ($recipient && $requirecontent && !$hascontent) {
            return null;
        }

        $unsubscribe = null;
        if ($recipient && $unsublink) {
            $unsubscribe = $this->get_unsubscribe($recipient);
        }
        $html = $this->layout(implode("\n", array_column($visible, 'html')), $unsubscribe);
        $text = implode("\n\n", array_filter(array_column($visible, 'text'), 'strlen'));
        if ($unsubscribe) {
            $text .= "\n\n-- \n" . $unsubscribe['label'] . ': ' . $unsubscribe['url'];
        }

        if ($recipient) {
            $values = placeholders::get_values(
                $this->context->get_newsletter(),
                $this->context->get_issue(),
                $recipient
            );
            $html = placeholders::replace_html($html, $values);
            $text = placeholders::replace_text($text, $values);
        }
        return new rendered_issue($html, trim($text));
    }

    /**
     * Render one section as a document of its own, for previews.
     *
     * @param section $section the section
     * @return rendered_issue
     */
    public function render_section(section $section): rendered_issue {
        $rendered = $this->render_one($section);
        if (!$rendered) {
            return new rendered_issue($this->layout('', null), '');
        }
        return new rendered_issue($this->layout($rendered->html, null), $rendered->text);
    }

    /**
     * Find out for many recipients at once which sections they see.
     *
     * @param int[] $userids the recipients
     * @return void
     */
    public function prime_audiences(array $userids): void {
        foreach ($this->get_rendered_sections() as $rendered) {
            $section = $rendered->section;
            if (!$section->has_audience()) {
                continue;
            }
            $id = (int) $section->get('id');
            $matching = array_flip(userfilter::filter_userids($section->get('userfilter'), $userids));
            foreach ($userids as $userid) {
                $this->audiences[$id][(int) $userid] = isset($matching[(int) $userid]);
            }
        }
    }

    /**
     * Whether a user is in the audience of a section.
     *
     * @param section $section the section
     * @param int $userid the user
     * @return bool
     */
    private function in_audience(section $section, int $userid): bool {
        if (!$section->has_audience()) {
            return true;
        }
        $id = (int) $section->get('id');
        if (!isset($this->audiences[$id][$userid])) {
            $this->prime_audiences([$userid]);
        }
        return $this->audiences[$id][$userid];
    }

    /**
     * The sections of the issue, each rendered once in the current language.
     *
     * @return stdClass[]
     */
    private function get_rendered_sections(): array {
        $lang = current_language();
        if (!isset($this->rendered[$lang])) {
            $this->rendered[$lang] = [];
            foreach (issue_sections::load_sections((int) $this->context->get_issue()->id) as $section) {
                if ($rendered = $this->render_one($section)) {
                    $this->rendered[$lang][] = $rendered;
                }
            }
        }
        return $this->rendered[$lang];
    }

    /**
     * Render a section wrapped in its table row.
     *
     * @param section $section the section
     * @return stdClass|null section, html, text and content; null for sections of unknown types
     */
    private function render_one(section $section): ?stdClass {
        $type = $section->get_section_type();
        if (!$type) {
            debugging('Newsletter section ' . $section->get('id') . ' has the unknown type ' . $section->get('type')
                . '; it is left out.', DEBUG_DEVELOPER);
            return null;
        }
        $variant = $type->resolve_variant((string) $section->get('variant'));
        $html = $this->context->get_output()->render_from_template('mod_newsletter/email/section', [
            'type' => $type->get_name(),
            'variant' => $variant,
            'html' => $type->render($section, $this->context),
            'theme' => $this->context->get_tokens(),
        ]);
        return (object) [
            'section' => $section,
            'html' => $html,
            'text' => trim($type->get_plain_text($section, $this->context)),
            'content' => $type->is_content(),
        ];
    }

    /**
     * The unsubscribe link of a recipient, unless subscriptions are forced.
     *
     * @param stdClass $recipient the recipient
     * @return array|null url and label
     */
    private function get_unsubscribe(stdClass $recipient): ?array {
        $newsletter = $this->context->get_newsletter();
        if ($newsletter->get_instance()->subscriptionmode == NEWSLETTER_SUBSCRIPTION_MODE_FORCED) {
            return null;
        }
        $url = new moodle_url('/mod/newsletter/subscribe.php', [
            'id' => $newsletter->get_course_module()->id,
            NEWSLETTER_PARAM_USER => $recipient->id,
            NEWSLETTER_PARAM_HASH => $newsletter->get_unsubscribe_token((int) $recipient->id),
        ]);
        return [
            'url' => $url->out(false),
            'label' => get_string('unsubscribe_link_text', 'mod_newsletter'),
        ];
    }

    /**
     * Put sections into the html document of the template style.
     *
     * @param string $sections the rendered sections
     * @param array|null $unsubscribe the unsubscribe link
     * @return string
     */
    private function layout(string $sections, ?array $unsubscribe): string {
        return $this->context->get_output()->render_from_template('mod_newsletter/email/layout', [
            'lang' => current_language(),
            'title' => format_string($this->context->get_issue()->title ?? ''),
            'sections' => $sections,
            'unsubscribe' => $unsubscribe,
            'theme' => $this->context->get_tokens(),
        ]);
    }
}
