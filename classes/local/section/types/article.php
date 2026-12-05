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

namespace mod_newsletter\local\section\types;

use mod_newsletter\local\render\render_context;
use mod_newsletter\local\section\section;
use mod_newsletter\local\section\type;

/**
 * Article: title, subtitle, text, an optional image and an optional link.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class article extends type {
    /**
     * The name.
     *
     * @return string
     */
    public function get_name(): string {
        return 'article';
    }

    /**
     * The label.
     *
     * @return string
     */
    public function get_label(): string {
        return get_string('sectiontypearticle', 'mod_newsletter');
    }

    /**
     * The variants.
     *
     * @return array
     */
    public function get_variants(): array {
        return [
            'imageleft' => get_string('variantimageleft', 'mod_newsletter'),
            'imageright' => get_string('variantimageright', 'mod_newsletter'),
            'imagetop' => get_string('variantimagetop', 'mod_newsletter'),
            'card' => get_string('variantcard', 'mod_newsletter'),
            'textonly' => get_string('varianttextonly', 'mod_newsletter'),
        ];
    }

    /**
     * Default content.
     *
     * @return array
     */
    public function get_default_data(): array {
        return ['title' => '', 'subtitle' => '', 'text' => '', 'imagealt' => '', 'linklabel' => '', 'linkurl' => ''];
    }

    /**
     * The text is rich text.
     *
     * @return array
     */
    public function get_editor_fields(): array {
        return ['text'];
    }

    /**
     * One image.
     *
     * @return array
     */
    public function get_image_fields(): array {
        return ['image'];
    }

    /**
     * The fields.
     *
     * @param \MoodleQuickForm $mform the form
     * @param \context $context the module context
     * @return void
     */
    public function define_form(\MoodleQuickForm $mform, \context $context): void {
        $this->add_text($mform, 'title', get_string('sectiontitle', 'mod_newsletter'));
        $mform->addRule('title', null, 'required', null, 'client');
        $this->add_text($mform, 'subtitle', get_string('sectionsubtitle', 'mod_newsletter'));
        $this->add_editor($mform, $context, 'text', get_string('sectiontext', 'mod_newsletter'));
        $this->add_image($mform, 'image', get_string('sectionimage', 'mod_newsletter'));
        $this->add_text($mform, 'imagealt', get_string('sectionimagealt', 'mod_newsletter'));
        $this->add_text($mform, 'linklabel', get_string('sectionlinklabel', 'mod_newsletter'));
        $this->add_text($mform, 'linkurl', get_string('sectionlinkurl', 'mod_newsletter'), PARAM_RAW_TRIMMED);
    }

    /**
     * A title is required; links must be web links.
     *
     * @param array $data the content
     * @return array
     */
    public function validate(array $data): array {
        $errors = [];
        if (trim((string) ($data['title'] ?? '')) === '') {
            $errors['title'] = get_string('required');
        }
        $label = trim((string) ($data['linklabel'] ?? ''));
        $url = trim((string) ($data['linkurl'] ?? ''));
        if (($label !== '' || $url !== '') && !self::is_valid_url($url)) {
            $errors['linkurl'] = get_string('sectioninvalidurl', 'mod_newsletter');
        }
        return $errors;
    }

    /**
     * Template context.
     *
     * @param section $section the section
     * @param render_context $context the render context
     * @return array
     */
    public function export_for_template(section $section, render_context $context): array {
        $content = $section->get_content() + $this->get_default_data();
        $image = $context->get_image_url($section, 'image');
        $variant = $this->resolve_variant((string) $section->get('variant'));
        $linkurl = trim((string) $content['linkurl']);
        return [
            'title' => (string) $content['title'],
            'subtitle' => (string) $content['subtitle'],
            'text' => $context->format_html((string) $content['text'], $section),
            'hasimage' => $image !== null && $variant !== 'textonly',
            'imageurl' => $image ? $image->out(false) : '',
            'imagealt' => (string) $content['imagealt'],
            'haslink' => $linkurl !== '' && self::is_valid_url($linkurl),
            'linkurl' => $linkurl,
            'linklabel' => trim((string) $content['linklabel']) !== '' ? (string) $content['linklabel'] : $linkurl,
        ];
    }

    /**
     * Plain text.
     *
     * @param section $section the section
     * @param render_context $context the render context
     * @return string
     */
    public function get_plain_text(section $section, render_context $context): string {
        $data = $this->export_for_template($section, $context);
        $lines = [$data['title']];
        if ($data['subtitle'] !== '') {
            $lines[] = $data['subtitle'];
        }
        $lines[] = '';
        $lines[] = render_context::html_to_plain($data['text']);
        if ($data['haslink']) {
            $lines[] = '';
            $lines[] = $data['linklabel'] . ': ' . $data['linkurl'];
        }
        return trim(implode("\n", $lines));
    }
}
