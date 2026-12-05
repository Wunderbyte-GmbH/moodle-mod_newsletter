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
 * Tests that page actions only touch data of their own newsletter and need a sesskey.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_newsletter;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_newsletter\newsletter::class)]
/**
 * Tests for the issue and subscription actions of newsletter::view().
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \mod_newsletter\newsletter::view
 * @covers    \mod_newsletter\newsletter::unsubscribe
 * @covers    \mod_newsletter\newsletter::delete_subscription
 */
final class access_scope_test extends \advanced_testcase {
    /** @var newsletter the newsletter the teacher works in. */
    private $own;

    /** @var newsletter a newsletter in another course. */
    private $foreign;

    /** @var \stdClass teacher of the own newsletter's course. */
    private $teacher;

    /**
     * Two newsletters in two courses, the user is teacher in the first only.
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

        $courseone = $this->getDataGenerator()->create_course();
        $coursetwo = $this->getDataGenerator()->create_course();
        $one = $this->getDataGenerator()->create_module('newsletter', ['course' => $courseone->id]);
        $two = $this->getDataGenerator()->create_module('newsletter', ['course' => $coursetwo->id]);
        $this->own = newsletter::get_newsletter_by_instance($one->id);
        $this->foreign = newsletter::get_newsletter_by_instance($two->id);

        $this->teacher = $this->getDataGenerator()->create_and_enrol($courseone, 'editingteacher');
        $this->setUser($this->teacher);
        $PAGE->set_url('/mod/newsletter/view.php', ['id' => $one->cmid]);
        $PAGE->set_context(\context_module::instance($one->cmid));
    }

    /**
     * Page parameters for an action.
     *
     * @param string $action the action
     * @param array $extra further parameters
     * @return array
     */
    private function params(string $action, array $extra = []): array {
        return $extra + [
            NEWSLETTER_PARAM_ACTION => $action,
            NEWSLETTER_PARAM_ISSUE => NEWSLETTER_NO_ISSUE,
            NEWSLETTER_PARAM_SUBSCRIPTION => NEWSLETTER_SUBSCRIPTION_DEFAULT,
            NEWSLETTER_PARAM_CONFIRM => NEWSLETTER_CONFIRM_UNKNOWN,
            NEWSLETTER_PARAM_GROUP_BY => NEWSLETTER_GROUP_BY_DEFAULT,
            NEWSLETTER_PARAM_FROM => NEWSLETTER_FROM_DEFAULT,
            NEWSLETTER_PARAM_COUNT => NEWSLETTER_COUNT_DEFAULT,
            NEWSLETTER_PARAM_TO => NEWSLETTER_TO_DEFAULT,
            NEWSLETTER_PARAM_USER => NEWSLETTER_NO_USER,
            NEWSLETTER_PARAM_SEARCH => '',
            NEWSLETTER_PARAM_STATUS => 10,
            NEWSLETTER_PARAM_RESETBUTTON => '',
            NEWSLETTER_PARAM_ORDERBY => '',
            NEWSLETTER_PARAM_EMBED => false,
        ];
    }

    /**
     * Run an action that ends in a redirect.
     *
     * @param newsletter $newsletter the newsletter
     * @param array $params page parameters
     * @return void
     */
    private function view_expect_redirect(newsletter $newsletter, array $params): void {
        try {
            $newsletter->view($params);
            $this->fail('A redirect was expected.');
        } catch (\moodle_exception $e) {
            $this->assertStringContainsString('Unsupported redirect', $e->getMessage());
        }
    }

    /**
     * Create an issue in a newsletter.
     *
     * @param newsletter $newsletter the newsletter
     * @return \stdClass
     */
    private function create_issue(newsletter $newsletter): \stdClass {
        return $this->getDataGenerator()->get_plugin_generator('mod_newsletter')
            ->create_issue(['newsletterid' => $newsletter->get_instance()->id]);
    }

    /**
     * Subscribe a new user to a newsletter.
     *
     * @param newsletter $newsletter the newsletter
     * @return int subscription id
     */
    private function create_subscription(newsletter $newsletter): int {
        $user = $this->getDataGenerator()->create_user();
        return $newsletter->subscribe($user->id, true);
    }

    /**
     * Issues of another newsletter cannot be duplicated, own ones only with sesskey.
     *
     * @return void
     */
    public function test_duplicate_issue(): void {
        global $DB;

        $own = $this->create_issue($this->own);
        $foreign = $this->create_issue($this->foreign);

        // Without sesskey.
        try {
            $this->own->view($this->params(NEWSLETTER_ACTION_DUPLICATE_ISSUE, [NEWSLETTER_PARAM_ISSUE => $own->id]));
            $this->fail('A sesskey is required.');
        } catch (\moodle_exception $e) {
            $this->assertContains($e->errorcode, ['invalidsesskey', 'missingparam']);
        }

        $_POST['sesskey'] = sesskey();
        try {
            $this->own->view($this->params(NEWSLETTER_ACTION_DUPLICATE_ISSUE, [NEWSLETTER_PARAM_ISSUE => $foreign->id]));
            $this->fail('Issues of other newsletters must not be found.');
        } catch (\dml_missing_record_exception $e) {
            $this->assertSame(1, $DB->count_records('newsletter_issues', ['newsletterid' => $this->foreign->get_instance()->id]));
        }

        $this->own->view($this->params(NEWSLETTER_ACTION_DUPLICATE_ISSUE, [NEWSLETTER_PARAM_ISSUE => $own->id]));
        $this->assertSame(2, $DB->count_records('newsletter_issues', ['newsletterid' => $this->own->get_instance()->id]));
    }

    /**
     * Deleting an issue needs a sesskey on confirmation.
     *
     * @return void
     */
    public function test_delete_issue_needs_sesskey(): void {
        global $DB;

        $issue = $this->create_issue($this->own);
        $params = $this->params(NEWSLETTER_ACTION_DELETE_ISSUE, [
            NEWSLETTER_PARAM_ISSUE => $issue->id,
            NEWSLETTER_PARAM_CONFIRM => NEWSLETTER_CONFIRM_YES,
        ]);
        try {
            $this->own->view($params);
            $this->fail('A sesskey is required.');
        } catch (\moodle_exception $e) {
            $this->assertContains($e->errorcode, ['invalidsesskey', 'missingparam']);
        }
        $this->assertTrue($DB->record_exists('newsletter_issues', ['id' => $issue->id]));

        $_POST['sesskey'] = sesskey();
        $this->view_expect_redirect($this->own, $params);
        $this->assertFalse($DB->record_exists('newsletter_issues', ['id' => $issue->id]));
    }

    /**
     * Subscriptions of another newsletter cannot be deleted, own ones only with sesskey.
     *
     * @return void
     */
    public function test_delete_subscription(): void {
        global $DB;

        $own = $this->create_subscription($this->own);
        $foreign = $this->create_subscription($this->foreign);
        $confirm = [NEWSLETTER_PARAM_CONFIRM => NEWSLETTER_CONFIRM_YES];

        $_POST['sesskey'] = sesskey();
        try {
            $this->own->view($this->params(NEWSLETTER_ACTION_DELETE_SUBSCRIPTION, $confirm + [
                NEWSLETTER_PARAM_SUBSCRIPTION => $foreign,
            ]));
            $this->fail('Subscriptions of other newsletters must not be found.');
        } catch (\dml_missing_record_exception $e) {
            $this->assertTrue($DB->record_exists('newsletter_subscriptions', ['id' => $foreign]));
        }
        // The data layer refuses as well.
        $this->own->delete_subscription($foreign);
        $this->assertTrue($DB->record_exists('newsletter_subscriptions', ['id' => $foreign]));

        unset($_POST['sesskey']);
        try {
            $this->own->view($this->params(NEWSLETTER_ACTION_DELETE_SUBSCRIPTION, $confirm + [
                NEWSLETTER_PARAM_SUBSCRIPTION => $own,
            ]));
            $this->fail('A sesskey is required.');
        } catch (\moodle_exception $e) {
            $this->assertContains($e->errorcode, ['invalidsesskey', 'missingparam']);
        }

        $_POST['sesskey'] = sesskey();
        $this->view_expect_redirect($this->own, $this->params(NEWSLETTER_ACTION_DELETE_SUBSCRIPTION, $confirm + [
            NEWSLETTER_PARAM_SUBSCRIPTION => $own,
        ]));
        $this->assertFalse($DB->record_exists('newsletter_subscriptions', ['id' => $own]));
    }

    /**
     * Subscriptions of another newsletter cannot be opened for editing or unsubscribed.
     *
     * @return void
     */
    public function test_foreign_subscription_edit_and_unsubscribe(): void {
        global $DB;

        $foreign = $this->create_subscription($this->foreign);

        try {
            $this->own->view($this->params(NEWSLETTER_ACTION_EDIT_SUBSCRIPTION, [
                NEWSLETTER_PARAM_SUBSCRIPTION => $foreign,
            ]));
            $this->fail('Subscriptions of other newsletters must not be found.');
        } catch (\dml_missing_record_exception $e) {
            $this->assertInstanceOf(\dml_missing_record_exception::class, $e);
        }

        $this->assertFalse($this->own->unsubscribe($foreign));
        $this->assertFalse($this->own->get_subscription_status($foreign));
        $this->assertEquals(
            NEWSLETTER_SUBSCRIBER_STATUS_OK,
            $DB->get_field('newsletter_subscriptions', 'health', ['id' => $foreign])
        );
    }

    /**
     * Subscribing and unsubscribing oneself without sesskey asks first.
     *
     * @return void
     */
    public function test_own_subscription_without_sesskey_asks(): void {
        $html = $this->own->view($this->params(NEWSLETTER_ACTION_SUBSCRIBE));
        $this->assertStringContainsString('name="sesskey" value="' . sesskey() . '"', $html);
        $this->assertFalse($this->own->is_subscribed($this->teacher->id));

        $_POST['sesskey'] = sesskey();
        $this->view_expect_redirect($this->own, $this->params(NEWSLETTER_ACTION_SUBSCRIBE));
        $this->assertTrue($this->own->is_subscribed($this->teacher->id));

        unset($_POST['sesskey']);
        $this->own->view($this->params(NEWSLETTER_ACTION_UNSUBSCRIBE));
        $this->assertEquals(
            NEWSLETTER_SUBSCRIBER_STATUS_OK,
            $this->own->get_subscription_status($this->own->get_subid($this->teacher->id))
        );
    }
}
