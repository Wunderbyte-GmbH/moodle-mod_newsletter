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

use mod_newsletter\local\render\render_context;
use mod_newsletter\tests\section_testcase;

#[\PHPUnit\Framework\Attributes\CoversClass(type::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(section::class)]
/**
 * Tests for the core section types and the section record.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \mod_newsletter\local\section\type
 * @covers    \mod_newsletter\local\section\section
 */
final class types_test extends section_testcase {
    /**
     * The variants of every core type.
     *
     * @return array
     */
    public static function variants_provider(): array {
        return [
            'header' => ['header', ['banner', 'plain']],
            'intro' => ['intro', ['plain', 'boxed']],
            'article' => ['article', ['imageleft', 'imageright', 'imagetop', 'card', 'textonly']],
            'events' => ['events', ['list', 'compact']],
            'cta' => ['cta', ['button', 'banner']],
            'footer' => ['footer', ['standard']],
            'html' => ['html', ['default']],
        ];
    }

    /**
     * Every core type offers the variants of the click dummy, with labels, and default content.
     *
     * @param string $name the type
     * @param string[] $variants the expected variant ids
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('variants_provider')]
    public function test_variants_and_defaults(string $name, array $variants): void {
        $type = registry::get_type($name);

        $this->assertSame($variants, array_keys($type->get_variants()));
        foreach ($type->get_variants() as $label) {
            $this->assertIsString($label);
            $this->assertNotSame('', $label);
        }
        $this->assertSame($variants[0], $type->get_default_variant());
        $this->assertIsArray($type->get_default_data());
        $this->assertSame([], $type->validate(self::required_content($name) + $type->get_default_data()));
    }

    /**
     * Content that makes a section of the type valid.
     *
     * @param string $name the type
     * @return array
     */
    private static function required_content(string $name): array {
        return match ($name) {
            'article' => ['title' => 'Spring workshop'],
            'cta' => ['buttonlabel' => 'Register', 'buttonurl' => 'https://example.org/register'],
            default => [],
        };
    }

    /**
     * Articles need a title; links must be web links.
     *
     * @return void
     */
    public function test_article_validation(): void {
        $type = registry::get_type('article');

        $errors = $type->validate(['title' => '', 'text' => 'Body']);
        $this->assertArrayHasKey('title', $errors);

        $errors = $type->validate(['title' => 'News', 'linklabel' => 'More', 'linkurl' => 'javascript:alert(1)']);
        $this->assertArrayHasKey('linkurl', $errors);

        $errors = $type->validate(['title' => 'News', 'linklabel' => 'More', 'linkurl' => '']);
        $this->assertArrayHasKey('linkurl', $errors);

        $this->assertSame([], $type->validate([
            'title' => 'News', 'linklabel' => 'More', 'linkurl' => 'https://example.org/news?id={userid}',
        ]));
    }

    /**
     * A call to action needs a button label and a web link.
     *
     * @return void
     */
    public function test_cta_validation(): void {
        $type = registry::get_type('cta');

        $errors = $type->validate(['text' => 'Join us', 'buttonlabel' => '', 'buttonurl' => 'ftp://example.org']);
        $this->assertArrayHasKey('buttonlabel', $errors);
        $this->assertArrayHasKey('buttonurl', $errors);
    }

    /**
     * The event period is limited to a year.
     *
     * @return void
     */
    public function test_events_validation(): void {
        $type = registry::get_type('events');

        $this->assertArrayHasKey('days', $type->validate(['source' => 'calendar', 'days' => 0]));
        $this->assertArrayHasKey('days', $type->validate(['source' => 'calendar', 'days' => 400]));
        $this->assertArrayHasKey('source', $type->validate(['source' => 'elsewhere', 'days' => 14]));
        $this->assertSame([], $type->validate(['source' => 'calendar', 'days' => 30]));
    }

    /**
     * The calendar overview lists the course's upcoming events within the period, soonest first.
     *
     * @return void
     */
    public function test_events_from_course_calendar(): void {
        $this->setAdminUser();
        $now = time();
        $othercourse = $this->getDataGenerator()->create_course();
        $event = fn(string $name, int $start, int $courseid) => $this->getDataGenerator()->create_event([
            'name' => $name, 'eventtype' => 'course', 'courseid' => $courseid, 'timestart' => $start,
        ]);
        $event('Later this month', $now + 20 * DAYSECS, $this->course->id);
        $event('Next week', $now + 7 * DAYSECS, $this->course->id);
        $event('Yesterday', $now - DAYSECS, $this->course->id);
        $event('Next year', $now + 60 * DAYSECS, $this->course->id);
        $event('Other course', $now + 2 * DAYSECS, $othercourse->id);

        $issue = $this->create_section_issue();
        $section = $this->create_section($issue->id, 'events', ['source' => 'calendar', 'days' => 30, 'title' => 'Dates']);
        $context = render_context::for_issue($this->newsletter, $issue);

        $data = registry::get_type('events')->export_for_template($section, $context);

        $this->assertSame(['Next week', 'Later this month'], array_column($data['events'], 'name'));
        $text = registry::get_type('events')->get_plain_text($section, $context);
        $this->assertStringContainsString('Next week', $text);
        $this->assertStringNotContainsString('Other course', $text);
    }

    /**
     * Manually entered events are listed as entered.
     *
     * @return void
     */
    public function test_events_entered_manually(): void {
        $issue = $this->create_section_issue();
        $section = $this->create_section($issue->id, 'events', [
            'source' => 'manual',
            'items' => [
                ['date' => '12 Dec', 'title' => 'Christmas market', 'place' => 'Graz'],
                ['date' => '19 Dec', 'title' => 'Choir <concert>', 'place' => 'Vienna'],
            ],
        ]);
        $context = render_context::for_issue($this->newsletter, $issue);

        $data = registry::get_type('events')->export_for_template($section, $context);

        $this->assertSame(['Christmas market', 'Choir <concert>'], array_column($data['events'], 'name'));
        $this->assertSame(['Graz', 'Vienna'], array_column($data['events'], 'place'));
    }

    /**
     * The plain text version of an article holds its title, text and link.
     *
     * @return void
     */
    public function test_article_plain_text(): void {
        $issue = $this->create_section_issue();
        $section = $this->create_section($issue->id, 'article', [
            'title' => 'Spring workshop',
            'subtitle' => '12 March',
            'text' => '<p>Bring your own laptop.</p>',
            'linklabel' => 'Register',
            'linkurl' => 'https://example.org/register',
        ]);
        $context = render_context::for_issue($this->newsletter, $issue);

        $text = registry::get_type('article')->get_plain_text($section, $context);

        $this->assertStringContainsString('Spring workshop', $text);
        $this->assertStringContainsString('Bring your own laptop.', $text);
        $this->assertStringContainsString('https://example.org/register', $text);
        $this->assertStringNotContainsString('<p>', $text);
    }

    /**
     * The footer starts with the newsletter's footer text.
     *
     * @return void
     */
    public function test_footer_default_text(): void {
        $issue = $this->create_section_issue();
        $section = $this->create_section($issue->id, 'footer');
        $context = render_context::for_issue($this->newsletter, $issue);

        $text = registry::get_type('footer')->get_plain_text($section, $context);

        $this->assertStringContainsString('Wunderbyte GmbH, Vienna', $text);
    }

    /**
     * Content is stored as json and survives a reload; broken json reads as no content.
     *
     * @return void
     */
    public function test_section_content_round_trip(): void {
        global $DB;

        $issue = $this->create_section_issue();
        $section = $this->create_section($issue->id, 'article', ['title' => 'Grüße aus Wien', 'text' => '<p>€ 5</p>']);

        $reloaded = new section($section->get('id'));
        $this->assertSame('Grüße aus Wien', $reloaded->get_content()['title']);
        $this->assertSame('<p>€ 5</p>', $reloaded->get_content()['text']);
        $this->assertSame('article', $reloaded->get('type'));
        $this->assertFalse($reloaded->is_library());

        $DB->set_field('newsletter_sections', 'data', '{broken', ['id' => $section->get('id')]);
        $this->assertSame([], (new section($section->get('id')))->get_content());
    }

    /**
     * Library sections have a status from a fixed list.
     *
     * @return void
     */
    public function test_library_status(): void {
        $section = $this->create_section(0, 'intro');
        $this->assertTrue($section->is_library());
        $this->assertSame(section::STATUS_DRAFT, $section->get('status'));

        $section->set('status', section::STATUS_READY);
        $section->update();
        $this->assertSame(section::STATUS_READY, (new section($section->get('id')))->get('status'));

        $this->expectException(\core\invalid_persistent_exception::class);
        $section->set('status', 'published');
        $section->update();
    }
}
