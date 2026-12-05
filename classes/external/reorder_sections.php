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
 * Put the sections of a section issue in a new order.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class reorder_sections extends external_api {
    /**
     * The parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'issueid' => new external_value(PARAM_INT, 'Issue id'),
            'sectionids' => new external_multiple_structure(new external_value(PARAM_INT, 'Section id')),
        ]);
    }

    /**
     * Put the sections of a section issue in a new order.
     *
     * @param int $issueid the issue
     * @param int[] $sectionids all section ids of the issue in the new order
     * @return array
     */
    public static function execute(int $issueid, array $sectionids): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'issueid' => $issueid, 'sectionids' => $sectionids,
        ]);
        [, , $sections] = helper::get_issue($params['issueid']);
        $sections->reorder($params['sectionids']);
        return ['sectionids' => array_map(fn($s) => (int) $s->get('id'), $sections->get_all())];
    }

    /**
     * The result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'sectionids' => new external_multiple_structure(new external_value(PARAM_INT, 'Section id')),
        ]);
    }
}
