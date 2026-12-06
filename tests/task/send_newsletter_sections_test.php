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

namespace mod_newsletter\task;

use mod_newsletter\hook\section_types;
use mod_newsletter\local\section\registry;
use mod_newsletter\tests\counting_section_type;
use mod_newsletter\tests\section_testcase;

#[\PHPUnit\Framework\Attributes\CoversClass(send_newsletter::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_newsletter\local\render\issue_renderer::class)]
/**
 * Tests for sending section issues: one rendering per issue, sections per recipient.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \mod_newsletter\task\send_newsletter
 * @covers    \mod_newsletter\local\render\issue_renderer
 */
final class send_newsletter_sections_test extends section_testcase {
    /** @var \stdClass a subscriber living in Graz. */
    private $graz;

    /** @var \phpunit_phpmailer_sink the mail sink. */
    private $sink;

    /**
     * The student of the base class (Wien) and a user from Graz subscribe.
     *
     * @return void
     */
    protected function setUp(): void {
        parent::setUp();
        $this->graz = $this->getDataGenerator()->create_and_enrol($this->course, 'student', [
            'firstname' => 'Gerda', 'lastname' => 'Huber', 'city' => 'Graz',
        ]);
        $this->newsletter->subscribe($this->student->id, true);
        $this->newsletter->subscribe($this->graz->id, true);
        $this->sink = $this->redirectEmails();
    }

    /**
     * Run the send task.
     *
     * @return void
     */
    private function send(): void {
        ob_start();
        try {
            (new send_newsletter())->execute();
        } finally {
            ob_end_clean();
        }
    }

    /**
     * The decoded text and html of the mails sent, by recipient address.
     *
     * @return string[]
     */
    private function mails(): array {
        $mails = [];
        foreach ($this->sink->get_messages() as $message) {
            $decoded = '';
            $parts = preg_split('/\r?\n--[^\r\n]+\r?\n/', $message->body);
            foreach ($parts as $part) {
                $split = preg_split('/\r?\n\r?\n/', $part, 2);
                if (count($split) < 2) {
                    $decoded .= quoted_printable_decode($part);
                    continue;
                }
                [$headers, $content] = $split;
                $decoded .= stripos($headers, 'base64') !== false
                    ? base64_decode($content)
                    : quoted_printable_decode($content);
            }
            $mails[$message->to] = $decoded;
        }
        return $mails;
    }

    /**
     * A published section issue with a header and a footer around the given sections.
     *
     * @param array $sections [type, content, userfilter] per section
     * @param array $issue further issue fields
     * @return \stdClass the issue
     */
    private function issue_with(array $sections, array $issue = []): \stdClass {
        $issue = $this->create_section_issue($issue + ['publishon' => time() - MINSECS, 'title' => 'December issue']);
        $this->create_section($issue->id, 'header', ['title' => 'December news']);
        foreach ($sections as [$type, $content, $userfilter]) {
            $this->create_section($issue->id, $type, $content, ['userfilter' => $userfilter]);
        }
        $this->create_section($issue->id, 'footer', ['text' => 'Example school']);
        return $issue;
    }

    /**
     * Recipients get the sections meant for them, personalised, with their unsubscribe link.
     *
     * @return void
     */
    public function test_sections_per_recipient(): void {
        $this->issue_with([
            ['intro', ['text' => '<p>Hello {firstname}!</p>'], null],
            ['article', ['title' => 'For everybody'], null],
            ['article', ['title' => 'Only for Graz'], self::filter([['pf' => 'city', 'operator' => '=', 'value' => 'Graz']])],
        ]);

        $this->send();
        $mails = $this->mails();

        $this->assertCount(2, $mails);
        $wien = $mails[$this->student->email];
        $graz = $mails[$this->graz->email];

        $this->assertStringContainsString('Hello Anna!', $wien);
        $this->assertStringContainsString('For everybody', $wien);
        $this->assertStringNotContainsString('Only for Graz', $wien);

        $this->assertStringContainsString('Hello Gerda!', $graz);
        $this->assertStringContainsString('Only for Graz', $graz);

        $token = $this->newsletter->get_unsubscribe_token((int) $this->student->id);
        $this->assertStringContainsString($token, $wien);
        $this->assertStringNotContainsString($token, $graz);
        $this->assertStringNotContainsString('{firstname}', $wien . $graz);
    }

    /**
     * Mail clients are not logged in: links to the logo carry the recipient's file token.
     *
     * @return void
     */
    public function test_files_carry_recipient_token(): void {
        $contextid = (int) $this->newsletter->get_context()->id;
        get_file_storage()->create_file_from_string([
            'contextid' => $contextid, 'component' => 'mod_newsletter', 'filearea' => 'logo',
            'itemid' => 0, 'filepath' => '/', 'filename' => 'logo.png',
        ], base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));
        $this->issue_with([['intro', ['text' => '<p>Hello</p>'], null]]);

        $this->send();
        $mails = $this->mails();

        $wien = $mails[$this->student->email];
        $graz = $mails[$this->graz->email];
        $token = get_user_key('core_files', (int) $this->student->id);
        $this->assertStringContainsString("/tokenpluginfile.php/{$token}/{$contextid}/mod_newsletter/logo/", $wien);
        $this->assertStringNotContainsString($token, $graz);
        $this->assertStringNotContainsString('/pluginfile.php/', $wien . $graz);
    }

    /**
     * Recipients get the issue in their language; languages that are not installed fall back.
     *
     * @return void
     */
    public function test_recipient_language(): void {
        global $CFG, $DB;
        // A minimal German language pack; the plugin brings its German strings.
        make_writable_directory($CFG->dataroot . '/lang/de');
        file_put_contents(
            $CFG->dataroot . '/lang/de/langconfig.php',
            "<?php\n\$string['thislanguage'] = 'Deutsch';\n\$string['parentlanguage'] = '';\n"
        );
        get_string_manager()->reset_caches();
        $DB->set_field('user', 'lang', 'de', ['id' => $this->student->id]);
        $DB->set_field('user', 'lang', 'xx', ['id' => $this->graz->id]);
        $this->issue_with([['intro', ['text' => '<p>Hello</p>'], null]]);

        $this->send();
        $mails = $this->mails();

        $this->assertStringContainsString('Abonnement zu k', $mails[$this->student->email]);
        $this->assertStringContainsString('lang="de"', $mails[$this->student->email]);
        $this->assertStringContainsString('Click here to unsubscribe', $mails[$this->graz->email]);
        $this->assertSame('en', current_language());
    }

    /**
     * The issue filter decides who gets the issue at all, the section filter what they see.
     *
     * @return void
     */
    public function test_issue_filter_and_section_filter(): void {
        $this->issue_with(
            [
                ['article', ['title' => 'Graz news'], null],
                ['article', ['title' => 'Only Wien'], self::filter([['pf' => 'city', 'operator' => '=', 'value' => 'Wien']])],
            ],
            ['userfilter' => self::filter([['pf' => 'city', 'operator' => '=', 'value' => 'Graz']])]
        );

        $this->send();
        $mails = $this->mails();

        $this->assertSame([$this->graz->email], array_keys($mails));
        $this->assertStringContainsString('Graz news', $mails[$this->graz->email]);
        $this->assertStringNotContainsString('Only Wien', $mails[$this->graz->email]);
    }

    /**
     * Who would only get header and footer gets no mail at all.
     *
     * @return void
     */
    public function test_recipient_without_content_gets_no_mail(): void {
        global $DB;

        $issue = $this->issue_with([
            ['article', ['title' => 'Only for Graz'], self::filter([['pf' => 'city', 'operator' => '=', 'value' => 'Graz']])],
        ]);

        $this->send();

        $this->assertSame([$this->graz->email], array_keys($this->mails()));
        $this->assertSame(
            1,
            (int) $DB->get_field('newsletter_deliveries', 'delivered', ['issueid' => $issue->id, 'userid' => $this->student->id]),
            'The skipped delivery is processed, so it is not retried on every run.'
        );
        $this->send();
        $this->assertSame(
            NEWSLETTER_DELIVERY_STATUS_DELIVERED,
            (int) $DB->get_field('newsletter_issues', 'delivered', ['id' => $issue->id])
        );
    }

    /**
     * Each section is rendered once per issue, however many recipients there are.
     *
     * @return void
     */
    public function test_sections_render_once(): void {
        $this->redirectHook(section_types::class, function (section_types $hook): void {
            $hook->add_type(new counting_section_type());
        });
        registry::reset();
        for ($i = 0; $i < 3; $i++) {
            $user = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
            $this->newsletter->subscribe($user->id, true);
        }
        $this->issue_with([['local_fixture_counter', [], null]]);
        counting_section_type::$rendercount = 0;

        $this->send();

        $this->assertCount(5, $this->mails());
        $this->assertSame(1, counting_section_type::$rendercount);
    }

    /**
     * The event overview shows the events at the time of sending, not of writing.
     *
     * @return void
     */
    public function test_event_overview_filled_at_send_time(): void {
        $this->setAdminUser();
        $this->issue_with([['events', ['title' => 'Dates', 'source' => 'calendar', 'days' => 30], null]]);
        $this->getDataGenerator()->create_event([
            'name' => 'Added after writing', 'eventtype' => 'course', 'courseid' => $this->course->id,
            'timestart' => time() + 3 * DAYSECS,
        ]);

        $this->send();

        $this->assertStringContainsString('Added after writing', $this->mails()[$this->student->email]);
    }

    /**
     * Subscribers marked as not getting an unsubscribe link do not get one in section issues either.
     *
     * @return void
     */
    public function test_no_unsubscribe_link(): void {
        global $DB;

        $DB->set_field('newsletter_subscriptions', 'nounsublink', 1, ['userid' => $this->graz->id]);
        $this->issue_with([['article', ['title' => 'News'], null]]);

        $this->send();
        $mails = $this->mails();

        $unsubscribe = get_string('unsubscribe_link_text', 'mod_newsletter');
        $this->assertStringContainsString($unsubscribe, $mails[$this->student->email]);
        $this->assertStringNotContainsString($unsubscribe, $mails[$this->graz->email]);
    }

    /**
     * Draft section issues are not sent.
     *
     * @return void
     */
    public function test_draft_is_not_sent(): void {
        $this->issue_with([['article', ['title' => 'News'], null]], ['draft' => 1]);

        $this->send();

        $this->assertSame([], $this->mails());
    }

    /**
     * Legacy html issues are still sent with their news:// placeholders.
     *
     * @return void
     */
    public function test_legacy_issue_still_sent(): void {
        $this->generator()->create_issue([
            'newsletterid' => $this->newsletter->get_instance()->id,
            'htmlcontent' => '<p>Hi news://firstname/, old style</p>',
            'publishon' => time() - MINSECS,
            'delivered' => NEWSLETTER_DELIVERY_STATUS_UNKNOWN,
        ]);

        $this->send();

        $this->assertStringContainsString('Hi Anna, old style', $this->mails()[$this->student->email]);
    }
}
