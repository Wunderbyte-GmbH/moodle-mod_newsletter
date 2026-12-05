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
 * Tests for the output of issue bodies.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_newsletter;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_newsletter\newsletter::class)]
/**
 * Tests that teacher-authored issue html is cleaned before it is shown.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \mod_newsletter\newsletter::clean_issue_html
 * @covers    \mod_newsletter\newsletter::view
 */
final class issue_output_test extends \advanced_testcase {
    /** @var string an issue body with script, event handler and legitimate content. */
    private const BODY = '<h2 id="intro">Hello news://firstname/</h2>'
        . '<script>alert("s")</script>'
        . '<img src="@@PLUGINFILE@@/pic.png" alt="pic" onerror="alert(1)">'
        . '<p style="color: red;">Text</p>';

    /**
     * Cleaning removes active content and keeps what the plugin and the editor rely on.
     *
     * @return void
     */
    public function test_clean_issue_html(): void {
        $this->resetAfterTest();

        $html = newsletter::clean_issue_html(self::BODY);

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('onerror', $html);
        $this->assertStringContainsString('id="intro"', $html);
        $this->assertStringContainsString('news://firstname/', $html);
        $this->assertStringContainsString('src="@@PLUGINFILE@@/pic.png"', $html);
        $this->assertStringContainsString('color:', $html);
    }

    /**
     * The read page shows the cleaned body.
     *
     * @return void
     */
    public function test_read_issue_page_is_cleaned(): void {
        global $CFG, $PAGE;

        require_once($CFG->dirroot . '/mod/newsletter/lib.php');
        $this->resetAfterTest();
        // Newsletter objects are cached per context id, which the test database reuses.
        \mod_newsletter_instance_store::unregister();

        $course = $this->getDataGenerator()->create_course();
        $module = $this->getDataGenerator()->create_module('newsletter', ['course' => $course->id]);
        /** @var \mod_newsletter_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_newsletter');
        $issue = $generator->create_issue(['newsletterid' => $module->id, 'htmlcontent' => self::BODY,
            'title' => 'Issue <b>one</b>']);
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($student);

        $PAGE->set_url('/mod/newsletter/view.php', ['id' => $module->cmid]);
        $PAGE->set_context(\context_module::instance($module->cmid));
        $newsletter = newsletter::get_newsletter_by_instance($module->id);
        $html = $newsletter->view([
            NEWSLETTER_PARAM_ACTION => NEWSLETTER_ACTION_READ_ISSUE,
            NEWSLETTER_PARAM_ISSUE => $issue->id,
        ]);

        $this->assertStringContainsString('Text', $html);
        $this->assertStringNotContainsString('alert(', $html);
        $this->assertStringNotContainsString('<b>one</b>', $html);
    }
}
