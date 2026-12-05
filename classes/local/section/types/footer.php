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
 * Footer: the sender's details. The unsubscribe link is added by the system, not by the footer.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class footer extends type {
    /**
     * The name.
     *
     * @return string
     */
    public function get_name(): string {
        return 'footer';
    }

    /**
     * The label.
     *
     * @return string
     */
    public function get_label(): string {
        return get_string('sectiontypefooter', 'mod_newsletter');
    }

    /**
     * The variants.
     *
     * @return array
     */
    public function get_variants(): array {
        return ['standard' => get_string('variantstandard', 'mod_newsletter')];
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
     * Default content: empty, which shows the newsletter's footer text.
     *
     * @return array
     */
    public function get_default_data(): array {
        return ['text' => ''];
    }

    /**
     * New footers start with the newsletter's footer text.
     *
     * @param newsletter $newsletter the newsletter
     * @return array
     */
    public function get_initial_data(newsletter $newsletter): array {
        return ['text' => (string) ($newsletter->get_instance()->footertext ?? '')];
    }

    /**
     * The text.
     *
     * @param \MoodleQuickForm $mform the form
     * @param \context $context the module context
     * @return void
     */
    public function define_form(\MoodleQuickForm $mform, \context $context): void {
        $mform->addElement('textarea', 'text', get_string('sectiontext', 'mod_newsletter'), ['rows' => 4, 'cols' => 60]);
        $mform->setType('text', PARAM_TEXT);
        $mform->addHelpButton('text', 'footertext', 'mod_newsletter');
    }

    /**
     * The text of the footer, or of the newsletter.
     *
     * @param section $section the section
     * @param render_context $context the render context
     * @return string
     */
    private function get_text(section $section, render_context $context): string {
        $text = trim((string) ($section->get_content()['text'] ?? ''));
        return $text !== '' ? $text : trim((string) ($context->get_newsletter()->get_instance()->footertext ?? ''));
    }

    /**
     * Template context.
     *
     * @param section $section the section
     * @param render_context $context the render context
     * @return array
     */
    public function export_for_template(section $section, render_context $context): array {
        return ['text' => nl2br(s($this->get_text($section, $context)))];
    }

    /**
     * Plain text.
     *
     * @param section $section the section
     * @param render_context $context the render context
     * @return string
     */
    public function get_plain_text(section $section, render_context $context): string {
        return $this->get_text($section, $context);
    }
}
