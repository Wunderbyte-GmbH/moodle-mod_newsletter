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

namespace mod_newsletter\form;

use mod_newsletter\local\section\form_data;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * A section of the section library: its layout and its content.
 *
 * Custom data: newsletter, type (the section type) and section (null for a new one).
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class library_section_form extends \moodleform {
    /**
     * The layout, then the fields of the section type.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        /** @var \mod_newsletter\newsletter $newsletter */
        $newsletter = $this->_customdata['newsletter'];
        /** @var \mod_newsletter\local\section\type $type */
        $type = $this->_customdata['type'];

        foreach (
            [
                'id' => $newsletter->get_course_module()->id,
                'action' => NEWSLETTER_ACTION_EDIT_LIBRARY_SECTION,
                'section' => 0,
            ] as $name => $value
        ) {
            $mform->addElement('hidden', $name, $value);
            $mform->setType($name, PARAM_INT);
        }
        $mform->setType('action', PARAM_ALPHA);
        $mform->addElement('hidden', 'type', $type->get_name());
        $mform->setType('type', PARAM_ALPHANUMEXT);

        $mform->addElement('static', 'typelabel', get_string('sectiontype', 'mod_newsletter'), s($type->get_label()));
        $variants = $type->get_variants();
        if (count($variants) > 1) {
            $mform->addElement('select', 'variant', get_string('sectionlayout', 'mod_newsletter'), $variants);
            $mform->setDefault('variant', $type->get_default_variant());
        } else {
            $mform->addElement('hidden', 'variant', $type->get_default_variant());
        }
        $mform->setType('variant', PARAM_ALPHANUMEXT);

        $type->define_form($mform, $newsletter->get_context());

        $this->add_action_buttons();
    }

    /**
     * Check the content with the section type.
     *
     * @param array $data the submitted data
     * @param array $files the submitted files
     * @return array errors by element
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (!array_key_exists($data['variant'] ?? '', $this->_customdata['type']->get_variants())) {
            $errors['variant'] = get_string('invaliddata', 'error');
        }
        return $errors + form_data::validate($this->_customdata['type'], $data);
    }
}
