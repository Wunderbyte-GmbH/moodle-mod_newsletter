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
 * Render a section issue, or one of its sections, as html and plain text.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class render_preview extends external_api {
    /**
     * The parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'issueid' => new external_value(PARAM_INT, 'Issue id'),
            'sectionid' => new external_value(PARAM_INT, 'Section id, 0 for the whole issue', VALUE_DEFAULT, 0),
            'userid' => new external_value(
                PARAM_INT,
                'Show the issue as this user gets it, 0 for all sections as written',
                VALUE_DEFAULT,
                0
            ),
        ]);
    }

    /**
     * Render a section issue, or one of its sections, as html and plain text.
     *
     * @param int $issueid the issue
     * @param int $sectionid the section, 0 for the whole issue
     * @param int $userid the user to preview for, 0 for all sections as written
     * @return array
     */
    public static function execute(int $issueid, int $sectionid = 0, int $userid = 0): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'issueid' => $issueid, 'sectionid' => $sectionid, 'userid' => $userid,
        ]);
        [$newsletter, $issue, $sections] = helper::get_issue($params['issueid']);
        $context = $newsletter->get_context();
        require_capability('mod/newsletter:editissue', $context);
        $renderer = new issue_renderer($newsletter, $issue);

        if ($params['sectionid']) {
            $rendered = $renderer->render_section($sections->get_section($params['sectionid']));
        } else if ($params['userid']) {
            if ((int) $params['userid'] !== (int) $USER->id) {
                require_capability('mod/newsletter:managesubscriptions', $context);
            }
            $user = \core_user::get_user($params['userid'], '*', MUST_EXIST);
            $rendered = $renderer->render($user, false, false);
        } else {
            $rendered = $renderer->render();
        }
        return ['html' => $rendered->html, 'text' => $rendered->text];
    }

    /**
     * The result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'html' => new external_value(PARAM_RAW, 'The html document'),
            'text' => new external_value(PARAM_RAW, 'The plain text'),
        ]);
    }
}
