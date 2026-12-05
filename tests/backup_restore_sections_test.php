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

namespace mod_newsletter;

use backup;
use backup_controller;
use mod_newsletter\local\section\issue_sections;
use mod_newsletter\local\section\section;
use mod_newsletter\tests\section_testcase;
use restore_controller;

#[\PHPUnit\Framework\Attributes\CoversClass(\restore_newsletter_activity_structure_step::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\backup_newsletter_activity_structure_step::class)]
/**
 * Tests that a backup restores section issues, the section library, their files and the newsletter style.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \restore_newsletter_activity_structure_step
 * @covers    \backup_newsletter_activity_structure_step
 */
final class backup_restore_sections_test extends section_testcase {
    /**
     * Back up the test newsletter and restore it into a new course.
     *
     * @param bool $users whether to include user data
     * @return \stdClass the restored newsletter record
     */
    private function backup_and_restore(bool $users): \stdClass {
        global $CFG, $DB, $USER;

        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

        $bc = new backup_controller(
            backup::TYPE_1ACTIVITY,
            $this->module->cmid,
            backup::FORMAT_MOODLE,
            backup::INTERACTIVE_NO,
            backup::MODE_GENERAL,
            $USER->id
        );
        $bc->get_plan()->get_setting('users')->set_value($users);
        $bc->execute_plan();
        $file = $bc->get_results()['backup_destination'];
        $bc->destroy();
        $backupid = 'newsletter_' . random_string(8);
        $file->extract_to_pathname(get_file_packer('application/vnd.moodle.backup'), make_backup_temp_directory($backupid));

        $newcourse = $this->getDataGenerator()->create_course();
        $rc = new restore_controller(
            $backupid,
            $newcourse->id,
            backup::INTERACTIVE_NO,
            backup::MODE_GENERAL,
            $USER->id,
            backup::TARGET_EXISTING_ADDING
        );
        $rc->get_plan()->get_setting('users')->set_value($users);
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();

        return $DB->get_record('newsletter', ['course' => $newcourse->id], '*', MUST_EXIST);
    }

    /**
     * Sections, their order, files, library status and source links come back with new ids.
     *
     * @return void
     */
    public function test_sections_are_restored(): void {
        global $DB;

        $this->setAdminUser();
        $context = \context_module::instance($this->module->cmid);
        $fs = get_file_storage();
        $DB->update_record('newsletter', (object) [
            'id' => $this->module->id, 'theme' => 'classic', 'accentcolor' => '#336699',
        ]);
        $fs->create_file_from_string([
            'contextid' => $context->id, 'component' => 'mod_newsletter', 'filearea' => 'logo',
            'itemid' => 0, 'filepath' => '/', 'filename' => 'logo.png',
        ], 'logo');

        $this->setUser($this->teacher);
        $source = $this->create_section(0, 'article', ['title' => 'From the library'], ['status' => section::STATUS_READY]);
        $issue = $this->create_section_issue(['theme' => 'minimal']);
        $this->create_section($issue->id, 'header', ['title' => 'December news']);
        $copy = (new issue_sections($this->newsletter, $issue))->insert_from_library($source->get('id'));
        $this->create_section($issue->id, 'intro', ['text' => '<p>Only Graz</p>'], [
            'userfilter' => self::filter([['pf' => 'city', 'operator' => '=', 'value' => 'Graz']]),
        ]);
        $fs->create_file_from_string([
            'contextid' => $context->id, 'component' => 'mod_newsletter', 'filearea' => issue_sections::FILE_AREA,
            'itemid' => $copy->get('id'), 'filepath' => '/', 'filename' => 'photo.jpg',
        ], 'photo');
        $this->setAdminUser();

        $restored = $this->backup_and_restore(true);

        $this->assertSame('classic', $restored->theme);
        $this->assertSame('#336699', $restored->accentcolor);
        $newcm = get_coursemodule_from_instance('newsletter', $restored->id);
        $newcontext = \context_module::instance($newcm->id);
        $this->assertTrue($fs->file_exists($newcontext->id, 'mod_newsletter', 'logo', 0, '/', 'logo.png'));

        $newissue = $DB->get_record('newsletter_issues', ['newsletterid' => $restored->id], '*', MUST_EXIST);
        $this->assertSame('sections', $newissue->format);
        $this->assertSame('minimal', $newissue->theme);

        $sections = array_values($DB->get_records('newsletter_sections', ['issueid' => $newissue->id], 'sortorder ASC'));
        $this->assertSame(['header', 'article', 'intro'], array_column($sections, 'type'));
        $this->assertStringContainsString('Graz', $sections[2]->userfilter);

        $newsource = $DB->get_record('newsletter_sections', ['newsletterid' => $restored->id, 'issueid' => 0], '*', MUST_EXIST);
        $this->assertSame(section::STATUS_READY, $newsource->status);
        $this->assertEquals($newsource->id, $sections[1]->sourceid);
        $this->assertNotEquals($source->get('id'), $newsource->id);
        $this->assertEquals($this->teacher->id, $newsource->authorid);

        $this->assertTrue(
            $fs->file_exists($newcontext->id, 'mod_newsletter', issue_sections::FILE_AREA, $sections[1]->id, '/', 'photo.jpg')
        );
    }

    /**
     * Without user data the content is restored, the authors are not.
     *
     * @return void
     */
    public function test_sections_without_users(): void {
        global $DB, $USER;

        $this->setUser($this->teacher);
        $this->create_section(0, 'intro', ['text' => '<p>Library text</p>']);
        $this->setAdminUser();

        $restored = $this->backup_and_restore(false);

        $section = $DB->get_record('newsletter_sections', ['newsletterid' => $restored->id], '*', MUST_EXIST);
        $this->assertStringContainsString('Library text', $section->data);
        $this->assertEquals($USER->id, $section->authorid);
    }
}
