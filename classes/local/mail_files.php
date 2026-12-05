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

namespace mod_newsletter\local;

/**
 * Files in mails: mail clients are not logged in to Moodle, so links to the files of a newsletter
 * get the recipient's file token, as core does for forum mails (tokenpluginfile.php).
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class mail_files {
    /**
     * Give the links to files of a newsletter the recipient's file token.
     *
     * @param string $content html or plain text with pluginfile.php links
     * @param int $contextid the context of the newsletter
     * @param int $userid the recipient
     * @return string the content, links to other files unchanged
     */
    public static function add_token(string $content, int $contextid, int $userid): string {
        global $CFG;

        $path = "/{$contextid}/mod_newsletter/";
        $slashed = "{$CFG->wwwroot}/pluginfile.php{$path}";
        $query = "{$CFG->wwwroot}/pluginfile.php?file=" . rawurlencode($path);
        if (strpos($content, $slashed) === false && stripos($content, $query) === false) {
            return $content;
        }

        $token = get_user_key('core_files', $userid);
        $content = str_replace($slashed, "{$CFG->wwwroot}/tokenpluginfile.php/{$token}{$path}", $content);
        return str_ireplace($query, "{$CFG->wwwroot}/tokenpluginfile.php?token={$token}&amp;file=" . rawurlencode($path), $content);
    }
}
