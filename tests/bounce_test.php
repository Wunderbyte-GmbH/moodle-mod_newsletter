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
 * Tests for bounce processing.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_newsletter;

use mod_newsletter\bounce\bounceprocessor;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_newsletter\bounce\bounceprocessor::class)]
/**
 * Tests that only bounces of mails this site sent are recorded.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \mod_newsletter\bounce\bounceprocessor
 */
final class bounce_test extends \advanced_testcase {
    /** @var \stdClass the subscriber. */
    private $user;

    /** @var \stdClass the issue that was sent. */
    private $issue;

    /**
     * A newsletter with one subscriber and one issue.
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

        $course = $this->getDataGenerator()->create_course();
        $module = $this->getDataGenerator()->create_module('newsletter', ['course' => $course->id]);
        $newsletter = newsletter::get_newsletter_by_instance($module->id);
        $this->user = $this->getDataGenerator()->create_user(['email' => 'gone@example.com']);
        $newsletter->subscribe($this->user->id, true);
        $this->issue = $this->getDataGenerator()->get_plugin_generator('mod_newsletter')
            ->create_issue(['newsletterid' => $module->id]);
    }

    /**
     * Write a delivery status notification quoting the given Message-ID and process it.
     *
     * @param string $messageid the Message-ID of the bounced mail
     * @param bool $testrun process as a test run
     * @return void
     */
    private function process_bounce(string $messageid, bool $testrun = false): void {
        $dir = make_request_directory();
        $eml = "Return-path: <>\r\n"
            . "From: Mail Delivery System <Mailer-Daemon@example.net>\r\n"
            . "To: newsletter@example.com\r\n"
            . "Subject: Mail delivery failed: returning message to sender\r\n"
            . "X-Failed-Recipients: gone@example.com\r\n"
            . "Message-Id: <E1Gec@example.net>\r\n"
            . "Date: Mon, 30 Oct 2026 15:49:34 +0100\r\n"
            . "\r\n"
            . "A message that you sent could not be delivered to one or more of its\r\n"
            . "recipients. This is a permanent error. The following address(es) failed:\r\n"
            . "\r\n"
            . "  gone@example.com\r\n"
            . "    SMTP error from remote mail server after RCPT TO:<gone@example.com>:\r\n"
            . "    host mx.example.com: 550 Requested action not taken: mailbox unavailable\r\n"
            . "\r\n"
            . "------ This is a copy of the message, including all the headers. ------\r\n"
            . "\r\n"
            . "To: gone@example.com\r\n"
            . "Subject: Test issue\r\n"
            . "Message-ID: $messageid\r\n";
        file_put_contents($dir . '/bounce.eml', $eml);

        $processor = new bounceprocessor((object) []);
        $processor->setNeutralProcessMode();
        $this->assertTrue($processor->openEmlFolder($dir));
        ob_start();
        if ($testrun) {
            $processor->testrun();
        } else {
            $processor->process_bounces();
        }
        ob_end_clean();
        // The bounce library raises the time limit; the test framework expects it unchanged.
        set_time_limit(0);
    }

    /**
     * A bounce quoting the Message-ID this site sent is recorded for that issue.
     *
     * @return void
     */
    public function test_genuine_bounce_is_recorded(): void {
        global $DB;

        $this->process_bounce(newsletter_get_email_message_id($this->issue->id, $this->user->id, 'example.com'));

        $bounces = $DB->get_records('newsletter_bounces', ['userid' => $this->user->id]);
        $this->assertCount(1, $bounces);
        $this->assertEquals($this->issue->id, reset($bounces)->issueid);
        $this->assertEquals(NEWSLETTER_BOUNCE_HARD, reset($bounces)->type);
    }

    /**
     * A bounce without a valid token is ignored.
     *
     * @return void
     */
    public function test_forged_bounce_is_ignored(): void {
        global $DB;

        $forged = '<nl-' . $this->issue->id . '-' . $this->user->id . '-' . str_repeat('a', 64) . '@example.com>';
        $this->process_bounce($forged);
        $this->process_bounce('<' . hash('sha256', $this->issue->id . 'to' . $this->user->id) . '@example.com>');

        $this->assertFalse($DB->record_exists('newsletter_bounces', ['userid' => $this->user->id]));
    }

    /**
     * A test run records nothing.
     *
     * @return void
     */
    public function test_testrun_records_nothing(): void {
        global $DB;

        $this->process_bounce(newsletter_get_email_message_id($this->issue->id, $this->user->id, 'example.com'), true);

        $this->assertFalse($DB->record_exists('newsletter_bounces', ['userid' => $this->user->id]));
    }
}
