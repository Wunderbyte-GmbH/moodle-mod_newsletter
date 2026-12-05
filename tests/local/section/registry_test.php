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

use mod_newsletter\hook\section_types;
use mod_newsletter\tests\counting_section_type;

#[\PHPUnit\Framework\Attributes\CoversClass(registry::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(section_types::class)]
/**
 * Tests for the section type registry and the hook other plugins add their types with.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \mod_newsletter\local\section\registry
 * @covers    \mod_newsletter\hook\section_types
 */
final class registry_test extends \advanced_testcase {
    /**
     * Start every test with an empty registry cache.
     *
     * @return void
     */
    protected function setUp(): void {
        parent::setUp();
        registry::reset();
    }

    /**
     * Forget types registered by the test.
     *
     * @return void
     */
    protected function tearDown(): void {
        registry::reset();
        parent::tearDown();
    }

    /**
     * Register types through the hook for the rest of the test.
     *
     * @param type[] $types the types to add
     * @return void
     */
    private function register(array $types): void {
        $this->redirectHook(section_types::class, function (section_types $hook) use ($types): void {
            foreach ($types as $type) {
                $hook->add_type($type);
            }
        });
        registry::reset();
    }

    /**
     * The core types come first, in palette order.
     *
     * @return void
     */
    public function test_core_types(): void {
        $types = registry::get_types();

        $this->assertSame(
            ['header', 'intro', 'article', 'events', 'cta', 'footer', 'html'],
            array_keys($types)
        );
        foreach ($types as $name => $type) {
            $this->assertInstanceOf(type::class, $type);
            $this->assertSame($name, $type->get_name());
            $this->assertNotEmpty($type->get_label());
            $this->assertNotEmpty($type->get_variants());
            $this->assertArrayHasKey($type->get_default_variant(), $type->get_variants());
        }
    }

    /**
     * Header and footer frame the issue; they do not count as content.
     *
     * @return void
     */
    public function test_frame_types_are_not_content(): void {
        $this->assertFalse(registry::get_type('header')->is_content());
        $this->assertFalse(registry::get_type('footer')->is_content());
        $this->assertTrue(registry::get_type('article')->is_content());
        $this->assertTrue(registry::get_type('html')->is_content());
    }

    /**
     * A type added through the hook is listed after the core types.
     *
     * @return void
     */
    public function test_hook_adds_type(): void {
        $this->register([new counting_section_type()]);

        $types = registry::get_types();

        $this->assertSame('local_fixture_counter', array_key_last($types));
        $this->assertInstanceOf(counting_section_type::class, registry::get_type('local_fixture_counter'));
    }

    /**
     * A hook type cannot replace a core type or another hook type.
     *
     * @return void
     */
    public function test_duplicate_names_are_ignored(): void {
        $this->register([
            new counting_section_type('article'),
            new counting_section_type('local_fixture_counter'),
            new counting_section_type('local_fixture_counter'),
        ]);

        $types = registry::get_types();
        $this->assertDebuggingCalledCount(2);

        $this->assertNotInstanceOf(counting_section_type::class, $types['article']);
        $this->assertCount(8, $types);
    }

    /**
     * Type names end up in template names and css classes, so only safe names are accepted.
     *
     * @return void
     */
    public function test_invalid_names_are_ignored(): void {
        $this->register([
            new counting_section_type('Bad Name'),
            new counting_section_type('../evil'),
            new counting_section_type(''),
        ]);

        $types = registry::get_types();
        $this->assertDebuggingCalledCount(3);

        $this->assertCount(7, $types);
    }

    /**
     * Stored sections can name a type whose plugin is gone.
     *
     * @return void
     */
    public function test_unknown_type(): void {
        $this->assertNull(registry::get_type('local_uninstalled_type'));
        $this->assertNull(registry::get_type(''));
    }

    /**
     * A stored variant the type does not know falls back to the default variant.
     *
     * @return void
     */
    public function test_resolve_variant(): void {
        $article = registry::get_type('article');

        $this->assertSame('imageright', $article->resolve_variant('imageright'));
        $this->assertSame($article->get_default_variant(), $article->resolve_variant('nosuchvariant'));
        $this->assertSame($article->get_default_variant(), $article->resolve_variant(''));
    }
}
