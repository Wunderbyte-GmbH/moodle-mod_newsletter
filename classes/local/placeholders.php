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

use mod_newsletter\newsletter;
use moodle_url;
use stdClass;

/**
 * Placeholders like {firstname} in section issues, replaced per recipient.
 *
 * Moodle's html cleaning percent-encodes braces in links, so {firstname} in a link is stored as
 * %7Bfirstname%7D; both forms are replaced. Issues in the old html format use news://firstname/
 * placeholders, which are handled by \mod_newsletter\issue_parser and the send task.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class placeholders {
    /** @var string[] placeholders whose value is a link. */
    const URL_PLACEHOLDERS = ['issueurl', 'newsletterurl'];

    /**
     * The placeholders offered to authors.
     *
     * @return string[]
     */
    public static function get_names(): array {
        return ['firstname', 'lastname', 'fullname', 'email', 'issueurl', 'newsletterurl'];
    }

    /**
     * The values for a recipient.
     *
     * @param newsletter $newsletter the newsletter
     * @param stdClass $issue the issue
     * @param stdClass $user the recipient
     * @return string[] name => value
     */
    public static function get_values(newsletter $newsletter, stdClass $issue, stdClass $user): array {
        $cmid = $newsletter->get_course_module()->id;
        return [
            'firstname' => (string) ($user->firstname ?? ''),
            'lastname' => (string) ($user->lastname ?? ''),
            'fullname' => fullname($user),
            'email' => (string) ($user->email ?? ''),
            'issueurl' => (new moodle_url('/mod/newsletter/view.php', [
                'id' => $cmid,
                NEWSLETTER_PARAM_ACTION => NEWSLETTER_ACTION_READ_ISSUE,
                NEWSLETTER_PARAM_ISSUE => $issue->id,
            ]))->out(false),
            'newsletterurl' => (new moodle_url('/mod/newsletter/view.php', ['id' => $cmid]))->out(false),
        ];
    }

    /**
     * Replace placeholders in html with escaped values; in links with url-encoded ones.
     *
     * @param string $html the html
     * @param string[] $values name => value
     * @return string
     */
    public static function replace_html(string $html, array $values): string {
        foreach ($values as $name => $value) {
            $isurl = in_array($name, self::URL_PLACEHOLDERS, true);
            $html = str_replace('{' . $name . '}', s($value), $html);
            $encoded = $isurl ? s($value) : rawurlencode($value);
            $html = preg_replace_callback('/%7B' . preg_quote($name, '/') . '%7D/i', fn() => $encoded, $html);
        }
        return $html;
    }

    /**
     * Replace placeholders in plain text.
     *
     * @param string $text the text
     * @param string[] $values name => value
     * @return string
     */
    public static function replace_text(string $text, array $values): string {
        foreach ($values as $name => $value) {
            $isurl = in_array($name, self::URL_PLACEHOLDERS, true);
            $text = str_replace('{' . $name . '}', $value, $text);
            $encoded = $isurl ? $value : rawurlencode($value);
            $text = preg_replace_callback('/%7B' . preg_quote($name, '/') . '%7D/i', fn() => $encoded, $text);
        }
        return $text;
    }
}
