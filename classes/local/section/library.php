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

use mod_newsletter\newsletter;
use moodle_exception;

/**
 * The section library of a newsletter: sections written ahead and copied into issues.
 *
 * Users with mod/newsletter:writesection write sections and edit their own; editing the sections
 * of others needs mod/newsletter:editissue as well.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class library {
    /** @var newsletter the newsletter. */
    private $newsletter;

    /**
     * The library of a newsletter.
     *
     * @param newsletter $newsletter the newsletter
     */
    public function __construct(newsletter $newsletter) {
        $this->newsletter = $newsletter;
    }

    /**
     * Whether the current user may write sections.
     *
     * @return bool
     */
    public function can_write(): bool {
        return has_capability('mod/newsletter:writesection', $this->newsletter->get_context());
    }

    /**
     * Whether the current user may edit a library section.
     *
     * @param section $section the section
     * @return bool
     */
    public function can_edit(section $section): bool {
        global $USER;

        if (!$section->is_library() || (int) $section->get('newsletterid') !== (int) $this->newsletter->get_instance()->id) {
            return false;
        }
        if (!$this->can_write()) {
            return false;
        }
        return (int) $section->get('authorid') === (int) $USER->id
            || has_capability('mod/newsletter:editissue', $this->newsletter->get_context());
    }

    /**
     * Make sure the current user may edit a library section.
     *
     * @param section $section the section
     * @return void
     */
    public function require_edit(section $section): void {
        $context = $this->newsletter->get_context();
        require_capability('mod/newsletter:writesection', $context);
        if (!$this->can_edit($section)) {
            throw new \required_capability_exception($context, 'mod/newsletter:editissue', 'nopermissions', '');
        }
    }

    /**
     * A section of the library.
     *
     * @param int $sectionid the section
     * @return section
     */
    public function get_section(int $sectionid): section {
        $section = section::get_record([
            'id' => $sectionid,
            'issueid' => 0,
            'newsletterid' => $this->newsletter->get_instance()->id,
        ]);
        if (!$section) {
            throw new moodle_exception('invalidrecord', 'error', '', 'newsletter_sections');
        }
        return $section;
    }

    /**
     * Write a new library section, as a draft of the current user.
     *
     * @param string $typename the section type
     * @param array $content content to start with; the type's defaults fill the rest
     * @return section
     */
    public function create(string $typename, array $content = []): section {
        global $USER;

        require_capability('mod/newsletter:writesection', $this->newsletter->get_context());
        $type = registry::get_type($typename);
        if (!$type) {
            throw new \invalid_parameter_exception("Unknown section type {$typename}");
        }
        $section = new section(0, (object) [
            'newsletterid' => $this->newsletter->get_instance()->id,
            'issueid' => 0,
            'type' => $type->get_name(),
            'variant' => $type->get_default_variant(),
            'status' => section::STATUS_DRAFT,
            'authorid' => $USER->id,
        ]);
        $section->set_content($content + $type->get_initial_data($this->newsletter));
        return $section->create();
    }

    /**
     * Set the status of a library section.
     *
     * @param int $sectionid the section
     * @param string $status draft, review or ready
     * @return void
     */
    public function set_status(int $sectionid, string $status): void {
        if (!in_array($status, section::get_statuses(), true)) {
            throw new \invalid_parameter_exception("Unknown status {$status}");
        }
        $section = $this->get_section($sectionid);
        $this->require_edit($section);
        $section->set('status', $status);
        $section->update();
    }

    /**
     * Change the content of a library section.
     *
     * @param section $section a library section of the newsletter
     * @param array $content the content
     * @param string|null $variant a new variant, null to keep it
     * @return void
     */
    public function update_content(section $section, array $content, ?string $variant = null): void {
        $this->require_edit($section);
        $section->set_content($content);
        if ($variant !== null) {
            $type = $section->get_section_type();
            $section->set('variant', $type ? $type->resolve_variant($variant) : $variant);
        }
        $section->update();
    }

    /**
     * Delete a library section. Its copies in issues stay, without the link to it.
     *
     * @param int $sectionid the section
     * @return void
     */
    public function delete(int $sectionid): void {
        global $DB;

        $section = $this->get_section($sectionid);
        $this->require_edit($section);
        $DB->set_field('newsletter_sections', 'sourceid', 0, ['sourceid' => $sectionid]);
        issue_sections::delete_files($this->newsletter->get_context(), $sectionid);
        $section->delete();
    }

    /**
     * The sections of the library, newest changes first.
     *
     * @param string|null $status only sections with this status
     * @param string|null $type only sections of this type
     * @return section[]
     */
    public function get_sections(?string $status = null, ?string $type = null): array {
        $conditions = ['newsletterid' => $this->newsletter->get_instance()->id, 'issueid' => 0];
        if ($status !== null && $status !== '') {
            $conditions['status'] = $status;
        }
        if ($type !== null && $type !== '') {
            $conditions['type'] = $type;
        }
        return array_values(section::get_records($conditions, 'timemodified', 'DESC'));
    }
}
