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
use mod_newsletter\local\section\section;

/**
 * Set the status of a section of the section library.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class set_library_section_status extends external_api {
    /**
     * The parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'sectionid' => new external_value(PARAM_INT, 'Library section id'),
            'status' => new external_value(PARAM_ALPHA, 'Status: draft, review or ready'),
        ]);
    }

    /**
     * Set the status of a section of the section library.
     *
     * @param int $sectionid the library section
     * @param string $status draft, review or ready
     * @return array
     */
    public static function execute(int $sectionid, string $status): array {
        $params = self::validate_parameters(self::execute_parameters(), ['sectionid' => $sectionid, 'status' => $status]);
        $section = new section($params['sectionid']);
        $newsletter = helper::get_newsletter((int) $section->get('newsletterid'));
        (new library($newsletter))->set_status($params['sectionid'], $params['status']);
        return ['status' => $params['status']];
    }

    /**
     * The result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'status' => new external_value(PARAM_ALPHA, 'The status'),
        ]);
    }
}
