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

#[\PHPUnit\Framework\Attributes\CoversClass(issue_sections::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_newsletter\newsletter::class)]
/**
 * Tests for the sections of an issue: adding, ordering, copying and deleting, also with whole issues.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \mod_newsletter\local\section\issue_sections
 * @covers    \mod_newsletter\newsletter
 */
final class issue_sections_test extends section_testcase {
    /** @var \stdClass the section issue under test. */
    private $issue;

    /** @var issue_sections its sections. */
    private $sections;

    /**
     * An empty section issue, edited by the teacher.
     *
     * @return void
     */
    protected function setUp(): void {
        parent::setUp();
        $this->setUser($this->teacher);
        $this->issue = $this->create_section_issue(['publishon' => time() + DAYSECS]);
        $this->sections = new issue_sections($this->newsletter, $this->issue);
    }

    /**
     * Sections are appended or inserted at a position, with the type's defaults.
     *
     * @return void
     */
    public function test_add(): void {
        $header = $this->sections->add('header');
        $footer = $this->sections->add('footer');
        $article = $this->sections->add('article', 1, 'card');
        $intro = $this->sections->add('intro', 1);

        $this->assertSame(
            [$header->get('id'), $intro->get('id'), $article->get('id'), $footer->get('id')],
            $this->section_ids($this->issue->id)
        );
        $this->assertSame('card', $article->get('variant'));
        $this->assertSame(registry::get_type('intro')->get_default_variant(), $intro->get('variant'));
        $this->assertSame(registry::get_type('article')->get_default_data(), $article->get_content());
        $this->assertSame([0, 1, 2, 3], array_map(
            fn(section $s) => (int) $s->get('sortorder'),
            array_values($this->sections->get_all())
        ));
    }

    /**
     * Unknown types and variants are refused when adding.
     *
     * @return void
     */
    public function test_add_invalid(): void {
        try {
            $this->sections->add('local_uninstalled_type');
            $this->fail('Unknown types must be refused.');
        } catch (\invalid_parameter_exception $e) {
            $this->assertSame([], $this->section_ids($this->issue->id));
        }
        $this->expectException(\invalid_parameter_exception::class);
        $this->sections->add('article', null, 'nosuchvariant');
    }

    /**
     * Reordering needs exactly the issue's sections.
     *
     * @return void
     */
    public function test_reorder(): void {
        $a = (int) $this->sections->add('intro')->get('id');
        $b = (int) $this->sections->add('article')->get('id');
        $c = (int) $this->sections->add('cta')->get('id');

        $this->sections->reorder([$c, $a, $b]);
        $this->assertSame([$c, $a, $b], $this->section_ids($this->issue->id));

        foreach ([[$a, $b], [$a, $b, $c, $c], [$a, $b, 999999]] as $wrong) {
            try {
                $this->sections->reorder($wrong);
                $this->fail('A reorder with missing, repeated or foreign ids must be refused.');
            } catch (\invalid_parameter_exception $e) {
                $this->assertSame([$c, $a, $b], $this->section_ids($this->issue->id));
            }
        }
    }

    /**
     * A duplicate is placed right after its original; removing closes the gap.
     *
     * @return void
     */
    public function test_duplicate_and_delete(): void {
        $a = $this->sections->add('intro', null, 'boxed');
        $a->set_content(['text' => '<p>Twice</p>']);
        $a->update();
        $b = $this->sections->add('article');

        $copy = $this->sections->duplicate($a->get('id'));

        $this->assertSame(
            [(int) $a->get('id'), (int) $copy->get('id'), (int) $b->get('id')],
            $this->section_ids($this->issue->id)
        );
        $this->assertSame('boxed', $copy->get('variant'));
        $this->assertSame('<p>Twice</p>', $copy->get_content()['text']);

        $this->sections->delete($a->get('id'));
        $this->assertSame([(int) $copy->get('id'), (int) $b->get('id')], $this->section_ids($this->issue->id));
        $this->assertSame(
            [0, 1],
            array_map(fn(section $s) => (int) $s->get('sortorder'), array_values($this->sections->get_all()))
        );
    }

    /**
     * Sections of another issue cannot be changed through this issue.
     *
     * @return void
     */
    public function test_foreign_section(): void {
        $other = $this->create_section_issue();
        $foreign = $this->create_section($other->id, 'intro');

        $this->expectException(\moodle_exception::class);
        $this->sections->delete($foreign->get('id'));
    }

    /**
     * Once sending has started, the sections of an issue are frozen.
     *
     * @return void
     */
    public function test_sent_issue_is_frozen(): void {
        global $DB;

        $this->sections->add('intro');
        $DB->set_field('newsletter_issues', 'delivered', NEWSLETTER_DELIVERY_STATUS_INPROGRESS, ['id' => $this->issue->id]);
        $sections = new issue_sections($this->newsletter, $DB->get_record('newsletter_issues', ['id' => $this->issue->id]));

        $this->assertFalse($sections->can_edit());
        $this->expectException(\moodle_exception::class);
        $sections->add('article');
    }

    /**
     * Editing sections needs mod/newsletter:editissue.
     *
     * @return void
     */
    public function test_student_cannot_edit(): void {
        $this->setUser($this->student);

        $this->assertFalse($this->sections->can_edit());
        $this->expectException(\required_capability_exception::class);
        $this->sections->add('intro');
    }

    /**
     * A new section issue starts with a header and a footer from the newsletter settings.
     *
     * @return void
     */
    public function test_default_sections(): void {
        $this->sections->add_default_sections();

        $all = array_values($this->sections->get_all());
        $this->assertSame(['header', 'footer'], array_map(fn(section $s) => $s->get('type'), $all));
        $this->assertSame($this->newsletter->get_instance()->name, $all[0]->get_content()['title']);
        $this->assertSame('Wunderbyte GmbH, Vienna', $all[1]->get_content()['text']);
    }

    /**
     * The issue style can be set to a known style or back to the newsletter's style.
     *
     * @return void
     */
    public function test_set_theme(): void {
        global $DB;

        $this->sections->set_theme('minimal');
        $this->assertSame('minimal', $DB->get_field('newsletter_issues', 'theme', ['id' => $this->issue->id]));
        $this->sections->set_theme('');
        $this->assertSame('', $DB->get_field('newsletter_issues', 'theme', ['id' => $this->issue->id]));

        $this->expectException(\invalid_parameter_exception::class);
        $this->sections->set_theme('neon');
    }

    /**
     * Duplicating an issue copies its sections and their files; deleting an issue removes them.
     *
     * @return void
     */
    public function test_duplicate_and_delete_issue(): void {
        global $DB, $PAGE;

        $intro = $this->sections->add('intro');
        $this->sections->add('article');
        $context = \context_module::instance($this->module->cmid);
        get_file_storage()->create_file_from_string([
            'contextid' => $context->id, 'component' => 'mod_newsletter', 'filearea' => issue_sections::FILE_AREA,
            'itemid' => $intro->get('id'), 'filepath' => '/', 'filename' => 'picture.png',
        ], 'image');
        $PAGE->set_url('/mod/newsletter/view.php', ['id' => $this->module->cmid]);
        $PAGE->set_context($context);
        $_POST['sesskey'] = sesskey();

        $this->expect_redirect(fn() => $this->newsletter->view($this->page_params(
            NEWSLETTER_ACTION_DUPLICATE_ISSUE,
            [NEWSLETTER_PARAM_ISSUE => $this->issue->id]
        )));

        $copyid = (int) $DB->get_field_select(
            'newsletter_issues',
            'MAX(id)',
            'newsletterid = ?',
            [$this->newsletter->get_instance()->id]
        );
        $this->assertNotEquals((int) $this->issue->id, $copyid);
        $this->assertSame('sections', $DB->get_field('newsletter_issues', 'format', ['id' => $copyid]));
        $copies = $this->section_ids($copyid);
        $this->assertCount(2, $copies);
        $this->assertTrue(get_file_storage()->file_exists(
            $context->id,
            'mod_newsletter',
            issue_sections::FILE_AREA,
            $copies[0],
            '/',
            'picture.png'
        ));

        $this->expect_redirect(fn() => $this->newsletter->view($this->page_params(
            NEWSLETTER_ACTION_DELETE_ISSUE,
            [NEWSLETTER_PARAM_ISSUE => $copyid, NEWSLETTER_PARAM_CONFIRM => NEWSLETTER_CONFIRM_YES]
        )));

        $this->assertSame([], $this->section_ids($copyid));
        $this->assertCount(2, $this->section_ids($this->issue->id));
        $this->assertFalse(get_file_storage()->file_exists(
            $context->id,
            'mod_newsletter',
            issue_sections::FILE_AREA,
            $copies[0],
            '/',
            'picture.png'
        ));
    }

    /**
     * Run a page action that ends in a redirect.
     *
     * @param callable $action the action
     * @return void
     */
    private function expect_redirect(callable $action): void {
        try {
            $action();
            $this->fail('A redirect was expected.');
        } catch (\moodle_exception $e) {
            $this->assertStringContainsString('Unsupported redirect', $e->getMessage());
        }
    }
}
