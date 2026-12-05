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

namespace mod_newsletter\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_newsletter\privacy\provider::class)]
/**
 * Tests for the privacy provider and the authors of newsletter sections.
 *
 * Sections are course content: they stay when their author's data is deleted, without the author.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \mod_newsletter\privacy\provider
 */
final class section_author_test extends \core_privacy\tests\provider_testcase {
    /** @var \context_module the newsletter context. */
    private $context;

    /** @var \stdClass author of a library section and an issue section. */
    private $author;

    /** @var \stdClass author of another library section. */
    private $other;

    /**
     * A newsletter with sections by two authors.
     *
     * @return void
     */
    protected function setUp(): void {
        global $CFG;

        parent::setUp();
        require_once($CFG->dirroot . '/mod/newsletter/lib.php');
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $module = $this->getDataGenerator()->create_module('newsletter', ['course' => $course->id]);
        $this->context = \context_module::instance($module->cmid);
        $this->author = $this->getDataGenerator()->create_user();
        $this->other = $this->getDataGenerator()->create_user();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_newsletter');
        $issue = $generator->create_section_issue(['newsletterid' => $module->id]);

        $generator->create_section([
            'newsletterid' => $module->id, 'type' => 'article', 'authorid' => $this->author->id,
            'content' => ['title' => 'Library article'],
        ]);
        $generator->create_section([
            'newsletterid' => $module->id, 'issueid' => $issue->id, 'type' => 'intro', 'authorid' => $this->author->id,
        ]);
        $generator->create_section([
            'newsletterid' => $module->id, 'type' => 'intro', 'authorid' => $this->other->id,
        ]);
    }

    /**
     * Authors are found in the newsletter context.
     *
     * @return void
     */
    public function test_contexts_and_users(): void {
        $contextids = array_map('intval', provider::get_contexts_for_userid($this->author->id)->get_contextids());
        $this->assertContains((int) $this->context->id, $contextids);

        $userlist = new userlist($this->context, 'mod_newsletter');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing([$this->author->id, $this->other->id], $userlist->get_userids());
    }

    /**
     * The export lists the sections the user wrote.
     *
     * @return void
     */
    public function test_export(): void {
        $this->export_context_data_for_user($this->author->id, $this->context, 'mod_newsletter');
        $data = writer::with_context($this->context)->get_data([]);

        $this->assertCount(2, $data->sectionsauthored);
        $this->assertContains('Library article', array_column($data->sectionsauthored, 'title'));
    }

    /**
     * Deleting an author keeps their sections, without the author.
     *
     * @return void
     */
    public function test_delete(): void {
        global $DB;

        provider::delete_data_for_user(new approved_contextlist($this->author, 'mod_newsletter', [$this->context->id]));
        $this->assertSame(0, $DB->count_records('newsletter_sections', ['authorid' => $this->author->id]));
        $this->assertSame(3, $DB->count_records('newsletter_sections'));
        $this->assertSame(1, $DB->count_records('newsletter_sections', ['authorid' => $this->other->id]));

        provider::delete_data_for_users(new approved_userlist($this->context, 'mod_newsletter', [$this->other->id]));
        $this->assertSame(0, $DB->count_records('newsletter_sections', ['authorid' => $this->other->id]));

        $this->assertSame(3, $DB->count_records('newsletter_sections', ['authorid' => 0]));
    }
}
