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

namespace mod_newsletter\local\section;

use mod_newsletter\local\render\render_context;
use mod_newsletter\newsletter;

/**
 * A kind of newsletter section, such as an article or a call to action.
 *
 * Other plugins add their own types through the \mod_newsletter\hook\section_types hook. A type
 * renders its sections with a Mustache template per variant, mod_newsletter/email/{name}_{variant}
 * by default. Templates get the type's export plus the template style tokens as "theme"; they must
 * use email-safe markup: tables for layout and inline styles.
 *
 * Data a section shows at send time, such as calendar events, is loaded in export_for_template():
 * the renderer calls it once per issue, never per recipient.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class type {
    /**
     * The name the type is stored with: lower case letters, digits and underscores, starting with a letter.
     *
     * Types of other plugins should start with their frankenstyle name, e.g. mod_booking_options.
     *
     * @return string
     */
    abstract public function get_name(): string;

    /**
     * The name shown to authors.
     *
     * @return string
     */
    abstract public function get_label(): string;

    /**
     * The layout variants: id => label. The first one is the default.
     *
     * @return string[]
     */
    abstract public function get_variants(): array;

    /**
     * The content of a new section.
     *
     * @return array
     */
    abstract public function get_default_data(): array;

    /**
     * Add the fields of the content to the section form.
     *
     * Field names are the content keys. Rich text fields (see get_editor_fields()) are added with
     * add_editor(), images (see get_image_fields()) with add_image().
     *
     * @param \MoodleQuickForm $mform the form
     * @param \context $context the module context
     * @return void
     */
    abstract public function define_form(\MoodleQuickForm $mform, \context $context): void;

    /**
     * The template context of a section.
     *
     * @param section $section the section
     * @param render_context $context the newsletter, issue and template style being rendered
     * @return array
     */
    abstract public function export_for_template(section $section, render_context $context): array;

    /**
     * The plain text version of a section.
     *
     * @param section $section the section
     * @param render_context $context the newsletter, issue and template style being rendered
     * @return string
     */
    abstract public function get_plain_text(section $section, render_context $context): string;

    /**
     * The id of the default variant.
     *
     * @return string
     */
    public function get_default_variant(): string {
        return (string) array_key_first($this->get_variants());
    }

    /**
     * A known variant: the given one, or the default.
     *
     * @param string $variant a stored variant
     * @return string
     */
    public function resolve_variant(string $variant): string {
        return array_key_exists($variant, $this->get_variants()) ? $variant : $this->get_default_variant();
    }

    /**
     * Whether sections of this type are content. Recipients who would only get non-content sections,
     * like header and footer, get no mail.
     *
     * @return bool
     */
    public function is_content(): bool {
        return true;
    }

    /**
     * The content of a new section of an issue of the newsletter, e.g. with the newsletter's defaults.
     *
     * @param newsletter $newsletter the newsletter
     * @return array
     */
    public function get_initial_data(newsletter $newsletter): array {
        return $this->get_default_data();
    }

    /**
     * Content keys holding rich text, edited with the editor and with files in the section file area.
     *
     * @return string[]
     */
    public function get_editor_fields(): array {
        return [];
    }

    /**
     * Content keys holding the file manager of an image in the section image file area.
     *
     * @return string[]
     */
    public function get_image_fields(): array {
        return [];
    }

    /**
     * Form data of a section's content, for fields that are edited differently than stored.
     *
     * Editors and images are prepared by the form itself.
     *
     * @param array $content the content
     * @return array
     */
    public function prepare_form_data(array $content): array {
        return $content;
    }

    /**
     * Content from submitted form data; the reverse of prepare_form_data().
     *
     * @param array $formdata the form data, editors and images already handled
     * @return array
     */
    public function process_form_data(array $formdata): array {
        return $formdata;
    }

    /**
     * Check content before it is saved.
     *
     * @param array $data the content
     * @return string[] error messages by content key
     */
    public function validate(array $data): array {
        return [];
    }

    /**
     * The template of a variant.
     *
     * @param string $variant a known variant
     * @return string
     */
    public function get_template(string $variant): string {
        return 'mod_newsletter/email/' . $this->get_name() . '_' . $variant;
    }

    /**
     * Render a section.
     *
     * @param section $section the section
     * @param render_context $context the newsletter, issue and template style being rendered
     * @return string html
     */
    public function render(section $section, render_context $context): string {
        $variant = $this->resolve_variant((string) $section->get('variant'));
        $data = $this->export_for_template($section, $context);
        $data['theme'] = $context->get_tokens();
        return $context->get_output()->render_from_template($this->get_template($variant), $data);
    }

    /**
     * A title for lists: the content's title, or else the type label.
     *
     * @param section $section the section
     * @return string plain text
     */
    public function get_title(section $section): string {
        $title = trim(strip_tags((string) ($section->get_content()['title'] ?? '')));
        return $title !== '' ? $title : $this->get_label();
    }

    /**
     * A short plain text summary of the content, for the composer.
     *
     * @param section $section the section
     * @return string
     */
    public function get_summary(section $section): string {
        $texts = [];
        foreach ($section->get_content() as $value) {
            if (is_string($value) && !preg_match('~^https?://~', $value)) {
                $texts[] = trim(html_to_text($value, 0, false));
            }
        }
        return shorten_text(trim(preg_replace('/\s+/', ' ', implode(' ', $texts))), 120);
    }

    /**
     * Add a rich text field: an editor named {key}_editor, with files in the section file area.
     *
     * @param \MoodleQuickForm $mform the form
     * @param \context $context the module context
     * @param string $key the content key
     * @param string $label the label
     * @return void
     */
    protected function add_editor(\MoodleQuickForm $mform, \context $context, string $key, string $label): void {
        $mform->addElement('editor', $key . '_editor', $label, ['rows' => 8], issue_sections::editor_options($context));
        $mform->setType($key . '_editor', PARAM_RAW);
    }

    /**
     * Add an image field: a file manager named {key}_filemanager for one image in the section image file area.
     *
     * @param \MoodleQuickForm $mform the form
     * @param string $key the content key
     * @param string $label the label
     * @return void
     */
    protected function add_image(\MoodleQuickForm $mform, string $key, string $label): void {
        $mform->addElement('filemanager', $key . '_filemanager', $label, null, issue_sections::image_options());
    }

    /**
     * Add a single line text field.
     *
     * @param \MoodleQuickForm $mform the form
     * @param string $key the content key
     * @param string $label the label
     * @param int $type the PARAM_ type
     * @return void
     */
    protected function add_text(\MoodleQuickForm $mform, string $key, string $label, $type = PARAM_TEXT): void {
        $mform->addElement('text', $key, $label, ['size' => 60]);
        $mform->setType($key, $type);
    }

    /**
     * Whether a link given by an author is a web link, or a placeholder of one.
     *
     * @param string $url the link
     * @return bool
     */
    protected static function is_valid_url(string $url): bool {
        if (in_array($url, ['{issueurl}', '{newsletterurl}'], true)) {
            return true;
        }
        return (bool) preg_match('~^https?://[^\s"\'<>]+$~i', $url);
    }
}
