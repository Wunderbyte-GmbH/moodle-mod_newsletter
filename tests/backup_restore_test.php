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
 * Tests for backup and restore of newsletters.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_newsletter;

use backup;
use backup_controller;
use restore_controller;

#[\PHPUnit\Framework\Attributes\CoversClass(\restore_newsletter_activity_structure_step::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\backup_newsletter_activity_structure_step::class)]
/**
 * Tests that a backup restores issues, their files and the related user data with the right ids.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \restore_newsletter_activity_structure_step
 * @covers    \backup_newsletter_activity_structure_step
 */
final class backup_restore_test extends \advanced_testcase {
    /**
     * Back up a newsletter with user data and restore it into a new course.
     *
     * @return void
     */
    public function test_backup_and_restore(): void {
        global $CFG, $DB, $USER;

        require_once($CFG->dirroot . '/mod/newsletter/lib.php');
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $module = $this->getDataGenerator()->create_module('newsletter', ['course' => $course->id]);
        $context = \context_module::instance($module->cmid);
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');

        $fs = get_file_storage();
        $stylesheet = $fs->create_file_from_string([
            'contextid' => $context->id, 'component' => 'mod_newsletter', 'filearea' => 'stylesheets',
            'itemid' => $module->id, 'filepath' => '/', 'filename' => 'brand.css',
        ], 'p { color: red; }');
        $issue = $this->getDataGenerator()->get_plugin_generator('mod_newsletter')->create_issue([
            'newsletterid' => $module->id,
            'stylesheetid' => $stylesheet->get_id(),
            'userfilter' => json_encode([
                ['pf' => 'city', 'operator' => '=', 'value' => 'Graz'],
                ['pf' => 'id > 0 AND 1 = 0 AND u.id', 'operator' => '>', 'value' => '0', 'addcondition' => 'AND'],
            ]),
        ]);
        $fs->create_file_from_string([
            'contextid' => $context->id, 'component' => 'mod_newsletter', 'filearea' => 'issue',
            'itemid' => $issue->id, 'filepath' => '/', 'filename' => 'image.png',
        ], 'image');
        $DB->insert_record('newsletter_subscriptions', [
            'newsletterid' => $module->id, 'userid' => $student->id, 'health' => 0,
            'timesubscribed' => time(), 'timestatuschanged' => time(), 'subscriberid' => $teacher->id,
            'unsubscriberid' => 0, 'sentnewsletters' => 1, 'nounsublink' => 0, 'guestsignup' => 0,
        ]);
        $DB->insert_record('newsletter_bounces', [
            'userid' => $student->id, 'issueid' => $issue->id, 'statuscode' => '5.1.1',
            'timecreated' => time(), 'type' => 0, 'timereceived' => time(),
        ]);
        $DB->insert_record('newsletter_deliveries', [
            'userid' => $student->id, 'issueid' => $issue->id, 'newsletterid' => $module->id,
            'delivered' => 1, 'deliverytime' => time(),
        ]);

        // Back up the activity with user data.
        $bc = new backup_controller(
            backup::TYPE_1ACTIVITY,
            $module->cmid,
            backup::FORMAT_MOODLE,
            backup::INTERACTIVE_NO,
            backup::MODE_GENERAL,
            $USER->id
        );
        $bc->get_plan()->get_setting('users')->set_value(true);
        $bc->execute_plan();
        $file = $bc->get_results()['backup_destination'];
        $bc->destroy();
        $backupid = 'newsletter_' . random_string(8);
        $file->extract_to_pathname(get_file_packer('application/vnd.moodle.backup'), make_backup_temp_directory($backupid));

        // Restore into a new course.
        $newcourse = $this->getDataGenerator()->create_course();
        $rc = new restore_controller(
            $backupid,
            $newcourse->id,
            backup::INTERACTIVE_NO,
            backup::MODE_GENERAL,
            $USER->id,
            backup::TARGET_EXISTING_ADDING
        );
        $rc->get_plan()->get_setting('users')->set_value(true);
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();

        $newmodule = $DB->get_record('newsletter', ['course' => $newcourse->id], '*', MUST_EXIST);
        $newcm = get_coursemodule_from_instance('newsletter', $newmodule->id);
        $newcontext = \context_module::instance($newcm->id);
        $newissue = $DB->get_record('newsletter_issues', ['newsletterid' => $newmodule->id], '*', MUST_EXIST);

        // The stylesheet points at the restored file.
        $newstylesheet = $fs->get_file($newcontext->id, 'mod_newsletter', 'stylesheets', $newmodule->id, '/', 'brand.css');
        $this->assertNotEmpty($newstylesheet);
        $this->assertEquals($newstylesheet->get_id(), $newissue->stylesheetid);

        // Only the valid filter condition survives.
        $filters = userfilter::get_valid_filters($newissue->userfilter);
        $this->assertCount(1, $filters);
        $this->assertSame('city', $filters[0]->pf);

        // Editor images come along.
        $this->assertTrue($fs->file_exists($newcontext->id, 'mod_newsletter', 'issue', $newissue->id, '/', 'image.png'));

        // Bounces and deliveries are restored for the new issue, subscriptions keep their actors.
        $this->assertTrue($DB->record_exists('newsletter_bounces', ['issueid' => $newissue->id, 'userid' => $student->id]));
        $this->assertTrue($DB->record_exists('newsletter_deliveries', [
            'issueid' => $newissue->id, 'newsletterid' => $newmodule->id, 'userid' => $student->id,
        ]));
        $subscription = $DB->get_record('newsletter_subscriptions', ['newsletterid' => $newmodule->id], '*', MUST_EXIST);
        $this->assertEquals($student->id, $subscription->userid);
        $this->assertEquals($teacher->id, $subscription->subscriberid);
    }
}
