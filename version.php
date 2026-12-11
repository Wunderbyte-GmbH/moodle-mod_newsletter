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

/**
 * Defines the version of newsletter
 *
 * @package    mod_newsletter
 * @copyright  2015 David Bogner <info@edulabs.org>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->version = 2026120606;
$plugin->requires = 2026100500; // Moodle 5.3. Moodle 4.5 is maintained on MOODLE_405_STABLE.
$plugin->maturity = MATURITY_STABLE;
$plugin->release = 'v3.0.1-Falter';  // Already used names: Der Standard, Le Monde Diplomatique, NewYorkTimes, UkrainskaPravda.
$plugin->supported = [503, 503];
$plugin->component = 'mod_newsletter';
