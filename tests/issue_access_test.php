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
 * Tests for who may read issues and their files, and who may sign up as guest.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_newsletter;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_newsletter\newsletter::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('newsletter_pluginfile')]
/**
 * Tests for the read page, newsletter_pluginfile() and the guest signup.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \mod_newsletter\newsletter::view
 * @covers    ::newsletter_pluginfile
 */
final class issue_access_test extends \advanced_testcase {
    /** @var \stdClass the course. */
    private $course;

    /** @var \stdClass the course module record from the generator. */
    private $module;

    /** @var newsletter the newsletter. */
    private $newsletter;

    /** @var \stdClass a student living in Wien. */
    private $student;

    /**
     * A newsletter and a student.
     *
     * @return void
     */
    protected function setUp(): void {
        global $CFG;

        parent::setUp();
        require_once($CFG->dirroot . '/mod/newsletter/lib.php');
        require_once($CFG->dirroot . '/mod/newsletter/guest_signup_form.php');
        $this->resetAfterTest();
        // Newsletter objects are cached per context id, which the test database reuses.
        \mod_newsletter_instance_store::unregister();

        $this->course = $this->getDataGenerator()->create_course();
        $this->module = $this->getDataGenerator()->create_module('newsletter', [
            'course' => $this->course->id, 'allowguestusersubscriptions' => 0,
        ]);
        $this->newsletter = newsletter::get_newsletter_by_instance($this->module->id);
        $this->student = $this->getDataGenerator()->create_and_enrol($this->course, 'student', ['city' => 'Wien']);
    }

    /**
     * Set up the page for the newsletter.
     *
     * @return void
     */
    private function set_page(): void {
        global $PAGE;
        $PAGE->set_url('/mod/newsletter/view.php', ['id' => $this->module->cmid]);
        $PAGE->set_context(\context_module::instance($this->module->cmid));
    }

    /**
     * Create an issue.
     *
     * @param array $record issue fields
     * @return \stdClass
     */
    private function create_issue(array $record = []): \stdClass {
        return $this->getDataGenerator()->get_plugin_generator('mod_newsletter')
            ->create_issue($record + ['newsletterid' => $this->module->id]);
    }

    /**
     * Read an issue on the read page as the current user.
     *
     * @param int $issueid the issue
     * @return string html
     */
    private function read(int $issueid): string {
        $this->set_page();
        return $this->newsletter->view([
            NEWSLETTER_PARAM_ACTION => NEWSLETTER_ACTION_READ_ISSUE,
            NEWSLETTER_PARAM_ISSUE => $issueid,
        ]);
    }

    /**
     * Whether an attachment of the issue is refused to the current user.
     *
     * The issue gets a real attachment, so a refusal is not just a missing file.
     *
     * @param \stdClass $issue the issue
     * @return bool true when refused, false when sending started
     */
    private function pluginfile_refused(\stdClass $issue): bool {
        $cm = get_coursemodule_from_instance('newsletter', $issue->newsletterid);
        $context = \context_module::instance($cm->id);
        get_file_storage()->create_file_from_string([
            'contextid' => $context->id, 'component' => 'mod_newsletter',
            'filearea' => NEWSLETTER_FILE_AREA_ATTACHMENT, 'itemid' => $issue->id,
            'filepath' => '/', 'filename' => 'note.txt',
        ], 'attachment content');

        [$course, $cm] = get_course_and_cm_from_cmid($this->module->cmid, 'newsletter');
        // Sending starts with header(), which fails under PHPUnit. Stop at that first warning on every
        // PHPUnit version (newer ones only report it and carry on sending).
        set_error_handler(function (int $errno, string $errstr): bool {
            throw new \RuntimeException($errstr);
        }, E_WARNING);
        ob_start();
        try {
            $result = newsletter_pluginfile(
                $course,
                $cm,
                \context_module::instance($cm->id),
                NEWSLETTER_FILE_AREA_ATTACHMENT,
                [$issue->id, 'note.txt'],
                false,
                ['dontdie' => true]
            );
        } catch (\RuntimeException $e) {
            // The file was on its way out.
            $this->assertStringContainsString('headers already sent', $e->getMessage());
            $result = null;
        } finally {
            ob_end_clean();
            restore_error_handler();
        }
        return $result === false;
    }

    /**
     * Students fetch attachments of published issues meant for them.
     *
     * @return void
     */
    public function test_published_issue_attachment(): void {
        $issue = $this->create_issue();
        $this->setUser($this->student);

        $this->assertFalse($this->pluginfile_refused($issue));
    }

    /**
     * Students cannot read unpublished issues, nor fetch their files.
     *
     * @return void
     */
    public function test_unpublished_issue(): void {
        $issue = $this->create_issue(['publishon' => time() + DAYSECS, 'delivered' => 0]);
        $this->setUser($this->student);

        $this->assertTrue($this->pluginfile_refused($issue));
        $this->expectException(\required_capability_exception::class);
        $this->read($issue->id);
    }

    /**
     * Students cannot read drafts, even when their publishing date has passed.
     *
     * @return void
     */
    public function test_draft_issue(): void {
        $issue = $this->create_issue(['draft' => 1, 'delivered' => 0]);
        $this->setUser($this->student);

        $this->assertTrue($this->pluginfile_refused($issue));
        $this->expectException(\required_capability_exception::class);
        $this->read($issue->id);
    }

    /**
     * Issues aimed at other users by the user filter are hidden, matching ones are shown.
     *
     * @return void
     */
    public function test_filtered_issue(): void {
        $graz = $this->create_issue(['userfilter' => json_encode([['pf' => 'city', 'operator' => '=', 'value' => 'Graz']])]);
        $wien = $this->create_issue([
            'userfilter' => json_encode([['pf' => 'city', 'operator' => '=', 'value' => 'Wien']]),
            'htmlcontent' => '<p>For Wien</p>',
        ]);
        $this->setUser($this->student);

        $this->assertTrue($this->pluginfile_refused($graz));
        $this->assertStringContainsString('For Wien', $this->read($wien->id));
        $this->expectException(\required_capability_exception::class);
        $this->read($graz->id);
    }

    /**
     * Issues of other newsletters are not served from this context.
     *
     * @return void
     */
    public function test_pluginfile_foreign_issue(): void {
        $other = $this->getDataGenerator()->create_module('newsletter', ['course' => $this->course->id]);
        $issue = $this->getDataGenerator()->get_plugin_generator('mod_newsletter')
            ->create_issue(['newsletterid' => $other->id]);
        $this->setUser($this->student);

        $this->assertTrue($this->pluginfile_refused($issue));
    }

    /**
     * A guest signup submitted to a newsletter that does not allow it creates no account.
     *
     * @return void
     */
    public function test_guest_signup_refused_when_disabled(): void {
        global $DB;

        set_config('registerauth', 'email');
        // Moodle 5.0 and later force login on new sites, which would refuse the page before the check under test.
        set_config('forcelogin', 0);
        $this->setUser(null);
        $this->set_page();
        \mod_newsletter_guest_signup_form::mock_submit([
            'id' => $this->module->cmid,
            'embed' => 0,
            NEWSLETTER_PARAM_ACTION => NEWSLETTER_ACTION_GUESTSUBSCRIBE,
            'firstname' => 'Eve',
            'lastname' => 'Spammer',
            'email' => 'victim@example.com',
        ]);

        try {
            $this->newsletter->view([
                NEWSLETTER_PARAM_ACTION => NEWSLETTER_ACTION_GUESTSUBSCRIBE,
                'embed' => 0,
            ]);
            $this->fail('A redirect was expected.');
        } catch (\moodle_exception $e) {
            $this->assertStringContainsString('Unsupported redirect', $e->getMessage());
        }
        $this->assertFalse($DB->record_exists('user', ['email' => 'victim@example.com']));
    }
}
