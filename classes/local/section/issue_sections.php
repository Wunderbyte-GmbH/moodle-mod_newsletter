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

namespace mod_newsletter\local\section;

use mod_newsletter\local\render\theme;
use mod_newsletter\newsletter;
use moodle_exception;
use stdClass;

/**
 * The sections of a section issue: adding, ordering, copying and removing them.
 *
 * Changes need mod/newsletter:editissue and are refused once sending of the issue has started.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class issue_sections {
    /** File area of files in rich text of sections; the item id is the section id. */
    const FILE_AREA = 'section';

    /** File area of the image of a section; the item id is the section id. */
    const FILE_AREA_IMAGE = 'sectionimage';

    /** @var newsletter the newsletter. */
    private $newsletter;

    /** @var stdClass the issue. */
    private $issue;

    /**
     * The sections of an issue of a newsletter.
     *
     * @param newsletter $newsletter the newsletter
     * @param stdClass $issue the issue, which must belong to the newsletter
     */
    public function __construct(newsletter $newsletter, stdClass $issue) {
        if ((int) $issue->newsletterid !== (int) $newsletter->get_instance()->id) {
            throw new moodle_exception('invalidrecord', 'error', '', 'newsletter_issues');
        }
        $this->newsletter = $newsletter;
        $this->issue = $issue;
    }

    /**
     * The sections of an issue in their order.
     *
     * @param int $issueid the issue
     * @return section[]
     */
    public static function load_sections(int $issueid): array {
        return array_values(section::get_records(['issueid' => $issueid], 'sortorder, id'));
    }

    /**
     * The sections of the issue in their order.
     *
     * @return section[]
     */
    public function get_all(): array {
        return self::load_sections((int) $this->issue->id);
    }

    /**
     * The issue.
     *
     * @return stdClass
     */
    public function get_issue(): stdClass {
        return $this->issue;
    }

    /**
     * Whether the current user may change the sections now.
     *
     * @return bool
     */
    public function can_edit(): bool {
        return has_capability('mod/newsletter:editissue', $this->newsletter->get_context()) && $this->is_editable();
    }

    /**
     * Whether the issue can still be changed: sending has not started.
     *
     * @return bool
     */
    private function is_editable(): bool {
        return (int) $this->issue->delivered === NEWSLETTER_DELIVERY_STATUS_UNKNOWN;
    }

    /**
     * Make sure the current user may change the sections now.
     *
     * @return void
     */
    private function require_edit(): void {
        require_capability('mod/newsletter:editissue', $this->newsletter->get_context());
        if (!$this->is_editable()) {
            throw new moodle_exception('issuesectionsfrozen', 'mod_newsletter');
        }
    }

    /**
     * A section of the issue.
     *
     * @param int $sectionid the section
     * @return section
     */
    public function get_section(int $sectionid): section {
        $section = section::get_record(['id' => $sectionid, 'issueid' => $this->issue->id]);
        if (!$section) {
            throw new moodle_exception('invalidrecord', 'error', '', 'newsletter_sections');
        }
        return $section;
    }

    /**
     * Add a new section with the content new sections of its type start with.
     *
     * @param string $typename the section type
     * @param int|null $position 0-based position; null or out of range to append
     * @param string $variant the variant; empty for the default
     * @return section
     */
    public function add(string $typename, ?int $position = null, string $variant = ''): section {
        $this->require_edit();
        $type = registry::get_type($typename);
        if (!$type) {
            throw new \invalid_parameter_exception("Unknown section type {$typename}");
        }
        if ($variant !== '' && !array_key_exists($variant, $type->get_variants())) {
            throw new \invalid_parameter_exception("Unknown variant {$variant}");
        }
        $section = new section(0, (object) [
            'newsletterid' => $this->issue->newsletterid,
            'issueid' => $this->issue->id,
            'type' => $type->get_name(),
            'variant' => $variant !== '' ? $variant : $type->get_default_variant(),
            'authorid' => $this->current_userid(),
        ]);
        $section->set_content($type->get_initial_data($this->newsletter));
        return $this->insert($section, $position);
    }

    /**
     * Add the header and footer a new issue starts with.
     *
     * @return void
     */
    public function add_default_sections(): void {
        foreach (['header', 'footer'] as $typename) {
            $type = registry::get_type($typename);
            $section = new section(0, (object) [
                'newsletterid' => $this->issue->newsletterid,
                'issueid' => $this->issue->id,
                'type' => $typename,
                'variant' => $type->get_default_variant(),
                'authorid' => $this->current_userid(),
            ]);
            $section->set_content($type->get_initial_data($this->newsletter));
            $this->insert($section, null);
        }
    }

    /**
     * Copy a section of the newsletter's library into the issue.
     *
     * @param int $librarysectionid the library section
     * @param int|null $position 0-based position; null or out of range to append
     * @return section the copy
     */
    public function insert_from_library(int $librarysectionid, ?int $position = null): section {
        $this->require_edit();
        $source = section::get_record([
            'id' => $librarysectionid,
            'issueid' => 0,
            'newsletterid' => $this->issue->newsletterid,
        ]);
        if (!$source) {
            throw new moodle_exception('invalidrecord', 'error', '', 'newsletter_sections');
        }
        $copy = $this->copy_record($source, (int) $this->issue->id);
        $copy->set('sourceid', $source->get('id'));
        $copy = $this->insert($copy, $position);
        self::copy_files($this->newsletter->get_context(), (int) $source->get('id'), (int) $copy->get('id'));
        return $copy;
    }

    /**
     * Duplicate a section; the copy follows the original.
     *
     * @param int $sectionid the section
     * @return section the copy
     */
    public function duplicate(int $sectionid): section {
        $this->require_edit();
        $original = $this->get_section($sectionid);
        $copy = $this->copy_record($original, (int) $this->issue->id);
        $copy->set('sourceid', $original->get('sourceid'));
        $ids = array_map(fn(section $s) => (int) $s->get('id'), $this->get_all());
        $copy = $this->insert($copy, array_search((int) $sectionid, $ids, true) + 1);
        self::copy_files($this->newsletter->get_context(), (int) $sectionid, (int) $copy->get('id'));
        return $copy;
    }

    /**
     * Change variant and audience of a section.
     *
     * @param int $sectionid the section
     * @param string $variant the variant
     * @param string|null $userfilter the audience filter json; '' for everybody, null to keep it
     * @return section
     */
    public function update_layout(int $sectionid, string $variant, ?string $userfilter): section {
        $this->require_edit();
        $section = $this->get_section($sectionid);
        $type = $section->get_section_type();
        if (!$type || !array_key_exists($variant, $type->get_variants())) {
            throw new \invalid_parameter_exception("Unknown variant {$variant}");
        }
        $section->set('variant', $variant);
        if ($userfilter !== null) {
            $clean = \mod_newsletter\userfilter::clean_json($userfilter);
            $section->set('userfilter', $clean === '' ? null : $clean);
        }
        $section->update();
        return $section;
    }

    /**
     * Change the content of a section.
     *
     * @param section $section a section of the issue
     * @param array $content the content
     * @return void
     */
    public function update_content(section $section, array $content): void {
        $this->require_edit();
        $this->get_section((int) $section->get('id'));
        $section->set_content($content);
        $section->update();
    }

    /**
     * Put the sections in a new order.
     *
     * @param int[] $sectionids all section ids of the issue, each once, in the new order
     * @return void
     */
    public function reorder(array $sectionids): void {
        $this->require_edit();
        $sectionids = array_map('intval', array_values($sectionids));
        $current = array_map(fn(section $s) => (int) $s->get('id'), $this->get_all());
        $sorted = $sectionids;
        sort($sorted);
        sort($current);
        if ($sorted !== $current) {
            throw new \invalid_parameter_exception('The sections to order must be exactly the sections of the issue.');
        }
        $this->renumber($sectionids);
    }

    /**
     * Remove a section and its files.
     *
     * @param int $sectionid the section
     * @return void
     */
    public function delete(int $sectionid): void {
        $this->require_edit();
        $section = $this->get_section($sectionid);
        self::delete_files($this->newsletter->get_context(), $sectionid);
        $section->delete();
        $this->renumber(array_map(fn(section $s) => (int) $s->get('id'), $this->get_all()));
    }

    /**
     * Set the template style of the issue.
     *
     * @param string $theme a shipped style, or '' for the newsletter's style
     * @return void
     */
    public function set_theme(string $theme): void {
        global $DB;

        $this->require_edit();
        if ($theme !== '' && !in_array($theme, theme::get_names(), true)) {
            throw new \invalid_parameter_exception("Unknown template style {$theme}");
        }
        $DB->update_record('newsletter_issues', (object) [
            'id' => $this->issue->id, 'theme' => $theme, 'timemodified' => time(),
        ]);
        $this->issue->theme = $theme;
    }

    /**
     * Copy all sections of an issue into another issue, e.g. when an issue is duplicated.
     *
     * @param newsletter $newsletter the newsletter of both issues
     * @param int $fromissueid the issue to copy from
     * @param int $toissueid the issue to copy to
     * @return void
     */
    public static function copy_all(newsletter $newsletter, int $fromissueid, int $toissueid): void {
        foreach (self::load_sections($fromissueid) as $section) {
            $copy = self::copy_record_to($newsletter, $section, $toissueid);
            $copy->set('sourceid', $section->get('sourceid'));
            $copy->set('sortorder', $section->get('sortorder'));
            $copy->create();
            self::copy_files($newsletter->get_context(), (int) $section->get('id'), (int) $copy->get('id'));
        }
    }

    /**
     * Delete all sections of an issue and their files, e.g. when the issue is deleted.
     *
     * @param newsletter $newsletter the newsletter
     * @param int $issueid the issue
     * @return void
     */
    public static function delete_all(newsletter $newsletter, int $issueid): void {
        foreach (self::load_sections($issueid) as $section) {
            self::delete_files($newsletter->get_context(), (int) $section->get('id'));
            $section->delete();
        }
    }

    /**
     * Copy the files of a section to another section.
     *
     * @param \context $context the module context
     * @param int $fromid the section to copy from
     * @param int $toid the section to copy to
     * @return void
     */
    public static function copy_files(\context $context, int $fromid, int $toid): void {
        $fs = get_file_storage();
        foreach ([self::FILE_AREA, self::FILE_AREA_IMAGE] as $area) {
            foreach ($fs->get_area_files($context->id, 'mod_newsletter', $area, $fromid, 'id', false) as $file) {
                $fs->create_file_from_storedfile(['itemid' => $toid], $file);
            }
        }
    }

    /**
     * Delete the files of a section.
     *
     * @param \context $context the module context
     * @param int $sectionid the section
     * @return void
     */
    public static function delete_files(\context $context, int $sectionid): void {
        $fs = get_file_storage();
        foreach ([self::FILE_AREA, self::FILE_AREA_IMAGE] as $area) {
            $fs->delete_area_files($context->id, 'mod_newsletter', $area, $sectionid);
        }
    }

    /**
     * Options of the editors of rich text in sections.
     *
     * @param \context $context the module context
     * @return array
     */
    public static function editor_options(\context $context): array {
        return [
            'subdirs' => 0,
            'maxfiles' => EDITOR_UNLIMITED_FILES,
            'maxbytes' => 0,
            'context' => $context,
            'noclean' => 0,
            'trusttext' => 0,
            'enable_filemanagement' => true,
        ];
    }

    /**
     * Options of the image file managers of sections.
     *
     * @return array
     */
    public static function image_options(): array {
        return [
            'subdirs' => 0,
            'maxfiles' => 1,
            'maxbytes' => 0,
            'accepted_types' => ['web_image'],
        ];
    }

    /**
     * Copy a section record, content and files, into an issue or the library.
     *
     * Sortorder and sourceid are set by the caller; files are copied after saving.
     *
     * @param section $source the section to copy
     * @param int $issueid the issue to copy into, 0 for the library
     * @return section the copy, not yet saved
     */
    private function copy_record(section $source, int $issueid): section {
        return self::copy_record_to($this->newsletter, $source, $issueid);
    }

    /**
     * Copy a section record, not yet saved.
     *
     * @param newsletter $newsletter the newsletter
     * @param section $source the section to copy
     * @param int $issueid the issue to copy into
     * @return section
     */
    private static function copy_record_to(newsletter $newsletter, section $source, int $issueid): section {
        global $USER;
        $copy = new section(0, (object) [
            'newsletterid' => $newsletter->get_instance()->id,
            'issueid' => $issueid,
            'type' => $source->get('type'),
            'variant' => $source->get('variant'),
            'data' => $source->get('data'),
            'userfilter' => $source->get('userfilter'),
            'status' => $issueid ? '' : section::STATUS_DRAFT,
            'authorid' => $USER->id ?? 0,
        ]);
        return $copy;
    }

    /**
     * Save a new section at a position and number the sections again.
     *
     * @param section $section the new section
     * @param int|null $position 0-based position; null or out of range to append
     * @return section
     */
    private function insert(section $section, ?int $position): section {
        $ids = array_map(fn(section $s) => (int) $s->get('id'), $this->get_all());
        $section->set('sortorder', count($ids));
        $section->create();
        $newid = (int) $section->get('id');
        if ($position === null || $position < 0 || $position > count($ids)) {
            $position = count($ids);
        }
        array_splice($ids, $position, 0, [$newid]);
        $this->renumber($ids);
        $section->set('sortorder', $position);
        return $section;
    }

    /**
     * Store the order of sections.
     *
     * @param int[] $ids section ids in their order
     * @return void
     */
    private function renumber(array $ids): void {
        global $DB;
        foreach (array_values($ids) as $index => $id) {
            $DB->set_field('newsletter_sections', 'sortorder', $index, ['id' => $id, 'issueid' => $this->issue->id]);
        }
    }

    /**
     * The current user id, 0 without a user.
     *
     * @return int
     */
    private function current_userid(): int {
        global $USER;
        return (int) ($USER->id ?? 0);
    }
}
