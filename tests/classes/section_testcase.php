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

namespace mod_newsletter\tests;

use mod_newsletter\local\section\registry;
use mod_newsletter\local\section\section;
use mod_newsletter\newsletter;
use stdClass;

/**
 * Base for tests of section issues: a course with a newsletter, a teacher and a student.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class section_testcase extends \advanced_testcase {
    /** @var stdClass the course. */
    protected $course;

    /** @var stdClass the newsletter module record from the generator. */
    protected $module;

    /** @var newsletter the newsletter. */
    protected $newsletter;

    /** @var stdClass an editing teacher of the course. */
    protected $teacher;

    /** @var stdClass a student of the course. */
    protected $student;

    /**
     * A course with a newsletter, a teacher and a student.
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
        registry::reset();

        $this->course = $this->getDataGenerator()->create_course();
        $this->module = $this->getDataGenerator()->create_module('newsletter', [
            'course' => $this->course->id,
            'theme' => 'fresh',
            'accentcolor' => '',
            'footertext' => 'Wunderbyte GmbH, Vienna',
        ]);
        $this->newsletter = newsletter::get_newsletter_by_instance($this->module->id);
        $this->teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->student = $this->getDataGenerator()->create_and_enrol($this->course, 'student', [
            'firstname' => 'Anna', 'lastname' => 'Berger', 'city' => 'Wien',
        ]);
    }

    /**
     * Clean up the type registry so no test sees another test's types.
     *
     * @return void
     */
    protected function tearDown(): void {
        registry::reset();
        parent::tearDown();
    }

    /**
     * The newsletter data generator.
     *
     * @return \mod_newsletter_generator
     */
    protected function generator(): \mod_newsletter_generator {
        return $this->getDataGenerator()->get_plugin_generator('mod_newsletter');
    }

    /**
     * Create a section issue in the test newsletter.
     *
     * @param array $record further issue fields
     * @return stdClass
     */
    protected function create_section_issue(array $record = []): stdClass {
        return $this->generator()->create_section_issue($record + [
            'newsletterid' => $this->newsletter->get_instance()->id,
        ]);
    }

    /**
     * Create a section in an issue of the test newsletter, or in its library when issueid is 0.
     *
     * @param int $issueid the issue, 0 for the library
     * @param string $type the section type
     * @param array $content the section content
     * @param array $record further section fields
     * @return section
     */
    protected function create_section(int $issueid, string $type, array $content = [], array $record = []): section {
        return $this->generator()->create_section($record + [
            'newsletterid' => $this->newsletter->get_instance()->id,
            'issueid' => $issueid,
            'type' => $type,
            'content' => $content,
        ]);
    }

    /**
     * Encode user filter conditions the way the forms store them.
     *
     * @param array $conditions the conditions, e.g. [['pf' => 'city', 'operator' => '=', 'value' => 'Graz']]
     * @return string
     */
    protected static function filter(array $conditions): string {
        return json_encode($conditions);
    }

    /**
     * The ids of the sections of an issue, in their order.
     *
     * @param int $issueid the issue
     * @return int[]
     */
    protected function section_ids(int $issueid): array {
        global $DB;
        return array_map('intval', array_keys($DB->get_records(
            'newsletter_sections',
            ['issueid' => $issueid],
            'sortorder ASC',
            'id'
        )));
    }

    /**
     * Read an issue on the read page as the current user.
     *
     * @param int $issueid the issue
     * @return string html
     */
    protected function read(int $issueid): string {
        global $PAGE;

        $PAGE->set_url('/mod/newsletter/view.php', ['id' => $this->module->cmid]);
        $PAGE->set_context(\context_module::instance($this->module->cmid));
        return $this->newsletter->view($this->page_params(NEWSLETTER_ACTION_READ_ISSUE, [NEWSLETTER_PARAM_ISSUE => $issueid]));
    }

    /**
     * Page parameters for an action of view.php.
     *
     * @param string $action the action
     * @param array $extra further parameters
     * @return array
     */
    protected function page_params(string $action, array $extra = []): array {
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
     * Assert that HTML parses as a document without errors and holds no script or external CSS.
     *
     * @param string $html the html
     * @return void
     */
    protected function assert_email_safe_html(string $html): void {
        $this->assertStringNotContainsStringIgnoringCase('<script', $html);
        $this->assertStringNotContainsStringIgnoringCase('<link', $html);
        $this->assertStringNotContainsStringIgnoringCase('javascript:', $html);

        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();
        $document->loadHTML($html);
        // HTML5 elements are unknown to libxml (error 801); every other error means broken markup.
        $errors = array_filter(libxml_get_errors(), fn($error) => $error->code !== 801);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $this->assertSame([], array_map(fn($error) => trim($error->message), $errors));

        foreach ($document->getElementsByTagName('img') as $image) {
            $this->assertTrue($image->hasAttribute('alt'), 'Every image needs an alt attribute.');
        }
    }
}
