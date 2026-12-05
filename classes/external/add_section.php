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
 * Add a new section to a section issue.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class add_section extends external_api {
    /**
     * The parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'issueid' => new external_value(PARAM_INT, 'Issue id'),
            'type' => new external_value(PARAM_ALPHANUMEXT, 'Section type'),
            'position' => new external_value(PARAM_INT, '0-based position, -1 to append', VALUE_DEFAULT, -1),
            'variant' => new external_value(PARAM_ALPHANUMEXT, 'Variant, empty for the default', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Add a new section to a section issue.
     *
     * @param int $issueid the issue
     * @param string $type the section type
     * @param int $position 0-based position, -1 to append
     * @param string $variant the variant, empty for the default
     * @return array
     */
    public static function execute(int $issueid, string $type, int $position = -1, string $variant = ''): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'issueid' => $issueid, 'type' => $type, 'position' => $position, 'variant' => $variant,
        ]);
        [, , $sections] = helper::get_issue($params['issueid']);
        $position = $params['position'] < 0 ? null : $params['position'];
        return helper::export_section($sections->add($params['type'], $position, $params['variant']));
    }

    /**
     * The result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return helper::section_structure();
    }
}
