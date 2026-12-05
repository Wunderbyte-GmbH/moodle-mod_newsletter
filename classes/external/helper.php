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
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use mod_newsletter\local\section\issue_sections;
use mod_newsletter\local\section\section;
use mod_newsletter\newsletter;
use stdClass;

/**
 * Shared parts of the composer web services: finding and checking issues and sections, and their structures.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class helper {
    /**
     * The newsletter of an instance id, after checking that the user may enter its context.
     *
     * @param int $newsletterid the newsletter instance id
     * @return newsletter
     */
    public static function get_newsletter(int $newsletterid): newsletter {
        $newsletter = newsletter::get_newsletter_by_instance($newsletterid);
        external_api::validate_context($newsletter->get_context());
        return $newsletter;
    }

    /**
     * A section issue and its sections, after checking context access.
     *
     * @param int $issueid the issue
     * @return array [newsletter, issue record, issue_sections]
     */
    public static function get_issue(int $issueid): array {
        global $DB;

        $issue = $DB->get_record('newsletter_issues', ['id' => $issueid], '*', MUST_EXIST);
        $newsletter = self::get_newsletter((int) $issue->newsletterid);
        if (($issue->format ?? newsletter::FORMAT_HTML) !== newsletter::FORMAT_SECTIONS) {
            throw new \invalid_parameter_exception('The issue is not composed of sections.');
        }
        return [$newsletter, $issue, new issue_sections($newsletter, $issue)];
    }

    /**
     * The issue of a section of an issue, after checking context access.
     *
     * @param int $sectionid the section
     * @return array [newsletter, issue record, issue_sections]
     */
    public static function get_issue_of_section(int $sectionid): array {
        $section = new section($sectionid);
        if ($section->is_library()) {
            throw new \invalid_parameter_exception('The section is not part of an issue.');
        }
        return self::get_issue((int) $section->get('issueid'));
    }

    /**
     * The structure of a section in the composer.
     *
     * @return external_single_structure
     */
    public static function section_structure(): external_single_structure {
        return new external_single_structure([
            'id' => new external_value(PARAM_INT, 'Section id'),
            'type' => new external_value(PARAM_ALPHANUMEXT, 'Section type'),
            'typelabel' => new external_value(PARAM_TEXT, 'Name of the section type'),
            'variant' => new external_value(PARAM_ALPHANUMEXT, 'Layout variant'),
            'variants' => new external_multiple_structure(new external_single_structure([
                'id' => new external_value(PARAM_ALPHANUMEXT, 'Variant id'),
                'label' => new external_value(PARAM_TEXT, 'Variant name'),
            ])),
            'hasaudience' => new external_value(PARAM_BOOL, 'Whether only some recipients get the section'),
            'userfilter' => new external_value(PARAM_RAW, 'Audience filter as json, empty for everybody'),
            'summary' => new external_value(PARAM_TEXT, 'Short title of the section'),
            'sourceid' => new external_value(PARAM_INT, 'Library section it was copied from, 0 if none'),
        ]);
    }

    /**
     * Export a section for the composer.
     *
     * @param section $section the section
     * @return array
     */
    public static function export_section(section $section): array {
        $type = $section->get_section_type();
        $variants = [];
        foreach ($type ? $type->get_variants() : [] as $id => $label) {
            $variants[] = ['id' => $id, 'label' => $label];
        }
        return [
            'id' => (int) $section->get('id'),
            'type' => (string) $section->get('type'),
            'typelabel' => $type ? $type->get_label() : (string) $section->get('type'),
            'variant' => $type ? $type->resolve_variant((string) $section->get('variant')) : (string) $section->get('variant'),
            'variants' => $variants,
            'hasaudience' => $section->has_audience(),
            'userfilter' => (string) $section->get('userfilter'),
            'summary' => $section->get_title(),
            'sourceid' => (int) $section->get('sourceid'),
        ];
    }

    /**
     * The whole structure of an issue for the composer.
     *
     * @param newsletter $newsletter the newsletter
     * @param stdClass $issue the issue
     * @param issue_sections $sections its sections
     * @return array
     */
    public static function export_issue(newsletter $newsletter, stdClass $issue, issue_sections $sections): array {
        $types = [];
        foreach (\mod_newsletter\local\section\registry::get_types() as $name => $type) {
            $types[] = ['name' => $name, 'label' => $type->get_label()];
        }
        $themes = [];
        foreach (\mod_newsletter\local\render\theme::get_options() as $name => $label) {
            $themes[] = ['name' => $name, 'label' => $label];
        }
        return [
            'issueid' => (int) $issue->id,
            'title' => format_string($issue->title, true, ['context' => $newsletter->get_context()]),
            'theme' => (string) ($issue->theme ?? ''),
            'themes' => $themes,
            'types' => $types,
            'sections' => array_map([self::class, 'export_section'], $sections->get_all()),
            'canedit' => $sections->can_edit(),
        ];
    }

    /**
     * The structure of an issue for the composer.
     *
     * @return external_single_structure
     */
    public static function issue_structure(): external_single_structure {
        return new external_single_structure([
            'issueid' => new external_value(PARAM_INT, 'Issue id'),
            'title' => new external_value(PARAM_TEXT, 'Issue title'),
            'theme' => new external_value(PARAM_ALPHANUMEXT, 'Template style of the issue, empty for the newsletter style'),
            'themes' => new external_multiple_structure(new external_single_structure([
                'name' => new external_value(PARAM_ALPHANUMEXT, 'Style name'),
                'label' => new external_value(PARAM_TEXT, 'Style label'),
            ])),
            'types' => new external_multiple_structure(new external_single_structure([
                'name' => new external_value(PARAM_ALPHANUMEXT, 'Type name'),
                'label' => new external_value(PARAM_TEXT, 'Type label'),
            ])),
            'sections' => new external_multiple_structure(self::section_structure()),
            'canedit' => new external_value(PARAM_BOOL, 'Whether the user may change the issue now'),
        ]);
    }
}
