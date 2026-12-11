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
 * Tests for the subscriber list on the manage subscriptions page.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_newsletter;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_newsletter\newsletter::class)]
/**
 * The subscriber list shows email addresses only to people the site lets see them (issue #79).
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \mod_newsletter\newsletter::view
 * @covers    \mod_newsletter\newsletter::get_filter_sql
 * @covers    \mod_newsletter\newsletter::can_view_subscriber_emails
 */
final class subscription_list_test extends \advanced_testcase {
    /** @var newsletter the newsletter under test. */
    private $newsletter;

    /** @var \stdClass a subscribed student. */
    private $student;

    /** @var \stdClass an editing teacher of the course. */
    private $teacher;

    /**
     * Common fixture setup.
     *
     * @return void
     */
    protected function setUp(): void {
        global $CFG, $PAGE;

        parent::setUp();
        require_once($CFG->dirroot . '/mod/newsletter/lib.php');
        $this->resetAfterTest();
        // Newsletter objects are cached per context id, which the test database reuses.
        \mod_newsletter_instance_store::unregister();

        $course = $this->getDataGenerator()->create_course();
        $module = $this->getDataGenerator()->create_module('newsletter', ['course' => $course->id]);
        $this->newsletter = newsletter::get_newsletter_by_instance($module->id);
        $this->student = $this->getDataGenerator()->create_and_enrol($course, 'student', [
            'email' => 'subscriber79@example.com',
        ]);
        $this->newsletter->subscribe($this->student->id, true);
        $this->teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');

        $PAGE->set_url('/mod/newsletter/view.php', ['id' => $module->cmid]);
        $PAGE->set_context(\context_module::instance($module->cmid));
    }

    /**
     * Render the manage subscriptions page and collect the PHP warnings it raises.
     *
     * @param string $orderby the sort order asked for
     * @return array the page HTML and the warnings
     */
    private function render_page(string $orderby = ''): array {
        $params = [
            NEWSLETTER_PARAM_ACTION => NEWSLETTER_ACTION_MANAGE_SUBSCRIPTIONS,
            NEWSLETTER_PARAM_GROUP_BY => NEWSLETTER_GROUP_BY_DEFAULT,
            NEWSLETTER_PARAM_ISSUE => NEWSLETTER_NO_ISSUE,
            NEWSLETTER_PARAM_FROM => NEWSLETTER_FROM_DEFAULT,
            NEWSLETTER_PARAM_COUNT => NEWSLETTER_COUNT_DEFAULT,
            NEWSLETTER_PARAM_TO => NEWSLETTER_TO_DEFAULT,
            NEWSLETTER_PARAM_SUBSCRIPTION => NEWSLETTER_SUBSCRIPTION_DEFAULT,
            NEWSLETTER_PARAM_CONFIRM => NEWSLETTER_CONFIRM_UNKNOWN,
            NEWSLETTER_PARAM_USER => NEWSLETTER_NO_USER,
            NEWSLETTER_PARAM_SEARCH => '',
            NEWSLETTER_PARAM_STATUS => 10,
            NEWSLETTER_PARAM_RESETBUTTON => '',
            NEWSLETTER_PARAM_ORDERBY => $orderby,
            NEWSLETTER_PARAM_EMBED => false,
        ];
        $warnings = [];
        set_error_handler(function (int $errno, string $message) use (&$warnings): bool {
            $warnings[] = $message;
            return true;
        }, E_WARNING | E_NOTICE);
        try {
            $html = $this->newsletter->view($params);
        } finally {
            restore_error_handler();
        }
        return [$html, $warnings];
    }

    /**
     * With email among the identity fields, the list shows and sorts by email address.
     *
     * @return void
     */
    public function test_email_shown_when_identity_field(): void {
        $this->setAdminUser();

        $this->assertTrue($this->newsletter->can_view_subscriber_emails());
        [$html, $warnings] = $this->render_page('email');

        $this->assertSame([], $warnings);
        $this->assertStringContainsString('mailto:subscriber79@example.com', $html);
        $this->assertStringContainsString('<option value="email"', $html);
    }

    /**
     * Without email in "Show user identity", the list has no email column and no warnings.
     *
     * @return void
     */
    public function test_email_hidden_when_not_identity_field(): void {
        set_config('showuseridentity', 'idnumber');
        $this->setAdminUser();

        $this->assertFalse($this->newsletter->can_view_subscriber_emails());
        // Sorting by email must not reach the query: it does not select the email (PostgreSQL refuses).
        [$html, $warnings] = $this->render_page('email');

        $this->assertSame([], $warnings);
        $this->assertStringNotContainsString('subscriber79@example.com', $html);
        $this->assertStringNotContainsString('<option value="email"', $html);
        $this->assertStringContainsString(fullname($this->student), $html);
    }

    /**
     * People without moodle/site:viewuseridentity do not see email addresses either.
     *
     * @return void
     */
    public function test_email_hidden_without_viewuseridentity(): void {
        global $DB;

        $roleid = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        assign_capability('moodle/site:viewuseridentity', CAP_PROHIBIT, $roleid, \context_system::instance(), true);
        $this->setUser($this->teacher);

        $this->assertFalse($this->newsletter->can_view_subscriber_emails());
        [$html, $warnings] = $this->render_page('email');

        $this->assertSame([], $warnings);
        $this->assertStringNotContainsString('subscriber79@example.com', $html);
        $this->assertStringContainsString(fullname($this->student), $html);
    }
}
