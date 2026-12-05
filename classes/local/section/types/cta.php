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
 * Call to action: a short text with a button.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cta extends type {
    /**
     * The name.
     *
     * @return string
     */
    public function get_name(): string {
        return 'cta';
    }

    /**
     * The label.
     *
     * @return string
     */
    public function get_label(): string {
        return get_string('sectiontypecta', 'mod_newsletter');
    }

    /**
     * The variants.
     *
     * @return array
     */
    public function get_variants(): array {
        return [
            'button' => get_string('variantbutton', 'mod_newsletter'),
            'banner' => get_string('variantbanner', 'mod_newsletter'),
        ];
    }

    /**
     * Default content.
     *
     * @return array
     */
    public function get_default_data(): array {
        return ['title' => '', 'text' => '', 'buttonlabel' => '', 'buttonurl' => ''];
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
        $mform->addElement('textarea', 'text', get_string('sectiontext', 'mod_newsletter'), ['rows' => 3, 'cols' => 60]);
        $mform->setType('text', PARAM_TEXT);
        $this->add_text($mform, 'buttonlabel', get_string('sectionbuttonlabel', 'mod_newsletter'));
        $mform->addRule('buttonlabel', null, 'required', null, 'client');
        $this->add_text($mform, 'buttonurl', get_string('sectionbuttonurl', 'mod_newsletter'), PARAM_RAW_TRIMMED);
        $mform->addRule('buttonurl', null, 'required', null, 'client');
    }

    /**
     * A button label and a web link are required.
     *
     * @param array $data the content
     * @return array
     */
    public function validate(array $data): array {
        $errors = [];
        if (trim((string) ($data['buttonlabel'] ?? '')) === '') {
            $errors['buttonlabel'] = get_string('required');
        }
        if (!self::is_valid_url(trim((string) ($data['buttonurl'] ?? '')))) {
            $errors['buttonurl'] = get_string('sectioninvalidurl', 'mod_newsletter');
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
        $url = trim((string) $content['buttonurl']);
        return [
            'title' => (string) $content['title'],
            'text' => (string) $content['text'],
            'buttonlabel' => (string) $content['buttonlabel'],
            'buttonurl' => self::is_valid_url($url) ? $url : '',
            'hasbutton' => self::is_valid_url($url) && trim((string) $content['buttonlabel']) !== '',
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
        $lines = array_filter([$data['title'], $data['text']], 'strlen');
        if ($data['hasbutton']) {
            $lines[] = $data['buttonlabel'] . ': ' . $data['buttonurl'];
        }
        return trim(implode("\n\n", $lines));
    }
}
