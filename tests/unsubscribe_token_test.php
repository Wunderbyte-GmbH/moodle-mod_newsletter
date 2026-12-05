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
 * Tests for the token in unsubscribe links.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_newsletter;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_newsletter\newsletter::class)]
/**
 * Tests for newsletter::get_unsubscribe_token() and newsletter::is_valid_unsubscribe_token().
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \mod_newsletter\newsletter::get_unsubscribe_token
 * @covers    \mod_newsletter\newsletter::is_valid_unsubscribe_token
 */
final class unsubscribe_token_test extends \advanced_testcase {
    /**
     * The token is bound to user and newsletter, and cannot be derived from user data.
     *
     * @return void
     */
    public function test_token_binding(): void {
        global $CFG;

        require_once($CFG->dirroot . '/mod/newsletter/lib.php');
        $this->resetAfterTest();
        // Newsletter objects are cached per context id, which the test database reuses.
        \mod_newsletter_instance_store::unregister();

        $course = $this->getDataGenerator()->create_course();
        $one = newsletter::get_newsletter_by_instance(
            $this->getDataGenerator()->create_module('newsletter', ['course' => $course->id])->id
        );
        $two = newsletter::get_newsletter_by_instance(
            $this->getDataGenerator()->create_module('newsletter', ['course' => $course->id])->id
        );
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();

        $token = $one->get_unsubscribe_token($user->id);
        $this->assertSame($token, $one->get_unsubscribe_token($user->id));
        $this->assertTrue($one->is_valid_unsubscribe_token($user->id, $token));

        $this->assertFalse($one->is_valid_unsubscribe_token($other->id, $token));
        $this->assertFalse($two->is_valid_unsubscribe_token($user->id, $token));
        $this->assertFalse($one->is_valid_unsubscribe_token($user->id, ''));
        // The former token, md5 of id and firstaccess, is no longer accepted.
        $this->assertFalse($one->is_valid_unsubscribe_token($user->id, md5($user->id . '+' . $user->firstaccess)));

        // A new site secret invalidates all tokens.
        set_config('unsubscribesecret', '', 'mod_newsletter');
        $this->assertFalse($one->is_valid_unsubscribe_token($user->id, $token));
    }
}
