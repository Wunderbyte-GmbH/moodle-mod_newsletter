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
 * Tests for the issue user filter.
 *
 * @package   mod_newsletter
 * @category  test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_newsletter;

#[\PHPUnit\Framework\Attributes\CoversClass(\mod_newsletter\userfilter::class)]
/**
 * Tests that stored filters are validated before they reach SQL, and are applied consistently.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \mod_newsletter\userfilter
 */
final class userfilter_test extends \advanced_testcase {
    /** @var newsletter the newsletter. */
    private $newsletter;

    /** @var \stdClass subscriber living in Graz. */
    private $graz;

    /** @var \stdClass subscriber living in Wien. */
    private $wien;

    /**
     * A newsletter with two subscribers in different cities.
     *
     * @return void
     */
    protected function setUp(): void {
        global $CFG;

        parent::setUp();
        require_once($CFG->dirroot . '/mod/newsletter/lib.php');
        require_once($CFG->dirroot . '/user/profile/lib.php');
        $this->resetAfterTest();
        // Newsletter objects are cached per context id, which the test database reuses.
        \mod_newsletter_instance_store::unregister();

        $course = $this->getDataGenerator()->create_course();
        $module = $this->getDataGenerator()->create_module('newsletter', ['course' => $course->id]);
        $this->newsletter = newsletter::get_newsletter_by_instance($module->id);
        $this->getDataGenerator()->create_custom_profile_field([
            'datatype' => 'text', 'shortname' => 'team', 'name' => 'Team',
        ]);
        $this->graz = $this->getDataGenerator()->create_and_enrol($course, 'student', [
            'city' => 'Graz', 'profile_field_team' => 'red',
        ]);
        $this->wien = $this->getDataGenerator()->create_and_enrol($course, 'student', [
            'city' => 'Wien', 'profile_field_team' => 'blue',
        ]);
        $this->newsletter->subscribe($this->graz->id, true);
        $this->newsletter->subscribe($this->wien->id, true);
    }

    /**
     * Encode filter conditions the way the issue form stores them.
     *
     * @param array $conditions the conditions
     * @return string
     */
    private static function filter(array $conditions): string {
        return json_encode($conditions);
    }

    /**
     * Only conditions on allowed fields with known operators survive.
     *
     * @return void
     */
    public function test_get_valid_filters(): void {
        $stored = self::filter([
            ['pf' => 'id AND (SELECT 1)=1 AND u.id', 'operator' => '=', 'value' => '1'],
            ['pf' => 'secret', 'operator' => '~', 'value' => 'a', 'addcondition' => 'AND'],
            ['pf' => 'city', 'operator' => '; DROP', 'value' => 'x', 'addcondition' => 'AND'],
            ['cpf' => 'nosuchfield', 'operator' => '=', 'value' => 'x', 'addcondition' => 'AND'],
            ['pf' => 'city', 'operator' => '=', 'value' => 'Graz', 'addcondition' => 'XOR'],
            ['cpf' => 'team', 'operator' => '=', 'value' => 'red', 'addcondition' => 'AND'],
        ]);

        $filters = userfilter::get_valid_filters($stored);

        $this->assertCount(2, $filters);
        $this->assertSame('city', $filters[0]->pf);
        $this->assertNull($filters[0]->addcondition);
        $this->assertSame('team', $filters[1]->cpf);
        $this->assertSame('AND', $filters[1]->addcondition);

        $this->assertSame([], userfilter::get_valid_filters('not json'));
        $this->assertSame([], userfilter::get_valid_filters('{"pf":"city"}'));
        $this->assertSame('', userfilter::clean_json(self::filter([['pf' => 'password', 'operator' => '=', 'value' => 'x']])));
        $this->assertNotContains('secret', userfilter::get_allowed_user_fields());
        $this->assertContains('city', userfilter::get_allowed_user_fields());
    }

    /**
     * An injected field name is dropped instead of reaching the recipients query.
     *
     * @return void
     */
    public function test_injected_field_does_not_reach_sql(): void {
        $stored = self::filter([
            // Unchecked, this becomes "u.id > 0 AND 1 = 0 AND u.id > :p" and matches nobody.
            ['pf' => 'id > 0 AND 1 = 0 AND u.id', 'operator' => '>', 'value' => '0'],
        ]);

        $recipients = newsletter_get_all_valid_recipients($this->newsletter->get_instance()->id, $stored);

        $this->assertCount(2, $recipients);
    }

    /**
     * Standard and custom profile field filters select the right recipients.
     *
     * @return void
     */
    public function test_recipients_are_filtered(): void {
        $id = $this->newsletter->get_instance()->id;

        $recipients = newsletter_get_all_valid_recipients($id, self::filter([
            ['pf' => 'city', 'operator' => '=', 'value' => 'Graz'],
        ]));
        $this->assertSame([$this->graz->id], array_values(array_column($recipients, 'userid')));

        $recipients = newsletter_get_all_valid_recipients($id, self::filter([
            ['cpf' => 'team', 'operator' => '=', 'value' => 'blue'],
        ]));
        $this->assertSame([$this->wien->id], array_values(array_column($recipients, 'userid')));
    }

    /**
     * A filter on a standard user field hides the issue from users who do not match.
     *
     * @return void
     */
    public function test_user_can_see_this_issue(): void {
        $issue = (object) [
            'newsletterid' => $this->newsletter->get_instance()->id,
            'userfilter' => self::filter([['pf' => 'city', 'operator' => '=', 'value' => 'Graz']]),
        ];

        $this->setUser($this->graz);
        $this->assertTrue(userfilter::user_can_see_this_issue($issue));
        $this->setUser($this->wien);
        $this->assertFalse(userfilter::user_can_see_this_issue($issue));
    }
}
