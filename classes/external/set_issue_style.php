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

/**
 * Set the template style of a section issue.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class set_issue_style extends external_api {
    /**
     * The parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'issueid' => new external_value(PARAM_INT, 'Issue id'),
            'theme' => new external_value(PARAM_ALPHANUMEXT, 'Template style, empty for the newsletter style'),
        ]);
    }

    /**
     * Set the template style of a section issue.
     *
     * @param int $issueid the issue
     * @param string $theme the template style, empty for the newsletter style
     * @return array
     */
    public static function execute(int $issueid, string $theme): array {
        $params = self::validate_parameters(self::execute_parameters(), ['issueid' => $issueid, 'theme' => $theme]);
        [, , $sections] = helper::get_issue($params['issueid']);
        $sections->set_theme($params['theme']);
        return ['theme' => $params['theme']];
    }

    /**
     * The result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'theme' => new external_value(PARAM_ALPHANUMEXT, 'The template style'),
        ]);
    }
}
