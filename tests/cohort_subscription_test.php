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
 * Tests for the cohort form on the manage subscriptions page.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_newsletter;

use mod_newsletter\subscription\mod_newsletter_subscriptions_admin_form;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_newsletter\newsletter::class)]
/**
 * Tests for the cohort (un)subscription submitted on the manage subscriptions page (issue #62).
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \mod_newsletter\newsletter::view
 */
final class cohort_subscription_test extends \advanced_testcase {
    /** @var newsletter the newsletter under test. */
    private $newsletter;

    /** @var \stdClass the course of the newsletter. */
    private $course;

    /**
     * Common fixture setup.
     *
     * @return void
     */
    protected function setUp(): void {
        global $CFG, $PAGE;

        parent::setUp();
        require_once($CFG->dirroot . '/mod/newsletter/lib.php');
        require_once($CFG->dirroot . '/cohort/lib.php');
        require_once($CFG->dirroot . '/mod/newsletter/classes/subscription/subscriptions_admin_form.php');
        $this->resetAfterTest();
        // Newsletter objects are cached per context id, which the test database reuses.
        \mod_newsletter_instance_store::unregister();
        $this->setAdminUser();

        $this->course = $this->getDataGenerator()->create_course();
        $module = $this->getDataGenerator()->create_module('newsletter', ['course' => $this->course->id]);
        $this->newsletter = newsletter::get_newsletter_by_instance($module->id);

        $PAGE->set_url('/mod/newsletter/view.php', ['id' => $module->cmid]);
        $PAGE->set_context(\context_module::instance($module->cmid));
    }

    /**
     * Parameters of the manage subscriptions page, as view.php builds them.
     *
     * @return array
     */
    private function page_params(): array {
        return [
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
            NEWSLETTER_PARAM_ORDERBY => '',
            NEWSLETTER_PARAM_EMBED => false,
        ];
    }

    /**
     * Submit the cohort form with the given cohorts and the "Subscribe" button.
     *
     * @param int[]|null $cohortids the selected cohorts, null to send none
     * @return void
     */
    private function submit_subscribe(?array $cohortids): void {
        $data = [
            'id' => $this->newsletter->get_course_module()->id,
            'action' => NEWSLETTER_ACTION_MANAGE_SUBSCRIPTIONS,
            'subscribe' => 'Subscribe',
        ];
        if ($cohortids !== null) {
            $data['cohorts'] = $cohortids;
        }
        mod_newsletter_subscriptions_admin_form::mock_submit($data);
    }

    /**
     * Create a cohort whose single member is enrolled in the course, or not.
     *
     * @param bool $enrolled whether the member is enrolled in the newsletter's course
     * @return array [cohort id, member user id]
     */
    private function create_cohort(bool $enrolled): array {
        $cohort = $this->getDataGenerator()->create_cohort();
        $user = $this->getDataGenerator()->create_user();
        cohort_add_member($cohort->id, $user->id);
        if ($enrolled) {
            $this->getDataGenerator()->enrol_user($user->id, $this->course->id, 'student');
        }
        return [$cohort->id, $user->id];
    }

    /**
     * Subscribing a selected cohort subscribes its enrolled members.
     *
     * @return void
     */
    public function test_subscribe_selected_cohort(): void {
        global $DB;

        [$cohortid, $userid] = $this->create_cohort(true);
        $this->submit_subscribe([$cohortid]);

        try {
            $this->newsletter->view($this->page_params());
            $this->fail('The page should redirect after processing the cohort form.');
        } catch (\moodle_exception $e) {
            $this->assertStringContainsString('Unsupported redirect', $e->getMessage());
        }
        $this->assertTrue($DB->record_exists(
            'newsletter_subscriptions',
            ['newsletterid' => $this->newsletter->get_instance()->id, 'userid' => $userid]
        ));
    }

    /**
     * Pressing "Subscribe" without selecting a cohort does nothing, without warnings.
     *
     * @return void
     */
    public function test_subscribe_without_selected_cohort(): void {
        global $DB;

        $this->create_cohort(true);
        $this->submit_subscribe(null);

        try {
            $this->newsletter->view($this->page_params());
            $this->fail('The page should redirect after processing the cohort form.');
        } catch (\moodle_exception $e) {
            $this->assertStringContainsString('Unsupported redirect', $e->getMessage());
        }
        $this->assertFalse($DB->record_exists(
            'newsletter_subscriptions',
            ['newsletterid' => $this->newsletter->get_instance()->id]
        ));
    }

    /**
     * Cohorts without enrolled members offer nothing to choose: the cohort form is neither shown nor processed.
     *
     * @return void
     */
    public function test_cohorts_without_enrolled_members(): void {
        global $DB;

        $this->create_cohort(false);
        $this->submit_subscribe(null);

        $html = $this->newsletter->view($this->page_params());

        $this->assertStringNotContainsString('cohort_management', $html);
        $this->assertFalse($DB->record_exists(
            'newsletter_subscriptions',
            ['newsletterid' => $this->newsletter->get_instance()->id]
        ));
    }
}
