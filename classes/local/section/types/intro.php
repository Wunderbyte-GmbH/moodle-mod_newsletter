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
 * Intro text: a short greeting or overview.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class intro extends type {
    /**
     * The name.
     *
     * @return string
     */
    public function get_name(): string {
        return 'intro';
    }

    /**
     * The label.
     *
     * @return string
     */
    public function get_label(): string {
        return get_string('sectiontypeintro', 'mod_newsletter');
    }

    /**
     * The variants.
     *
     * @return array
     */
    public function get_variants(): array {
        return [
            'plain' => get_string('variantplain', 'mod_newsletter'),
            'boxed' => get_string('variantboxed', 'mod_newsletter'),
        ];
    }

    /**
     * Default content.
     *
     * @return array
     */
    public function get_default_data(): array {
        return ['text' => ''];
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
     * The text.
     *
     * @param \MoodleQuickForm $mform the form
     * @param \context $context the module context
     * @return void
     */
    public function define_form(\MoodleQuickForm $mform, \context $context): void {
        $this->add_editor($mform, $context, 'text', get_string('sectiontext', 'mod_newsletter'));
    }

    /**
     * Template context.
     *
     * @param section $section the section
     * @param render_context $context the render context
     * @return array
     */
    public function export_for_template(section $section, render_context $context): array {
        return ['text' => $context->format_html((string) ($section->get_content()['text'] ?? ''), $section)];
    }

    /**
     * Plain text.
     *
     * @param section $section the section
     * @param render_context $context the render context
     * @return string
     */
    public function get_plain_text(section $section, render_context $context): string {
        return render_context::html_to_plain($this->export_for_template($section, $context)['text']);
    }

    /**
     * Intros have no title; list them by their text.
     *
     * @param section $section the section
     * @return string
     */
    public function get_title(section $section): string {
        $text = shorten_text(trim(html_to_text((string) ($section->get_content()['text'] ?? ''), 0, false)), 40);
        return $text !== '' ? $text : $this->get_label();
    }
}
