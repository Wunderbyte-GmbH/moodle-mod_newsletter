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

use mod_newsletter\tests\section_testcase;

#[\PHPUnit\Framework\Attributes\CoversClass(placeholders::class)]
/**
 * Tests for the {firstname} style placeholders of section issues.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \mod_newsletter\local\placeholders
 */
final class placeholders_test extends section_testcase {
    /**
     * Values for a user with a two-word first name.
     *
     * @param array $user user fields to override
     * @return array
     */
    private function values(array $user = []): array {
        $issue = $this->create_section_issue();
        $recipient = $this->getDataGenerator()->create_user([
            'firstname' => 'Anna Maria', 'lastname' => 'Berger', 'email' => 'anna@example.org',
        ]);
        // Set directly: the generator strips tags, other sources of names (e.g. external auth) need not.
        foreach ($user as $field => $value) {
            $recipient->$field = $value;
        }
        return placeholders::get_values($this->newsletter, $issue, $recipient);
    }

    /**
     * The placeholders offered to authors.
     *
     * @return void
     */
    public function test_names(): void {
        $this->assertSame(
            ['firstname', 'lastname', 'fullname', 'email', 'issueurl', 'newsletterurl'],
            placeholders::get_names()
        );
    }

    /**
     * Values come from the recipient, the issue and the newsletter.
     *
     * @return void
     */
    public function test_values(): void {
        $issue = $this->create_section_issue();
        $user = $this->getDataGenerator()->create_user(['firstname' => 'Anna', 'lastname' => 'Berger']);

        $values = placeholders::get_values($this->newsletter, $issue, $user);

        $this->assertSame('Anna', $values['firstname']);
        $this->assertSame('Berger', $values['lastname']);
        $this->assertSame(fullname($user), $values['fullname']);
        $this->assertSame($user->email, $values['email']);
        $issueurl = new \moodle_url($values['issueurl']);
        $this->assertSame((int) $this->module->cmid, (int) $issueurl->get_param('id'));
        $this->assertSame((int) $issue->id, (int) $issueurl->get_param(NEWSLETTER_PARAM_ISSUE));
        $this->assertSame(NEWSLETTER_ACTION_READ_ISSUE, $issueurl->get_param(NEWSLETTER_PARAM_ACTION));
        $this->assertStringContainsString('/mod/newsletter/view.php', $values['newsletterurl']);
    }

    /**
     * Placeholders in text are replaced with escaped values.
     *
     * @return void
     */
    public function test_replace_in_text(): void {
        $values = $this->values(['firstname' => '<b>Bob</b> & "Co"']);

        $html = placeholders::replace_html('<p>Hello {firstname} {lastname}!</p>', $values);

        $this->assertSame('<p>Hello &lt;b&gt;Bob&lt;/b&gt; &amp; &quot;Co&quot; Berger!</p>', $html);
    }

    /**
     * A placeholder in a link survives cleaning, which percent-encodes the braces, and is replaced.
     *
     * @return void
     */
    public function test_replace_in_cleaned_link(): void {
        $values = $this->values();
        $cleaned = clean_text(
            '<a href="https://example.org/?name={firstname}&mail={email}">Personal link</a>'
            . '<a href="{issueurl}">Read online</a>',
            FORMAT_HTML
        );

        $html = placeholders::replace_html($cleaned, $values);

        $this->assertStringContainsString('https://example.org/?name=Anna%20Maria&amp;mail=anna%40example.org', $html);
        $this->assertStringContainsString('href="' . s($values['issueurl']) . '"', $html);
        $this->assertStringNotContainsString('%7B', $html);
    }

    /**
     * Lower case percent-encoding is replaced too.
     *
     * @return void
     */
    public function test_replace_lower_case_encoding(): void {
        $html = placeholders::replace_html('<a href="https://example.org/?n=%7bfirstname%7d">x</a>', $this->values());

        $this->assertStringContainsString('?n=Anna%20Maria', $html);
    }

    /**
     * Unknown placeholders and legacy placeholders stay as they are.
     *
     * @return void
     */
    public function test_unknown_placeholders_are_kept(): void {
        $html = placeholders::replace_html('<p>{nosuch} { firstname } {FIRSTNAME} news://firstname/</p>', $this->values());

        $this->assertSame('<p>{nosuch} { firstname } {FIRSTNAME} news://firstname/</p>', $html);
    }

    /**
     * Plain text gets the values unescaped.
     *
     * @return void
     */
    public function test_replace_in_plain_text(): void {
        $values = $this->values(['firstname' => 'Bob & <Co>']);

        $this->assertSame('Hello Bob & <Co>, read: ' . $values['issueurl'], placeholders::replace_text(
            'Hello {firstname}, read: {issueurl}',
            $values
        ));
    }
}
