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

/**
 * The section types: the core types first, then those other plugins add through the hook.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class registry {
    /** @var type[]|null the types by name, once collected. */
    private static $types = null;

    /**
     * All section types, by name.
     *
     * @return type[]
     */
    public static function get_types(): array {
        if (self::$types !== null) {
            return self::$types;
        }

        $types = [];
        $coretypes = [
            new types\header(),
            new types\intro(),
            new types\article(),
            new types\events(),
            new types\cta(),
            new types\footer(),
            new types\html(),
        ];
        foreach ($coretypes as $type) {
            $types[$type->get_name()] = $type;
        }

        $hook = new section_types();
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        foreach ($hook->get_types() as $type) {
            $name = $type->get_name();
            if (!preg_match('/^[a-z][a-z0-9_]*$/', $name) || strlen($name) > 100) {
                debugging("Section type '{$name}' of " . get_class($type) . ' has an invalid name.', DEBUG_DEVELOPER);
                continue;
            }
            if (isset($types[$name])) {
                debugging("Section type '{$name}' of " . get_class($type) . ' exists already.', DEBUG_DEVELOPER);
                continue;
            }
            $types[$name] = $type;
        }

        return self::$types = $types;
    }

    /**
     * A section type.
     *
     * @param string $name the type name
     * @return type|null null for types that do not exist (any longer)
     */
    public static function get_type(string $name): ?type {
        return self::get_types()[$name] ?? null;
    }

    /**
     * Forget the collected types, so the hook runs again.
     *
     * @return void
     */
    public static function reset(): void {
        self::$types = null;
    }
}
