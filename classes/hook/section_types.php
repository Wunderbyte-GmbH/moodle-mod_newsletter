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

namespace mod_newsletter\hook;

use mod_newsletter\local\section\type;

/**
 * Lets plugins add section types to newsletter issues.
 *
 * A callback adds instances of \mod_newsletter\local\section\type subclasses with add_type(). Type
 * names must be unique; names of core types and names taken before are ignored.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows plugins to add section types to newsletter issues')]
#[\core\attribute\tags('mod_newsletter')]
final class section_types {
    /** @var type[] the types added, in order. */
    private $types = [];

    /**
     * Add a section type.
     *
     * @param type $type the type
     * @return void
     */
    public function add_type(type $type): void {
        $this->types[] = $type;
    }

    /**
     * The types added.
     *
     * @return type[]
     */
    public function get_types(): array {
        return $this->types;
    }
}
