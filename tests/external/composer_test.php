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

namespace mod_newsletter\external;

use core_external\external_api;
use mod_newsletter\local\section\section;
use mod_newsletter\tests\section_testcase;

#[\PHPUnit\Framework\Attributes\CoversClass(get_issue_structure::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(add_section::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(update_section_layout::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(reorder_sections::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(duplicate_section::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(delete_section::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(insert_library_section::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(set_issue_style::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(render_preview::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(send_test_mail::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(get_library_sections::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(set_library_section_status::class)]
/**
 * Tests for the web services of the issue composer and the section library.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \mod_newsletter\external\get_issue_structure
 * @covers    \mod_newsletter\external\add_section
 * @covers    \mod_newsletter\external\update_section_layout
 * @covers    \mod_newsletter\external\reorder_sections
 * @covers    \mod_newsletter\external\duplicate_section
 * @covers    \mod_newsletter\external\delete_section
 * @covers    \mod_newsletter\external\insert_library_section
 * @covers    \mod_newsletter\external\set_issue_style
 * @covers    \mod_newsletter\external\render_preview
 * @covers    \mod_newsletter\external\send_test_mail
 * @covers    \mod_newsletter\external\get_library_sections
 * @covers    \mod_newsletter\external\set_library_section_status
 */
final class composer_test extends section_testcase {
    /** @var \stdClass the issue the teacher composes. */
    private $issue;

    /**
     * A section issue with a header and a footer, composed by the teacher.
     *
     * @return void
     */
    protected function setUp(): void {
        parent::setUp();
        $this->issue = $this->create_section_issue(['publishon' => time() + DAYSECS, 'title' => 'December issue']);
        $this->create_section($this->issue->id, 'header', ['title' => 'December news']);
        $this->create_section($this->issue->id, 'footer');
        $this->setUser($this->teacher);
    }

    /**
     * Call an external function the way the AJAX layer does and clean its result.
     *
     * @param string $class the external function class, without namespace
     * @param array $args the arguments
     * @return mixed
     */
    private function call(string $class, array $args) {
        $class = __NAMESPACE__ . '\\' . $class;
        $result = call_user_func_array([$class, 'execute'], $args);
        return external_api::clean_returnvalue($class::execute_returns(), $result);
    }

    /**
     * The structure lists the sections in order with their variants, the types and the styles.
     *
     * @return void
     */
    public function test_get_issue_structure(): void {
        $structure = $this->call('get_issue_structure', [$this->issue->id]);

        $this->assertSame((int) $this->issue->id, $structure['issueid']);
        $this->assertSame('December issue', $structure['title']);
        $this->assertSame('', $structure['theme']);
        $this->assertSame(['classic', 'fresh', 'minimal'], array_column($structure['themes'], 'name'));
        $this->assertSame(
            ['header', 'intro', 'article', 'events', 'cta', 'footer', 'html'],
            array_column($structure['types'], 'name')
        );
        $this->assertSame(['header', 'footer'], array_column($structure['sections'], 'type'));
        $this->assertSame(['banner', 'plain'], array_column($structure['sections'][0]['variants'], 'id'));
        $this->assertFalse($structure['sections'][0]['hasaudience']);
        $this->assertTrue($structure['canedit']);
    }

    /**
     * Sections are added at a position and returned like in the structure.
     *
     * @return void
     */
    public function test_add_section(): void {
        $section = $this->call('add_section', [$this->issue->id, 'article', 1, 'card']);

        $this->assertSame('article', $section['type']);
        $this->assertSame('card', $section['variant']);
        $this->assertSame('article', $this->call('get_issue_structure', [$this->issue->id])['sections'][1]['type']);

        $this->expectException(\invalid_parameter_exception::class);
        $this->call('add_section', [$this->issue->id, 'local_uninstalled_type', -1, '']);
    }

    /**
     * Variant and audience are changed together; the audience filter is cleaned.
     *
     * @return void
     */
    public function test_update_section_layout(): void {
        $article = $this->call('add_section', [$this->issue->id, 'article', -1, '']);
        $filter = self::filter([
            ['pf' => 'city', 'operator' => '=', 'value' => 'Graz'],
            ['pf' => 'password', 'operator' => '=', 'value' => 'x', 'addcondition' => 'AND'],
        ]);

        $updated = $this->call('update_section_layout', [$article['id'], 'imagetop', $filter]);

        $this->assertSame('imagetop', $updated['variant']);
        $this->assertTrue($updated['hasaudience']);
        $stored = (new section($article['id']))->get('userfilter');
        $this->assertStringContainsString('Graz', $stored);
        $this->assertStringNotContainsString('password', $stored);

        $cleared = $this->call('update_section_layout', [$article['id'], 'imagetop', '']);
        $this->assertFalse($cleared['hasaudience']);

        $this->expectException(\invalid_parameter_exception::class);
        $this->call('update_section_layout', [$article['id'], 'nosuchvariant', '']);
    }

    /**
     * Reorder, duplicate and delete.
     *
     * @return void
     */
    public function test_reorder_duplicate_delete(): void {
        $ids = array_column($this->call('get_issue_structure', [$this->issue->id])['sections'], 'id');
        $intro = $this->call('add_section', [$this->issue->id, 'intro', -1, ''])['id'];

        $result = $this->call('reorder_sections', [$this->issue->id, [$ids[0], $intro, $ids[1]]]);
        $this->assertSame([$ids[0], $intro, $ids[1]], $result['sectionids']);

        $copy = $this->call('duplicate_section', [$intro]);
        $this->assertSame([$ids[0], $intro, $copy['id'], $ids[1]], $this->section_ids($this->issue->id));

        $this->assertTrue($this->call('delete_section', [$intro])['success']);
        $this->assertSame([$ids[0], $copy['id'], $ids[1]], $this->section_ids($this->issue->id));
    }

    /**
     * Section ids of another issue cannot be mixed into a reorder.
     *
     * @return void
     */
    public function test_reorder_with_foreign_ids(): void {
        $ids = $this->section_ids($this->issue->id);
        $other = $this->create_section_issue();
        $foreign = (int) $this->create_section($other->id, 'intro')->get('id');

        $this->expectException(\invalid_parameter_exception::class);
        $this->call('reorder_sections', [$this->issue->id, [$ids[0], $foreign]]);
    }

    /**
     * A library section is copied into the issue.
     *
     * @return void
     */
    public function test_insert_library_section(): void {
        $source = $this->create_section(0, 'cta', ['buttonlabel' => 'Join', 'buttonurl' => 'https://example.org']);

        $section = $this->call('insert_library_section', [$this->issue->id, $source->get('id'), 1]);

        $this->assertSame('cta', $section['type']);
        $this->assertSame((int) $source->get('id'), $section['sourceid']);
        $this->assertSame($section['id'], $this->section_ids($this->issue->id)[1]);
    }

    /**
     * The issue style can be chosen from the shipped styles.
     *
     * @return void
     */
    public function test_set_issue_style(): void {
        $this->assertSame('classic', $this->call('set_issue_style', [$this->issue->id, 'classic'])['theme']);
        $this->assertSame('classic', $this->call('get_issue_structure', [$this->issue->id])['theme']);

        $this->expectException(\invalid_parameter_exception::class);
        $this->call('set_issue_style', [$this->issue->id, 'neon']);
    }

    /**
     * The preview renders a section or the whole issue; "preview as" applies audience and placeholders.
     *
     * @return void
     */
    public function test_render_preview(): void {
        $this->create_section($this->issue->id, 'intro', ['text' => '<p>Hello {firstname}</p>']);
        $this->create_section($this->issue->id, 'article', ['title' => 'Graz only'], [
            'userfilter' => self::filter([['pf' => 'city', 'operator' => '=', 'value' => 'Graz']]),
        ]);
        $header = $this->section_ids($this->issue->id)[0];

        $section = $this->call('render_preview', [$this->issue->id, $header, 0]);
        $this->assertStringContainsString('December news', $section['html']);
        $this->assertStringNotContainsString('Graz only', $section['html']);

        $all = $this->call('render_preview', [$this->issue->id, 0, 0]);
        $this->assertStringContainsString('Hello {firstname}', $all['html']);
        $this->assertStringContainsString('Graz only', $all['html']);
        $this->assertStringContainsString('Graz only', $all['text']);

        $asstudent = $this->call('render_preview', [$this->issue->id, 0, $this->student->id]);
        $this->assertStringContainsString('Hello Anna', $asstudent['html']);
        $this->assertStringNotContainsString('Graz only', $asstudent['html']);
    }

    /**
     * Previewing as somebody else needs mod/newsletter:managesubscriptions.
     *
     * @return void
     */
    public function test_preview_as_needs_capability(): void {
        $roleid = $this->getDataGenerator()->create_role(['shortname' => 'composer']);
        assign_capability('mod/newsletter:editissue', CAP_ALLOW, $roleid, \context_system::instance());
        $composer = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->getDataGenerator()->role_assign($roleid, $composer->id, \context_module::instance($this->module->cmid));
        $this->setUser($composer);

        $own = $this->call('render_preview', [$this->issue->id, 0, $composer->id]);
        $this->assertStringContainsString('December news', $own['html']);

        $this->expectException(\required_capability_exception::class);
        $this->call('render_preview', [$this->issue->id, 0, $this->student->id]);
    }

    /**
     * A test mail of the issue goes to the current user only, personalised for them.
     *
     * @return void
     */
    public function test_send_test_mail(): void {
        $this->create_section($this->issue->id, 'intro', ['text' => '<p>Hello {firstname}</p>']);
        $sink = $this->redirectEmails();

        $this->assertTrue($this->call('send_test_mail', [$this->issue->id])['success']);

        $messages = $sink->get_messages();
        $this->assertCount(1, $messages);
        $this->assertSame($this->teacher->email, $messages[0]->to);
        $this->assertStringContainsString('December issue', $messages[0]->subject);
        $this->assertStringContainsString('Hello ' . $this->teacher->firstname, quoted_printable_decode($messages[0]->body));
    }

    /**
     * The library lists its sections with their status; authors set the status of their sections.
     *
     * @return void
     */
    public function test_library_functions(): void {
        $draft = $this->create_section(0, 'intro', [], ['authorid' => $this->teacher->id]);
        $ready = $this->create_section(0, 'article', ['title' => 'Ready one'], ['status' => section::STATUS_READY]);

        $all = $this->call('get_library_sections', [$this->module->cmid, '']);
        $this->assertEqualsCanonicalizing([(int) $draft->get('id'), (int) $ready->get('id')], array_column($all['sections'], 'id'));
        $readyonly = $this->call('get_library_sections', [$this->module->cmid, section::STATUS_READY]);
        $this->assertSame([(int) $ready->get('id')], array_column($readyonly['sections'], 'id'));
        $this->assertSame('Ready one', $readyonly['sections'][0]['title']);

        $result = $this->call('set_library_section_status', [$draft->get('id'), section::STATUS_REVIEW]);
        $this->assertSame(section::STATUS_REVIEW, $result['status']);

        $this->expectException(\invalid_parameter_exception::class);
        $this->call('set_library_section_status', [$draft->get('id'), 'published']);
    }

    /**
     * Students cannot change issues.
     *
     * @return void
     */
    public function test_student_is_refused(): void {
        $this->setUser($this->student);

        $this->expectException(\required_capability_exception::class);
        $this->call('add_section', [$this->issue->id, 'intro', -1, '']);
    }

    /**
     * Teachers of one course cannot change issues of another course.
     *
     * @return void
     */
    public function test_other_course_is_refused(): void {
        $othercourse = $this->getDataGenerator()->create_course();
        $othermodule = $this->getDataGenerator()->create_module('newsletter', ['course' => $othercourse->id]);
        $otherissue = $this->generator()->create_section_issue(['newsletterid' => $othermodule->id]);
        $othersection = $this->generator()->create_section([
            'newsletterid' => $othermodule->id, 'issueid' => $otherissue->id, 'type' => 'intro',
        ]);

        $this->expectException(\require_login_exception::class);
        $this->call('delete_section', [$othersection->get('id')]);
    }

    /**
     * Issues being sent or sent cannot be changed.
     *
     * @return void
     */
    public function test_sent_issue_is_refused(): void {
        global $DB;

        $DB->set_field('newsletter_issues', 'delivered', NEWSLETTER_DELIVERY_STATUS_DELIVERED, ['id' => $this->issue->id]);

        $this->assertFalse($this->call('get_issue_structure', [$this->issue->id])['canedit']);
        $this->expectException(\moodle_exception::class);
        $this->call('add_section', [$this->issue->id, 'intro', -1, '']);
    }
}
