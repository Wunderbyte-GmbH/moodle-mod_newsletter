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

/**
 * Web services of the newsletter module.
 *
 * @package    mod_newsletter
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'mod_newsletter_get_issue_structure' => [
        'classname' => \mod_newsletter\external\get_issue_structure::class,
        'description' => 'Get the sections of a section issue, the section types and the template styles.',
        'type' => 'read',
        'ajax' => true,
    ],
    'mod_newsletter_add_section' => [
        'classname' => \mod_newsletter\external\add_section::class,
        'description' => 'Add a new section to a section issue.',
        'type' => 'write',
        'ajax' => true,
    ],
    'mod_newsletter_update_section_layout' => [
        'classname' => \mod_newsletter\external\update_section_layout::class,
        'description' => 'Change the variant and the audience of a section.',
        'type' => 'write',
        'ajax' => true,
    ],
    'mod_newsletter_reorder_sections' => [
        'classname' => \mod_newsletter\external\reorder_sections::class,
        'description' => 'Put the sections of a section issue in a new order.',
        'type' => 'write',
        'ajax' => true,
    ],
    'mod_newsletter_duplicate_section' => [
        'classname' => \mod_newsletter\external\duplicate_section::class,
        'description' => 'Duplicate a section of a section issue.',
        'type' => 'write',
        'ajax' => true,
    ],
    'mod_newsletter_delete_section' => [
        'classname' => \mod_newsletter\external\delete_section::class,
        'description' => 'Remove a section from a section issue.',
        'type' => 'write',
        'ajax' => true,
    ],
    'mod_newsletter_insert_library_section' => [
        'classname' => \mod_newsletter\external\insert_library_section::class,
        'description' => 'Copy a section of the section library into a section issue.',
        'type' => 'write',
        'ajax' => true,
    ],
    'mod_newsletter_set_issue_style' => [
        'classname' => \mod_newsletter\external\set_issue_style::class,
        'description' => 'Set the template style of a section issue.',
        'type' => 'write',
        'ajax' => true,
    ],
    'mod_newsletter_render_preview' => [
        'classname' => \mod_newsletter\external\render_preview::class,
        'description' => 'Render a section issue or one of its sections.',
        'type' => 'read',
        'ajax' => true,
    ],
    'mod_newsletter_send_test_mail' => [
        'classname' => \mod_newsletter\external\send_test_mail::class,
        'description' => 'Send a section issue to the current user.',
        'type' => 'write',
        'ajax' => true,
    ],
    'mod_newsletter_get_library_sections' => [
        'classname' => \mod_newsletter\external\get_library_sections::class,
        'description' => 'List the sections of the section library.',
        'type' => 'read',
        'ajax' => true,
    ],
    'mod_newsletter_set_library_section_status' => [
        'classname' => \mod_newsletter\external\set_library_section_status::class,
        'description' => 'Set the status of a library section.',
        'type' => 'write',
        'ajax' => true,
    ],
];
