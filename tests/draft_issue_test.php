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
 * Tests for draft issues and the publishissue capability.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_newsletter;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_newsletter\newsletter::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_newsletter\task\send_newsletter::class)]
/**
 * Drafts are never sent; only users with mod/newsletter:publishissue release issues.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \mod_newsletter\newsletter
 * @covers    \mod_newsletter\task\send_newsletter
 */
final class draft_issue_test extends \advanced_testcase {
    /** @var \stdClass the course. */
    private $course;

    /** @var \stdClass the course module record from the generator. */
    private $module;

    /** @var newsletter the newsletter. */
    private $newsletter;

    /**
     * A newsletter in a course.
     *
     * @return void
     */
    protected function setUp(): void {
        global $CFG;

        parent::setUp();
        require_once($CFG->dirroot . '/mod/newsletter/lib.php');
        $this->resetAfterTest();
        // Newsletter objects are cached per context id, which the test database reuses.
        \mod_newsletter_instance_store::unregister();

        $this->course = $this->getDataGenerator()->create_course();
        $this->module = $this->getDataGenerator()->create_module('newsletter', ['course' => $this->course->id]);
        $this->newsletter = newsletter::get_newsletter_by_instance($this->module->id);
    }

    /**
     * Call a private method of the newsletter.
     *
     * @param string $method the method
     * @param array $args its arguments
     * @return mixed
     */
    private function call(string $method, array $args) {
        $reflection = new \ReflectionMethod($this->newsletter, $method);
        $reflection->setAccessible(true);
        return $reflection->invokeArgs($this->newsletter, $args);
    }

    /**
     * Form data for a new issue.
     *
     * @param int $publishon publishing date entered
     * @param int $draft draft checkbox
     * @return \stdClass
     */
    private function form_data(int $publishon, int $draft = 0): \stdClass {
        return (object) [
            'title' => 'New issue', 'publishon' => $publishon, 'draft' => $draft,
            'stylesheetid' => NEWSLETTER_DEFAULT_STYLESHEET, 'toc' => 0,
        ];
    }

    /**
     * Run the send task, swallowing its output and mails.
     *
     * @return void
     */
    private function run_send_task(): void {
        $sink = $this->redirectEmails();
        ob_start();
        (new task\send_newsletter())->execute();
        ob_end_clean();
        $sink->close();
    }

    /**
     * Teachers, editing teachers and managers may publish by default, students may not.
     *
     * @return void
     */
    public function test_default_capability(): void {
        $context = \context_module::instance($this->module->cmid);
        foreach (['teacher' => true, 'editingteacher' => true, 'manager' => true, 'student' => false] as $role => $expected) {
            $user = $this->getDataGenerator()->create_and_enrol($this->course, $role);
            $this->assertSame($expected, has_capability('mod/newsletter:publishissue', $context, $user), $role);
        }
    }

    /**
     * Without publishissue an issue is saved as a draft, whatever the form says.
     *
     * @return void
     */
    public function test_issue_saved_as_draft_without_capability(): void {
        global $DB;

        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'teacher');
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'teacher']);
        assign_capability(
            'mod/newsletter:publishissue',
            CAP_PROHIBIT,
            $roleid,
            \context_module::instance($this->module->cmid)->id
        );
        $this->setUser($teacher);

        $issue = $this->call('return_issue_from_form_data', [$this->form_data(time() - HOURSECS)]);

        $this->assertSame(1, $issue->draft);
        $this->assertGreaterThan(time(), $issue->publishon);
    }

    /**
     * With publishissue the form decides about date and draft.
     *
     * @return void
     */
    public function test_issue_scheduled_with_capability(): void {
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'teacher');
        $this->setUser($teacher);
        $publishon = time() + HOURSECS;

        $issue = $this->call('return_issue_from_form_data', [$this->form_data($publishon)]);
        $this->assertSame(0, $issue->draft);
        $this->assertSame($publishon, $issue->publishon);

        $issue = $this->call('return_issue_from_form_data', [$this->form_data($publishon, 1)]);
        $this->assertSame(1, $issue->draft);
    }

    /**
     * A duplicate starts as a draft.
     *
     * @return void
     */
    public function test_duplicate_is_draft(): void {
        global $DB;

        $this->setAdminUser();
        $issue = $this->getDataGenerator()->get_plugin_generator('mod_newsletter')
            ->create_issue(['newsletterid' => $this->module->id]);

        $copyid = $this->call('duplicate_issue', [$issue->id]);

        $this->assertEquals(1, $DB->get_field('newsletter_issues', 'draft', ['id' => $copyid]));
    }

    /**
     * The send task leaves drafts alone and sends them once released.
     *
     * @return void
     */
    public function test_drafts_are_not_sent(): void {
        global $DB;

        $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->newsletter->subscribe($student->id, true);
        $issue = $this->getDataGenerator()->get_plugin_generator('mod_newsletter')->create_issue([
            'newsletterid' => $this->module->id, 'draft' => 1,
            'publishon' => time() - HOURSECS, 'delivered' => NEWSLETTER_DELIVERY_STATUS_UNKNOWN,
        ]);

        $this->run_send_task();
        $this->assertFalse($DB->record_exists('newsletter_deliveries', ['issueid' => $issue->id]));

        $DB->set_field('newsletter_issues', 'draft', 0, ['id' => $issue->id]);
        $this->run_send_task();
        $this->assertTrue($DB->record_exists('newsletter_deliveries', ['issueid' => $issue->id, 'userid' => $student->id]));
    }
}
