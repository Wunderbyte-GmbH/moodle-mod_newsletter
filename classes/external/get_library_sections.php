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

namespace mod_newsletter\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use mod_newsletter\local\section\library;
use mod_newsletter\newsletter;

/**
 * List the sections of the section library of a newsletter.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_library_sections extends external_api {
    /**
     * The parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module id'),
            'status' => new external_value(PARAM_ALPHA, 'Only sections with this status, empty for all', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * List the sections of the section library of a newsletter.
     *
     * @param int $cmid the course module
     * @param string $status only sections with this status, empty for all
     * @return array
     */
    public static function execute(int $cmid, string $status = ''): array {
        $params = self::validate_parameters(self::execute_parameters(), ['cmid' => $cmid, 'status' => $status]);
        $newsletter = newsletter::get_newsletter_by_course_module($params['cmid']);
        $context = $newsletter->get_context();
        self::validate_context($context);
        if (!has_any_capability(['mod/newsletter:writesection', 'mod/newsletter:editissue'], $context)) {
            throw new \required_capability_exception($context, 'mod/newsletter:writesection', 'nopermissions', '');
        }

        $library = new library($newsletter);
        $result = [];
        foreach ($library->get_sections($params['status']) as $section) {
            $type = $section->get_section_type();
            $author = $section->get('authorid') ? \core_user::get_user($section->get('authorid')) : null;
            $result[] = [
                'id' => (int) $section->get('id'),
                'title' => $section->get_title(),
                'type' => (string) $section->get('type'),
                'typelabel' => $type ? $type->get_label() : (string) $section->get('type'),
                'status' => (string) $section->get('status'),
                'authorname' => $author ? fullname($author) : '',
                'canedit' => $library->can_edit($section),
                'timemodified' => (int) $section->get('timemodified'),
            ];
        }
        return ['sections' => $result];
    }

    /**
     * The result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'sections' => new external_multiple_structure(new external_single_structure([
                'id' => new external_value(PARAM_INT, 'Section id'),
                'title' => new external_value(PARAM_TEXT, 'Title'),
                'type' => new external_value(PARAM_ALPHANUMEXT, 'Section type'),
                'typelabel' => new external_value(PARAM_TEXT, 'Name of the section type'),
                'status' => new external_value(PARAM_ALPHA, 'Status: draft, review or ready'),
                'authorname' => new external_value(PARAM_TEXT, 'Author'),
                'canedit' => new external_value(PARAM_BOOL, 'Whether the user may edit the section'),
                'timemodified' => new external_value(PARAM_INT, 'Last change'),
            ])),
        ]);
    }
}
