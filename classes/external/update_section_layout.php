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
 * Change the variant and the audience of a section.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class update_section_layout extends external_api {
    /**
     * The parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'sectionid' => new external_value(PARAM_INT, 'Section id'),
            'variant' => new external_value(PARAM_ALPHANUMEXT, 'Variant'),
            'userfilter' => new external_value(
                PARAM_RAW,
                'Audience filter as json, empty for everybody, null to keep it',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED
            ),
        ]);
    }

    /**
     * Change the variant and the audience of a section.
     *
     * @param int $sectionid the section
     * @param string $variant the variant
     * @param string|null $userfilter the audience filter, empty for everybody, null to keep it
     * @return array
     */
    public static function execute(int $sectionid, string $variant, ?string $userfilter = null): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'sectionid' => $sectionid, 'variant' => $variant, 'userfilter' => $userfilter,
        ]);
        [, , $sections] = helper::get_issue_of_section($params['sectionid']);
        return helper::export_section(
            $sections->update_layout($params['sectionid'], $params['variant'], $params['userfilter'])
        );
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
