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

namespace mod_newsletter\local;

#[\PHPUnit\Framework\Attributes\CoversClass(mail_files::class)]
/**
 * Tests for the file links in mails.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \mod_newsletter\local\mail_files
 */
final class mail_files_test extends \advanced_testcase {
    /**
     * Links to files of the newsletter get the token, other links stay.
     *
     * @return void
     */
    public function test_add_token(): void {
        global $CFG;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();

        $own = "{$CFG->wwwroot}/pluginfile.php/42/mod_newsletter/logo/0/logo.png";
        $other = "{$CFG->wwwroot}/pluginfile.php/43/mod_newsletter/logo/0/logo.png";
        $forum = "{$CFG->wwwroot}/pluginfile.php/42/mod_forum/post/1/a.png";
        $query = "{$CFG->wwwroot}/pluginfile.php?file=%2F42%2Fmod_newsletter%2Flogo%2F0%2Flogo.png";
        $html = "<img src=\"{$own}\"><img src=\"{$other}\"><img src=\"{$forum}\"><img src=\"{$query}\">";

        $result = mail_files::add_token($html, 42, (int) $user->id);

        $token = get_user_key('core_files', (int) $user->id);
        $this->assertStringContainsString(
            "{$CFG->wwwroot}/tokenpluginfile.php/{$token}/42/mod_newsletter/logo/0/logo.png",
            $result
        );
        $this->assertStringContainsString(
            "{$CFG->wwwroot}/tokenpluginfile.php?token={$token}&amp;file=%2F42%2Fmod_newsletter%2Flogo%2F0%2Flogo.png",
            $result
        );
        $this->assertStringContainsString($other, $result);
        $this->assertStringContainsString($forum, $result);
    }

    /**
     * Content without such links is returned as it is, and no key is created.
     *
     * @return void
     */
    public function test_no_links_no_key(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();

        $this->assertSame('<p>Hello</p>', mail_files::add_token('<p>Hello</p>', 42, (int) $user->id));
        $this->assertFalse($DB->record_exists('user_private_key', ['script' => 'core_files', 'userid' => $user->id]));
    }
}
