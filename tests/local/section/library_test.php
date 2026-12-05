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

namespace mod_newsletter\local\section;

use mod_newsletter\tests\section_testcase;

#[\PHPUnit\Framework\Attributes\CoversClass(library::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(issue_sections::class)]
/**
 * Tests for the section library: who may write, statuses and copying sections into issues.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \mod_newsletter\local\section\library
 * @covers    \mod_newsletter\local\section\issue_sections
 */
final class library_test extends section_testcase {
    /** @var \stdClass a student who may write sections, but not edit issues. */
    private $author;

    /** @var library the library of the test newsletter. */
    private $library;

    /**
     * A student with mod/newsletter:writesection in the newsletter.
     *
     * @return void
     */
    protected function setUp(): void {
        parent::setUp();
        $this->author = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $roleid = $this->getDataGenerator()->create_role(['shortname' => 'sectionauthor']);
        assign_capability('mod/newsletter:writesection', CAP_ALLOW, $roleid, \context_system::instance());
        $this->getDataGenerator()->role_assign($roleid, $this->author->id, \context_module::instance($this->module->cmid));
        $this->library = new library($this->newsletter);
    }

    /**
     * Teachers can write sections by default; new sections are drafts of their author.
     *
     * @return void
     */
    public function test_teacher_creates_section(): void {
        $this->setUser($this->teacher);

        $section = $this->library->create('article', ['title' => 'Spring workshop']);

        $this->assertTrue($section->is_library());
        $this->assertSame(section::STATUS_DRAFT, $section->get('status'));
        $this->assertSame((int) $this->teacher->id, (int) $section->get('authorid'));
        $this->assertSame('Spring workshop', $section->get_content()['title']);
    }

    /**
     * Unknown types cannot be created.
     *
     * @return void
     */
    public function test_unknown_type_is_refused(): void {
        $this->setUser($this->teacher);

        $this->expectException(\invalid_parameter_exception::class);
        $this->library->create('local_uninstalled_type');
    }

    /**
     * Authors edit their own sections; editing others' sections needs editissue.
     *
     * @return void
     */
    public function test_who_may_edit(): void {
        $this->setUser($this->author);
        $own = $this->library->create('intro', ['text' => '<p>Mine</p>']);
        $this->setUser($this->teacher);
        $teachers = $this->library->create('intro', ['text' => '<p>Teacher</p>']);

        $this->setUser($this->author);
        $this->assertTrue($this->library->can_write());
        $this->assertTrue($this->library->can_edit($own));
        $this->assertFalse($this->library->can_edit($teachers));
        $this->library->set_status($own->get('id'), section::STATUS_REVIEW);
        $this->assertSame(section::STATUS_REVIEW, (new section($own->get('id')))->get('status'));

        $this->setUser($this->teacher);
        $this->assertTrue($this->library->can_edit($own));

        $this->setUser($this->author);
        $this->expectException(\required_capability_exception::class);
        $this->library->set_status($teachers->get('id'), section::STATUS_READY);
    }

    /**
     * Students without the capability cannot write sections.
     *
     * @return void
     */
    public function test_student_cannot_write(): void {
        $this->setUser($this->student);

        $this->assertFalse($this->library->can_write());
        $this->expectException(\required_capability_exception::class);
        $this->library->create('intro');
    }

    /**
     * Writing sections does not allow assembling issues.
     *
     * @return void
     */
    public function test_author_cannot_assemble_issue(): void {
        $this->setUser($this->author);
        $section = $this->library->create('intro');
        $issue = $this->create_section_issue();

        $this->expectException(\required_capability_exception::class);
        (new issue_sections($this->newsletter, $issue))->insert_from_library($section->get('id'));
    }

    /**
     * Sections are copied into issues; afterwards, changes to either side stay on that side.
     *
     * @return void
     */
    public function test_insert_copies_section(): void {
        $this->setUser($this->teacher);
        $source = $this->library->create('article', ['title' => 'Original']);
        $source->set('variant', 'card');
        $source->update();
        $issue = $this->create_section_issue();
        $this->create_section($issue->id, 'header');
        $this->create_section($issue->id, 'footer');

        $copy = (new issue_sections($this->newsletter, $issue))->insert_from_library($source->get('id'), 1);

        $this->assertNotEquals($source->get('id'), $copy->get('id'));
        $this->assertSame((int) $issue->id, (int) $copy->get('issueid'));
        $this->assertSame((int) $source->get('id'), (int) $copy->get('sourceid'));
        $this->assertSame('card', $copy->get('variant'));
        $this->assertSame('', $copy->get('status'));
        $this->assertSame((int) $copy->get('id'), $this->section_ids($issue->id)[1]);

        $source->set_content(['title' => 'Changed in library']);
        $source->update();
        $this->assertSame('Original', (new section($copy->get('id')))->get_content()['title']);

        $copy->set_content(['title' => 'Changed in issue']);
        $copy->update();
        $this->assertSame('Changed in library', (new section($source->get('id')))->get_content()['title']);
    }

    /**
     * Sections of another newsletter's library cannot be inserted.
     *
     * @return void
     */
    public function test_foreign_library_section(): void {
        $this->setAdminUser();
        $other = $this->getDataGenerator()->create_module('newsletter', ['course' => $this->course->id]);
        $foreign = $this->generator()->create_section(['newsletterid' => $other->id, 'type' => 'intro']);
        $issue = $this->create_section_issue();

        $this->expectException(\moodle_exception::class);
        (new issue_sections($this->newsletter, $issue))->insert_from_library($foreign->get('id'));
    }

    /**
     * The library lists its own sections only, filtered by status and type.
     *
     * @return void
     */
    public function test_listing(): void {
        $this->setUser($this->teacher);
        $draft = $this->library->create('intro');
        $ready = $this->library->create('article', ['title' => 'Ready one']);
        $this->library->set_status($ready->get('id'), section::STATUS_READY);
        $readyintro = $this->library->create('intro');
        $this->library->set_status($readyintro->get('id'), section::STATUS_READY);
        $issue = $this->create_section_issue();
        $this->create_section($issue->id, 'intro');

        $ids = fn(array $sections) => array_map(fn(section $s) => (int) $s->get('id'), array_values($sections));

        $this->assertEqualsCanonicalizing(
            [$draft->get('id'), $ready->get('id'), $readyintro->get('id')],
            $ids($this->library->get_sections())
        );
        $this->assertEqualsCanonicalizing(
            [$ready->get('id'), $readyintro->get('id')],
            $ids($this->library->get_sections(section::STATUS_READY))
        );
        $this->assertSame([(int) $ready->get('id')], $ids($this->library->get_sections(section::STATUS_READY, 'article')));
    }

    /**
     * Deleting a library section keeps the copies in issues.
     *
     * @return void
     */
    public function test_delete_keeps_copies(): void {
        $this->setUser($this->teacher);
        $source = $this->library->create('intro', ['text' => '<p>Kept</p>']);
        $issue = $this->create_section_issue();
        $copy = (new issue_sections($this->newsletter, $issue))->insert_from_library($source->get('id'));

        $this->library->delete($source->get('id'));

        $this->assertFalse(section::record_exists($source->get('id')));
        $reloaded = new section($copy->get('id'));
        $this->assertSame('<p>Kept</p>', $reloaded->get_content()['text']);
        $this->assertSame(0, (int) $reloaded->get('sourceid'));
    }
}
