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
use mod_newsletter\newsletter;

/**
 * Header: the newsletter logo, a title and a subtitle.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class header extends type {
    /**
     * The name.
     *
     * @return string
     */
    public function get_name(): string {
        return 'header';
    }

    /**
     * The label.
     *
     * @return string
     */
    public function get_label(): string {
        return get_string('sectiontypeheader', 'mod_newsletter');
    }

    /**
     * The variants.
     *
     * @return array
     */
    public function get_variants(): array {
        return [
            'banner' => get_string('variantbanner', 'mod_newsletter'),
            'plain' => get_string('variantplaincentred', 'mod_newsletter'),
        ];
    }

    /**
     * Header and footer are no content.
     *
     * @return bool
     */
    public function is_content(): bool {
        return false;
    }

    /**
     * Default content.
     *
     * @return array
     */
    public function get_default_data(): array {
        return ['title' => '', 'subtitle' => ''];
    }

    /**
     * New headers show the newsletter name.
     *
     * @param newsletter $newsletter the newsletter
     * @return array
     */
    public function get_initial_data(newsletter $newsletter): array {
        return ['title' => $newsletter->get_instance()->name, 'subtitle' => ''];
    }

    /**
     * Title and subtitle.
     *
     * @param \MoodleQuickForm $mform the form
     * @param \context $context the module context
     * @return void
     */
    public function define_form(\MoodleQuickForm $mform, \context $context): void {
        $this->add_text($mform, 'title', get_string('sectiontitle', 'mod_newsletter'));
        $this->add_text($mform, 'subtitle', get_string('sectionsubtitle', 'mod_newsletter'));
    }

    /**
     * Template context.
     *
     * @param section $section the section
     * @param render_context $context the render context
     * @return array
     */
    public function export_for_template(section $section, render_context $context): array {
        $content = $section->get_content();
        $title = trim((string) ($content['title'] ?? ''));
        $logo = $context->get_logo_url();
        return [
            'title' => $title !== '' ? $title : format_string($context->get_newsletter()->get_instance()->name),
            'subtitle' => (string) ($content['subtitle'] ?? ''),
            'logourl' => $logo ? $logo->out(false) : '',
            'logowidth' => $context->get_logo_width(48),
            'logoalt' => format_string($context->get_newsletter()->get_instance()->name),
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
        return trim($data['title'] . "\n" . $data['subtitle']);
    }
}
