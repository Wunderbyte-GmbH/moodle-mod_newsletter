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
 * Tests for the privacy provider.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_newsletter\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_newsletter\privacy\provider::class)]
/**
 * Tests for \mod_newsletter\privacy\provider.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \mod_newsletter\privacy\provider
 */
final class provider_test extends \core_privacy\tests\provider_testcase {
    /** @var \stdClass the newsletter instance. */
    private $module;

    /** @var \context_module its context. */
    private $context;

    /** @var \stdClass subscriber with a delivery and a bounce. */
    private $alice;

    /** @var \stdClass subscriber that Alice subscribed. */
    private $bob;

    /** @var \stdClass user with only a bounce left. */
    private $carol;

    /**
     * A newsletter with an issue, subscriptions, a delivery and bounces.
     *
     * @return void
     */
    protected function setUp(): void {
        global $CFG, $DB;

        parent::setUp();
        require_once($CFG->dirroot . '/mod/newsletter/lib.php');
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $this->module = $this->getDataGenerator()->create_module('newsletter', ['course' => $course->id]);
        $this->context = \context_module::instance($this->module->cmid);
        $this->alice = $this->getDataGenerator()->create_user();
        $this->bob = $this->getDataGenerator()->create_user();
        $this->carol = $this->getDataGenerator()->create_user();
        $issue = $this->getDataGenerator()->get_plugin_generator('mod_newsletter')
            ->create_issue(['newsletterid' => $this->module->id, 'title' => 'First issue']);

        $this->subscribe($this->alice->id, $this->alice->id);
        $this->subscribe($this->bob->id, $this->alice->id);
        $DB->insert_record('newsletter_deliveries', [
            'userid' => $this->alice->id, 'issueid' => $issue->id, 'newsletterid' => $this->module->id,
            'delivered' => 1, 'deliverytime' => time(),
        ]);
        foreach ([$this->alice, $this->carol] as $user) {
            $DB->insert_record('newsletter_bounces', [
                'userid' => $user->id, 'issueid' => $issue->id, 'statuscode' => '5.1.1',
                'timecreated' => time(), 'type' => 0, 'timereceived' => time(),
            ]);
        }
    }

    /**
     * Insert a subscription.
     *
     * @param int $userid the subscriber
     * @param int $subscriberid who subscribed them
     * @return void
     */
    private function subscribe(int $userid, int $subscriberid): void {
        global $DB;
        $DB->insert_record('newsletter_subscriptions', [
            'newsletterid' => $this->module->id, 'userid' => $userid, 'health' => 0,
            'timesubscribed' => time(), 'timestatuschanged' => time(), 'subscriberid' => $subscriberid,
            'unsubscriberid' => 0, 'sentnewsletters' => 1, 'nounsublink' => 0, 'guestsignup' => 0,
        ]);
    }

    /**
     * Every kind of data puts the user in the context.
     *
     * @return void
     */
    public function test_contexts_and_users(): void {
        foreach ([$this->alice, $this->bob, $this->carol] as $user) {
            $this->assertEquals([$this->context->id], provider::get_contexts_for_userid($user->id)->get_contextids());
        }
        $other = $this->getDataGenerator()->create_user();
        $this->assertEmpty(provider::get_contexts_for_userid($other->id)->get_contextids());

        $userlist = new userlist($this->context, 'mod_newsletter');
        provider::get_users_in_context($userlist);
        $expected = [$this->alice->id, $this->bob->id, $this->carol->id];
        sort($expected);
        $actual = $userlist->get_userids();
        sort($actual);
        $this->assertEquals($expected, $actual);
    }

    /**
     * The export has the subscription, deliveries and bounces.
     *
     * @return void
     */
    public function test_export_user_data(): void {
        $this->export_context_data_for_user($this->alice->id, $this->context, 'mod_newsletter');
        $data = writer::with_context($this->context)->get_data([]);

        $this->assertNotEmpty($data->subscription);
        $this->assertCount(1, $data->deliveries);
        $this->assertSame('First issue', $data->deliveries[0]['issue']);
        $this->assertCount(1, $data->bounces);
        $this->assertSame(1, $data->subscriptionsofotherssubscribedbyyou);
    }

    /**
     * Subscribers of a newsletter without issues are exported too.
     *
     * @return void
     */
    public function test_export_without_issues(): void {
        global $DB;

        $DB->delete_records('newsletter_issues');
        $this->export_context_data_for_user($this->bob->id, $this->context, 'mod_newsletter');

        $this->assertNotEmpty(writer::with_context($this->context)->get_data([])->subscription);
    }

    /**
     * Deleting a user removes their data and anonymises their actions on others.
     *
     * @return void
     */
    public function test_delete_data_for_user(): void {
        global $DB;

        provider::delete_data_for_user(new approved_contextlist($this->alice, 'mod_newsletter', [$this->context->id]));

        $this->assertFalse($DB->record_exists('newsletter_subscriptions', ['userid' => $this->alice->id]));
        $this->assertFalse($DB->record_exists('newsletter_deliveries', ['userid' => $this->alice->id]));
        $this->assertFalse($DB->record_exists('newsletter_bounces', ['userid' => $this->alice->id]));
        $bob = $DB->get_record('newsletter_subscriptions', ['userid' => $this->bob->id], '*', MUST_EXIST);
        $this->assertEquals(0, $bob->subscriberid);
        $this->assertTrue($DB->record_exists('newsletter_bounces', ['userid' => $this->carol->id]));
    }

    /**
     * Deleting a list of users and a whole context.
     *
     * @return void
     */
    public function test_delete_users_and_context(): void {
        global $DB;

        provider::delete_data_for_users(new approved_userlist($this->context, 'mod_newsletter', [$this->carol->id]));
        $this->assertFalse($DB->record_exists('newsletter_bounces', ['userid' => $this->carol->id]));
        $this->assertTrue($DB->record_exists('newsletter_bounces', ['userid' => $this->alice->id]));

        provider::delete_data_for_all_users_in_context($this->context);
        $this->assertSame(0, $DB->count_records('newsletter_subscriptions'));
        $this->assertSame(0, $DB->count_records('newsletter_deliveries'));
        $this->assertSame(0, $DB->count_records('newsletter_bounces'));
    }
}
