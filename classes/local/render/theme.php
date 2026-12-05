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

use mod_newsletter\newsletter;
use stdClass;

/**
 * A template style of section issues: fonts, colours and corners, as tokens for the templates.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class theme {
    /** The style used when none or an unknown one is set. */
    const DEFAULT = 'fresh';

    /** @var array[] tokens of the shipped styles, by name. */
    const TOKENS = [
        'classic' => [
            'font' => "Helvetica, Arial, sans-serif",
            'headingfont' => "Georgia, 'Times New Roman', serif",
            'accent' => '#1d4f7a',
            'text' => '#1f2328',
            'muted' => '#4b5563',
            'background' => '#ece8df',
            'card' => '#f4f1ea',
            'radius' => '2px',
        ],
        'fresh' => [
            'font' => "Helvetica, Arial, sans-serif",
            'headingfont' => "'Trebuchet MS', Helvetica, sans-serif",
            'accent' => '#0f766e',
            'text' => '#1f2328',
            'muted' => '#4b5563',
            'background' => '#e6f2f0',
            'card' => '#ecf7f5',
            'radius' => '12px',
        ],
        'minimal' => [
            'font' => "Helvetica, Arial, sans-serif",
            'headingfont' => "Helvetica, Arial, sans-serif",
            'accent' => '#1f2328',
            'text' => '#1f2328',
            'muted' => '#4b5563',
            'background' => '#ffffff',
            'card' => '#f3f4f6',
            'radius' => '0px',
        ],
    ];

    /** @var string the style name. */
    private $name;

    /** @var array the tokens. */
    private $tokens;

    /**
     * Create a style.
     *
     * @param string $name a known style name
     * @param array $tokens its tokens
     */
    private function __construct(string $name, array $tokens) {
        $this->name = $name;
        $this->tokens = $tokens;
    }

    /**
     * The names of the shipped styles.
     *
     * @return string[]
     */
    public static function get_names(): array {
        return array_keys(self::TOKENS);
    }

    /**
     * The shipped styles with their labels, for menus.
     *
     * @return string[] name => label
     */
    public static function get_options(): array {
        $options = [];
        foreach (self::get_names() as $name) {
            $options[$name] = get_string('theme' . $name, 'mod_newsletter');
        }
        return $options;
    }

    /**
     * A style, with an accent colour replacing the style's own.
     *
     * @param string $name the style name; unknown names give the default style
     * @param string|null $accentcolor a hex colour like #ff6600; anything else is ignored
     * @return self
     */
    public static function get(string $name, ?string $accentcolor = null): self {
        if (!isset(self::TOKENS[$name])) {
            $name = self::DEFAULT;
        }
        $tokens = self::TOKENS[$name];
        $accent = self::clean_colour($accentcolor);
        if ($accent !== null) {
            $tokens['accent'] = $accent;
        }
        return new self($name, $tokens);
    }

    /**
     * The style of an issue: its own, or else the newsletter's, with the newsletter's accent colour.
     *
     * @param newsletter $newsletter the newsletter
     * @param stdClass $issue the issue
     * @return self
     */
    public static function for_issue(newsletter $newsletter, stdClass $issue): self {
        $instance = $newsletter->get_instance();
        $name = !empty($issue->theme) ? $issue->theme : ($instance->theme ?? self::DEFAULT);
        return self::get((string) $name, $instance->accentcolor ?? null);
    }

    /**
     * A hex colour in lower case, or null.
     *
     * @param string|null $colour the colour as entered
     * @return string|null
     */
    public static function clean_colour(?string $colour): ?string {
        $colour = trim((string) $colour);
        if (!preg_match('/^#[0-9a-f]{6}$/i', $colour)) {
            return null;
        }
        return strtolower($colour);
    }

    /**
     * The style name.
     *
     * @return string
     */
    public function get_name(): string {
        return $this->name;
    }

    /**
     * The tokens: font, headingfont, accent, text, muted, background, card and radius.
     *
     * @return array
     */
    public function get_tokens(): array {
        return $this->tokens;
    }
}
