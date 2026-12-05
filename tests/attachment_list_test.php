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
 * Tests for the attachment list shown below an issue.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_newsletter;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_newsletter_renderer::class)]
/**
 * Tests for \mod_newsletter_renderer::render_newsletter_attachment_list().
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \mod_newsletter_renderer::render_newsletter_attachment_list
 */
final class attachment_list_test extends \advanced_testcase {
    /**
     * The links point at the stored files, including files in subfolders (issue #65).
     *
     * @return void
     */
    public function test_render_attachment_list_links(): void {
        global $CFG, $PAGE;

        require_once($CFG->dirroot . '/mod/newsletter/lib.php');
        require_once($CFG->dirroot . '/mod/newsletter/renderable.php');
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $module = $this->getDataGenerator()->create_module('newsletter', ['course' => $course->id]);
        $context = \context_module::instance($module->cmid);
        $issueid = 42;

        $fs = get_file_storage();
        $record = [
            'contextid' => $context->id,
            'component' => 'mod_newsletter',
            'filearea' => NEWSLETTER_FILE_AREA_ATTACHMENT,
            'itemid' => $issueid,
        ];
        $fs->create_file_from_string($record + ['filepath' => '/', 'filename' => 'agenda.txt'], 'a');
        $fs->create_file_from_string($record + ['filepath' => '/sub/', 'filename' => 'minutes.txt'], 'b');
        $files = $fs->get_area_files($context->id, 'mod_newsletter', NEWSLETTER_FILE_AREA_ATTACHMENT, $issueid, '', false);
        $this->assertCount(2, $files);

        $PAGE->set_url('/mod/newsletter/view.php', ['id' => $module->cmid]);
        $PAGE->set_context($context);
        $renderer = $PAGE->get_renderer('mod_newsletter');
        $html = $renderer->render(new \newsletter_attachment_list($files));

        $base = "/pluginfile.php/{$context->id}/mod_newsletter/attachments/{$issueid}";
        $this->assertStringContainsString($base . '/agenda.txt', $html);
        $this->assertStringContainsString($base . '/sub/minutes.txt', $html);
    }
}
