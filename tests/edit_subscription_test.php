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
 * Tests for saving the edit subscription form.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_newsletter;

use mod_newsletter\subscription\mod_newsletter_subscription_form;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_newsletter\newsletter::class)]
/**
 * Saving the edit subscription form changes the subscription (issue #78).
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \mod_newsletter\newsletter::view
 */
final class edit_subscription_test extends \advanced_testcase {
    /** @var newsletter the newsletter under test. */
    private $newsletter;

    /** @var \stdClass a subscribed student. */
    private $student;

    /** @var int the student's subscription id. */
    private $subid;

    /**
     * Common fixture setup.
     *
     * @return void
     */
    protected function setUp(): void {
        global $CFG, $DB, $PAGE;

        parent::setUp();
        require_once($CFG->dirroot . '/mod/newsletter/lib.php');
        require_once($CFG->dirroot . '/mod/newsletter/classes/subscription/subscription_form.php');
        $this->resetAfterTest();
        // Newsletter objects are cached per context id, which the test database reuses.
        \mod_newsletter_instance_store::unregister();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $module = $this->getDataGenerator()->create_module('newsletter', ['course' => $course->id]);
        $this->newsletter = newsletter::get_newsletter_by_instance($module->id);
        $this->student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->newsletter->subscribe($this->student->id, true);
        $this->subid = (int) $DB->get_field(
            'newsletter_subscriptions',
            'id',
            ['newsletterid' => $this->newsletter->get_instance()->id, 'userid' => $this->student->id]
        );

        $PAGE->set_url('/mod/newsletter/view.php', ['id' => $module->cmid]);
        $PAGE->set_context(\context_module::instance($module->cmid));
    }

    /**
     * Parameters of the edit subscription page, read from the request as view.php does.
     *
     * @return array
     */
    private function page_params(): array {
        return [
            NEWSLETTER_PARAM_ACTION => NEWSLETTER_ACTION_EDIT_SUBSCRIPTION,
            NEWSLETTER_PARAM_SUBSCRIPTION => optional_param(
                NEWSLETTER_PARAM_SUBSCRIPTION,
                NEWSLETTER_SUBSCRIPTION_DEFAULT,
                PARAM_INT
            ),
        ];
    }

    /**
     * The form posts to view.php without query string: the subscription id comes from the form.
     *
     * @return void
     */
    public function test_saving_changes_the_subscription(): void {
        global $DB;

        // The form as the browser sends it back: every field it renders, nothing from the URL.
        $html = $this->newsletter->view([
            NEWSLETTER_PARAM_ACTION => NEWSLETTER_ACTION_EDIT_SUBSCRIPTION,
            NEWSLETTER_PARAM_SUBSCRIPTION => $this->subid,
        ]);
        $this->assertStringContainsString(
            'name="' . NEWSLETTER_PARAM_SUBSCRIPTION . '" type="hidden" value="' . $this->subid . '"',
            $html
        );
        mod_newsletter_subscription_form::mock_submit([
            'id' => $this->newsletter->get_course_module()->id,
            NEWSLETTER_PARAM_SUBSCRIPTION => $this->subid,
            'userid' => $this->student->id,
            'action' => NEWSLETTER_ACTION_EDIT_SUBSCRIPTION,
            'health' => NEWSLETTER_SUBSCRIBER_STATUS_PROBLEMATIC,
            'nounsublink' => 1,
        ]);

        try {
            $this->newsletter->view($this->page_params());
            $this->fail('The page should redirect after saving.');
        } catch (\moodle_exception $e) {
            $this->assertStringContainsString('Unsupported redirect', $e->getMessage());
        }

        $record = $DB->get_record('newsletter_subscriptions', ['id' => $this->subid]);
        $this->assertEquals(NEWSLETTER_SUBSCRIBER_STATUS_PROBLEMATIC, $record->health);
        $this->assertEquals(1, $record->nounsublink);
    }
}
