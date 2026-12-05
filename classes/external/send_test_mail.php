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
use mod_newsletter\local\render\issue_renderer;

/**
 * Send a section issue to the current user, as they would get it.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_test_mail extends external_api {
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
     * Send a section issue to the current user, as they would get it.
     *
     * @param int $issueid the issue
     * @return array
     */
    public static function execute(int $issueid): array {
        global $USER;

        ['issueid' => $issueid] = self::validate_parameters(self::execute_parameters(), ['issueid' => $issueid]);
        [$newsletter, $issue] = helper::get_issue($issueid);
        require_capability('mod/newsletter:editissue', $newsletter->get_context());

        $rendered = (new issue_renderer($newsletter, $issue))->render($USER, false, false);
        $subject = get_string('testmailsubject', 'mod_newsletter', format_string($issue->title));
        $success = email_to_user($USER, \core_user::get_support_user(), $subject, $rendered->text, $rendered->html);
        return ['success' => (bool) $success];
    }

    /**
     * The result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether the mail was sent'),
        ]);
    }
}
