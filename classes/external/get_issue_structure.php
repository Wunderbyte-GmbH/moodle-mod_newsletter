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
 * Get the sections of a section issue, the section types and the template styles.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_issue_structure extends external_api {
    /**
     * The parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'issueid' => new external_value(PARAM_INT, 'Issue id'),
        ]);
    }

    /**
     * Get the sections of a section issue, the section types and the template styles.
     *
     * @param int $issueid the issue
     * @return array
     */
    public static function execute(int $issueid): array {
        ['issueid' => $issueid] = self::validate_parameters(self::execute_parameters(), ['issueid' => $issueid]);
        [$newsletter, $issue, $sections] = helper::get_issue($issueid);
        require_capability('mod/newsletter:editissue', $newsletter->get_context());
        return helper::export_issue($newsletter, $issue, $sections);
    }

    /**
     * The result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return helper::issue_structure();
    }
}
