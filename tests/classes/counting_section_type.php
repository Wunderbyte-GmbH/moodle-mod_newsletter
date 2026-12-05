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

namespace mod_newsletter\tests;

use mod_newsletter\local\render\render_context;
use mod_newsletter\local\section\section;
use mod_newsletter\local\section\type;

/**
 * A section type that another plugin could register through the section_types hook.
 *
 * It counts how often it is rendered, so tests can check that sending renders every section once.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class counting_section_type extends type {
    /** @var int how often export_for_template() ran since the last reset. */
    public static $rendercount = 0;

    /** @var string the type name. */
    private $name;

    /**
     * Create the type.
     *
     * @param string $name the type name to register
     */
    public function __construct(string $name = 'local_fixture_counter') {
        $this->name = $name;
    }

    /**
     * The type name.
     *
     * @return string
     */
    public function get_name(): string {
        return $this->name;
    }

    /**
     * The type label.
     *
     * @return string
     */
    public function get_label(): string {
        return 'Counter';
    }

    /**
     * Two variants.
     *
     * @return array
     */
    public function get_variants(): array {
        return ['plain' => 'Plain', 'loud' => 'Loud'];
    }

    /**
     * Default content.
     *
     * @return array
     */
    public function get_default_data(): array {
        return ['text' => 'Counted section'];
    }

    /**
     * One text field.
     *
     * @param \MoodleQuickForm $mform the form
     * @param \context $context the module context
     * @return void
     */
    public function define_form(\MoodleQuickForm $mform, \context $context): void {
        $mform->addElement('text', 'text', 'Text');
        $mform->setType('text', PARAM_TEXT);
    }

    /**
     * Reuse the template of the free HTML type.
     *
     * @param string $variant the variant
     * @return string
     */
    public function get_template(string $variant): string {
        return 'mod_newsletter/email/html_default';
    }

    /**
     * Count and export.
     *
     * @param section $section the section
     * @param render_context $context the render context
     * @return array
     */
    public function export_for_template(section $section, render_context $context): array {
        self::$rendercount++;
        $text = s($section->get_content()['text'] ?? '');
        return ['html' => $section->get('variant') === 'loud' ? "<p><strong>{$text}</strong></p>" : "<p>{$text}</p>"];
    }

    /**
     * Plain text.
     *
     * @param section $section the section
     * @param render_context $context the render context
     * @return string
     */
    public function get_plain_text(section $section, render_context $context): string {
        return $section->get_content()['text'] ?? '';
    }
}
