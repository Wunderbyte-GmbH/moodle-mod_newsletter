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

namespace mod_newsletter\local\render;

use mod_newsletter\local\section\registry;
use mod_newsletter\tests\section_testcase;

#[\PHPUnit\Framework\Attributes\CoversClass(issue_renderer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(theme::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(render_context::class)]
/**
 * Tests for rendering section issues: email-safe output for every type, variant and template style.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \mod_newsletter\local\render\issue_renderer
 * @covers    \mod_newsletter\local\render\theme
 * @covers    \mod_newsletter\local\render\render_context
 */
final class issue_renderer_test extends section_testcase {
    /**
     * Content per type, with a marker text the rendered output must show.
     *
     * @return array type => [content, marker]
     */
    private static function sample_content(): array {
        return [
            'header' => [['title' => 'December news', 'subtitle' => 'Issue 12'], 'December news'],
            'intro' => [['text' => '<p>Dear readers, welcome.</p>'], 'Dear readers, welcome.'],
            'article' => [[
                'title' => 'Spring workshop',
                'subtitle' => '12 March',
                'text' => '<p>Bring your own laptop.</p>',
                'linklabel' => 'Register now',
                'linkurl' => 'https://example.org/register',
            ], 'Spring workshop'],
            'events' => [[
                'title' => 'Dates',
                'source' => 'manual',
                'items' => [['date' => '12 Dec', 'title' => 'Christmas market', 'place' => 'Graz']],
            ], 'Christmas market'],
            'cta' => [[
                'text' => 'Join the course',
                'buttonlabel' => 'Enrol today',
                'buttonurl' => 'https://example.org/enrol',
            ], 'Enrol today'],
            'footer' => [['text' => 'Example school, Main street 1'], 'Example school, Main street 1'],
            'html' => [['html' => '<table><tr><td>Free cell</td></tr></table>'], 'Free cell'],
        ];
    }

    /**
     * Every variant of every core type in every template style.
     *
     * @return array
     */
    public static function combinations_provider(): array {
        $variants = [
            'header' => ['banner', 'plain'],
            'intro' => ['plain', 'boxed'],
            'article' => ['imageleft', 'imageright', 'imagetop', 'card', 'textonly'],
            'events' => ['list', 'compact'],
            'cta' => ['button', 'banner'],
            'footer' => ['standard'],
            'html' => ['default'],
        ];
        $cases = [];
        foreach ($variants as $type => $names) {
            foreach ($names as $variant) {
                foreach (['classic', 'fresh', 'minimal'] as $style) {
                    $cases["{$type} {$variant} {$style}"] = [$type, $variant, $style];
                }
            }
        }
        return $cases;
    }

    /**
     * Every combination renders well-formed, email-safe html that shows the content.
     *
     * @param string $type the section type
     * @param string $variant the variant
     * @param string $style the template style
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('combinations_provider')]
    public function test_every_combination_renders(string $type, string $variant, string $style): void {
        [$content, $marker] = self::sample_content()[$type];
        $issue = $this->create_section_issue(['theme' => $style]);
        $section = $this->create_section($issue->id, $type, $content, ['variant' => $variant]);

        $rendered = (new issue_renderer($this->newsletter, $issue))->render_section($section);

        $this->assert_email_safe_html($rendered->html);
        $this->assertStringContainsString($marker, $rendered->html);
        $this->assertStringContainsString($marker, $rendered->text);
        $this->assertStringContainsString("nl-section-{$type}", $rendered->html);
        $this->assertStringContainsString("nl-variant-{$variant}", $rendered->html);
        // Styles are inlined: mail clients drop style blocks, but keep inline styles.
        $this->assertMatchesRegularExpression('/<td[^>]+style="[^"]+"/', $rendered->html);
    }

    /**
     * A whole issue is one document with the sections in their order and a plain text version.
     *
     * @return void
     */
    public function test_issue_in_section_order(): void {
        $issue = $this->create_section_issue();
        foreach (['header', 'intro', 'article', 'cta', 'footer'] as $type) {
            $this->create_section($issue->id, $type, self::sample_content()[$type][0]);
        }

        $rendered = (new issue_renderer($this->newsletter, $issue))->render();

        $this->assert_email_safe_html($rendered->html);
        $this->assertSame(1, substr_count(strtolower($rendered->html), '<html'));
        $positions = array_map(
            fn(string $type) => strpos($rendered->html, self::sample_content()[$type][1]),
            ['header', 'intro', 'article', 'cta', 'footer']
        );
        $sorted = $positions;
        sort($sorted);
        $this->assertSame($sorted, $positions);
        $this->assertNotContains(false, $positions);

        $this->assertStringContainsString('Spring workshop', $rendered->text);
        $this->assertStringNotContainsString('<td', $rendered->text);
        $this->assertLessThan(
            strpos($rendered->text, 'Enrol today'),
            strpos($rendered->text, 'Dear readers, welcome.')
        );
    }

    /**
     * The issue style wins over the newsletter style; unknown or empty styles fall back.
     *
     * @return void
     */
    public function test_theme_selection(): void {
        $this->assertSame(['classic', 'fresh', 'minimal'], theme::get_names());
        $this->assertSame('fresh', theme::get('nosuchtheme')->get_name());

        $withstyle = $this->create_section_issue(['theme' => 'minimal']);
        $this->assertSame('minimal', theme::for_issue($this->newsletter, $withstyle)->get_name());

        // The newsletter of the test case uses "fresh".
        $withoutstyle = $this->create_section_issue(['theme' => '']);
        $this->assertSame('fresh', theme::for_issue($this->newsletter, $withoutstyle)->get_name());

        foreach (theme::get_names() as $name) {
            $tokens = theme::get($name)->get_tokens();
            foreach (['font', 'accent', 'text', 'muted', 'background', 'card', 'radius'] as $token) {
                $this->assertArrayHasKey($token, $tokens, "{$name} lacks {$token}");
            }
        }
    }

    /**
     * The newsletter accent colour replaces the style's accent; anything but a hex colour is ignored.
     *
     * @return void
     */
    public function test_accent_colour(): void {
        $this->assertSame('#ff6600', theme::get('classic', '#FF6600')->get_tokens()['accent']);
        $classic = theme::get('classic')->get_tokens()['accent'];
        $this->assertSame($classic, theme::get('classic', 'red;}*{x:y')->get_tokens()['accent']);
        $this->assertSame(theme::get('classic')->get_tokens()['accent'], theme::get('classic', '')->get_tokens()['accent']);

        $module = $this->getDataGenerator()->create_module('newsletter', [
            'course' => $this->course->id, 'theme' => 'classic', 'accentcolor' => '#ff6600',
        ]);
        $newsletter = \mod_newsletter\newsletter::get_newsletter_by_instance($module->id);
        $issue = $this->generator()->create_section_issue(['newsletterid' => $module->id]);
        $section = $this->generator()->create_section([
            'newsletterid' => $module->id, 'issueid' => $issue->id, 'type' => 'cta',
            'content' => self::sample_content()['cta'][0],
        ]);

        $html = (new issue_renderer($newsletter, $issue))->render_section($section)->html;

        $this->assertStringContainsStringIgnoringCase('#ff6600', $html);
    }

    /**
     * The header shows the newsletter logo with an alt text.
     *
     * @return void
     */
    public function test_header_logo(): void {
        $context = \context_module::instance($this->module->cmid);
        get_file_storage()->create_file_from_string([
            'contextid' => $context->id, 'component' => 'mod_newsletter', 'filearea' => 'logo',
            'itemid' => 0, 'filepath' => '/', 'filename' => 'logo.png',
        ], base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));
        $issue = $this->create_section_issue();
        $section = $this->create_section($issue->id, 'header', ['title' => 'December news']);

        $html = (new issue_renderer($this->newsletter, $issue))->render_section($section)->html;

        $this->assertMatchesRegularExpression('~<img[^>]+src="[^"]*/mod_newsletter/logo/0/logo\.png"~', $html);
        $this->assertMatchesRegularExpression('~<img[^>]+alt="[^"]+"~', $html);
    }

    /**
     * The logo gets a width that keeps its proportions, for mail clients that need one.
     *
     * @return void
     */
    public function test_header_logo_width(): void {
        $context = \context_module::instance($this->module->cmid);
        $image = imagecreatetruecolor(100, 50);
        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        get_file_storage()->create_file_from_string([
            'contextid' => $context->id, 'component' => 'mod_newsletter', 'filearea' => 'logo',
            'itemid' => 0, 'filepath' => '/', 'filename' => 'logo.png',
        ], $png);
        $issue = $this->create_section_issue();
        $section = $this->create_section($issue->id, 'header', ['title' => 'December news']);

        $html = (new issue_renderer($this->newsletter, $issue))->render_section($section)->html;

        $this->assertMatchesRegularExpression('~<img[^>]+height="48" width="96"~', $html);
    }

    /**
     * Text entered in plain fields is escaped; rich text is cleaned.
     *
     * @return void
     */
    public function test_content_is_escaped_and_cleaned(): void {
        $issue = $this->create_section_issue();
        $section = $this->create_section($issue->id, 'article', [
            'title' => 'Fish & <chips>',
            'text' => '<p onclick="steal()">Body<script>alert(1)</script></p>',
        ]);

        $html = (new issue_renderer($this->newsletter, $issue))->render_section($section)->html;

        $this->assertStringContainsString('Fish &amp; &lt;chips&gt;', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('alert(1)', $html);
    }

    /**
     * A section of a type that is no longer installed is left out; an unknown variant falls back.
     *
     * @return void
     */
    public function test_unknown_type_and_variant(): void {
        global $DB;

        $issue = $this->create_section_issue();
        $gone = $this->create_section($issue->id, 'intro', ['text' => '<p>Vanished</p>']);
        $DB->set_field('newsletter_sections', 'type', 'local_uninstalled_type', ['id' => $gone->get('id')]);
        $this->create_section($issue->id, 'article', ['title' => 'Still here'], ['variant' => 'nosuchvariant']);

        $rendered = (new issue_renderer($this->newsletter, $issue))->render();
        $this->assertDebuggingCalled();

        $this->assertStringNotContainsString('Vanished', $rendered->html);
        $this->assertStringContainsString('Still here', $rendered->html);
        $default = registry::get_type('article')->get_default_variant();
        $this->assertStringContainsString("nl-variant-{$default}", $rendered->html);
    }

    /**
     * The read page shows section issues through the same renderer and legacy issues as before.
     *
     * @return void
     */
    public function test_read_page(): void {
        $this->setUser($this->student);
        $this->newsletter->subscribe($this->student->id, true);

        $issue = $this->create_section_issue(['publishon' => time() - HOURSECS]);
        $this->create_section($issue->id, 'article', self::sample_content()['article'][0]);
        $legacy = $this->generator()->create_issue([
            'newsletterid' => $this->newsletter->get_instance()->id,
            'htmlcontent' => '<p>Old style issue</p>',
        ]);

        $page = $this->read($issue->id);
        $this->assertStringContainsString('Spring workshop', $page);
        $this->assertStringContainsString('nl-section-article', $page);

        $page = $this->read($legacy->id);
        $this->assertStringContainsString('Old style issue', $page);
        $this->assertStringNotContainsString('nl-section-', $page);
    }

    /**
     * Existing issues are stored as html issues.
     *
     * @return void
     */
    public function test_legacy_issue_format(): void {
        global $DB;

        $legacy = $this->generator()->create_issue(['newsletterid' => $this->newsletter->get_instance()->id]);

        $this->assertSame('html', $DB->get_field('newsletter_issues', 'format', ['id' => $legacy->id]));
    }
}
