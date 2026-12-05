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
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle. If not, see <http://www.gnu.org/licenses/>.

/**
 * This file processes bounces
 *
 *
 * @package mod_newsletter
 * @copyright 2015 onwards David Bogner <info@edulabs.org>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace mod_newsletter\bounce;

defined('MOODLE_INTERNAL') || die;

// The class is autoloaded from inside functions (the scheduled task), where $CFG is not in scope otherwise.
global $CFG;
require_once ("$CFG->dirroot/mod/newsletter/lib.php");
require_once ("$CFG->dirroot/mod/newsletter/lib/Handler.php");
require_once ("$CFG->dirroot/mod/newsletter/lib/CwsDebug.php");
use MailBounceHandler\Handler;
use MailBounceHandler\CwsDebug;
use MailBounceHandler\Models\Result;

define ( 'NEWSLETTER_BOUNCE_HARD', 0 );
define ( 'NEWSLETTER_BOUNCE_SOFT', 1 );

class bounceprocessor extends Handler {

    /**
     *
     * @var integer unix timestamp
     */
    protected $timecreated = null;

    /**
     *
     * @var array
     */
    public $bounces = array();

    /**
     *
     * @var array of strings
     */
    public $issues = array();

    /**
     *
     * @var array of issueids
     */
    public $issueids = array();

    /**
     *
     * @var boolean
     */
    public $testrun = false;

    /**
     *
     * @var Result
     */
    public $result = null;

    /**
     * Apply the settings
     *
     * @param \stdClass $conf bounce settings of newsletter
     */
    public function __construct($conf) {
        $cwsDebug = new CwsDebug();
        parent::__construct($cwsDebug);
        $this->setDeleteProcessMode();
        $this->setMaxMessages(2);
        $this->timecreated = time();

        if (isset($conf->host)) {
            $this->setMailboxHost($conf->host);
        }
        if (isset($conf->username)) {
            $this->setMailboxUsername($conf->username);
        }
        if (isset($conf->password)) {
            $this->setMailboxPassword($conf->password);
        }
        if (isset($conf->port)) {
            $this->setMailboxPort($conf->port);
        }
        if (isset($conf->service) AND $conf->service == "pop3") {
            $this->setImapMailboxService(false);
        }
        if (!empty($conf->service_option) && in_array($conf->service_option, ['tls', 'ssl', 'notls'], true)) {
            $this->setMailboxSecurity($conf->service_option);
            if ($conf->service_option !== 'notls') {
                // An encrypted connection is only worth it with a checked certificate.
                $this->setMailboxCertValidate();
            }
        }
        if (isset($conf->debug)) {
            $cwsDebug->setDebugVerbose();
        }
    }

    /**
     * Process mails and show results in the browser does not save or delete anything. just for information This can be used to
     * test the imap/pop3 settings.
     */
    public function testrun() {
        $cwsDebug = new CwsDebug();
        $this->setNeutralProcessMode();
        $cwsDebug->setDebugVerbose();
        $cwsDebug->setEchoMode();
        $this->testrun = true;
        $this->process_bounces();
    }

    /**
     * Write bounces to database the bounce time is used to check if bounce was already processed
     * just in case it was not deleted after it was processed.
     *
     * @throws \coding_exception
     * @throws \dml_exception
     */
    public function process_bounces() {
        global $DB;
        $this->result = $this->processMails();

        $getusersql = 'SELECT MAX(u.id)
				FROM {user} u
				WHERE u.email = ? AND u.id IN (
					SELECT ns.userid
					FROM {newsletter_subscriptions} ns
				)';
        $mails = $this->result->getMails();
        if (!empty($mails)) {
            foreach ($mails as $mail) {
                // Only bounces of mails this site sent count: they quote our Message-ID with its token.
                $sentissues = self::get_sent_issues_from_bounce($mail->getHeader() . "\n" . $mail->getBody());
                $recipients = $mail->getRecipients();
                foreach ($recipients as $recipient) {

                    $userid = $DB->get_field_sql($getusersql, array($recipient->getEmail()));
                    if (!$userid || !isset($sentissues[$userid])) {
                        continue;
                    }
                    $bouncedata = new \stdClass();
                    $bouncedata->timecreated = $this->timecreated;
                    $bouncetype = $recipient->getBounceType();
                    if ($bouncetype == 'blocked' || $bouncetype == 'hard') {
                        $bouncedata->type = NEWSLETTER_BOUNCE_HARD;
                    } else {
                        $bouncedata->type = NEWSLETTER_BOUNCE_SOFT;
                    }
                    $bouncedata->userid = $userid;
                    $bouncedata->statuscode = $recipient->getStatus();
                    // Not used anymore. Same as timecreated. TODO: Remove.
                    $bouncedata->timereceived = $mail->getDate();
                    $bouncedata->issueid = $sentissues[$userid];
                    $this->bounces[] = $bouncedata;
                }
            }
        }
        // A test run only shows what would be recorded.
        if (!empty($this->bounces) && !$this->testrun) {
            foreach ($this->bounces as $bounce) {
                $DB->insert_record('newsletter_bounces', $bounce, false, true);
            }
        }
    }

    /**
     * Find the newsletter mails a bounce refers to, from the Message-IDs it quotes.
     *
     * Only Message-IDs with a valid token count (see newsletter_get_email_message_id()), so a forged
     * bounce cannot be pinned on a subscriber.
     *
     * @param string $content header and body of the bounce mail
     * @return array issue id by recipient user id
     */
    public static function get_sent_issues_from_bounce(string $content): array {
        $sent = [];
        if (!preg_match_all('/<nl-(\d+)-(\d+)-([0-9a-f]{64})@/', $content, $matches, PREG_SET_ORDER)) {
            return $sent;
        }
        foreach ($matches as [, $issueid, $userid, $token]) {
            if (hash_equals(\mod_newsletter\newsletter::get_bounce_token((int) $issueid, (int) $userid), $token)) {
                $sent[(int) $userid] = (int) $issueid;
            }
        }
        return $sent;
    }

    /**
     * Update the health satus of the subscribers. Always take into account the ten last mails sent. If a person receives
     * the newsletter since years and the mailadress changes, the bounce ratio would otherwise also take years in order to
     * blacklist the user. So only consider most recent mails.
     */
    public function update_health() {
        global $DB;
        foreach ($this->bounces as $bounce) {

            $bounceratio = $this->calculate_bounceratio($bounce->userid);
            switch ($bounceratio) {
                case $bounceratio > 0.3:
                    $health = NEWSLETTER_SUBSCRIBER_STATUS_BLACKLISTED;
                    break;
                case $bounceratio >= 0.2:
                    $health = NEWSLETTER_SUBSCRIBER_STATUS_PROBLEMATIC;
                    break;
                case $bounceratio < 0.2:
                    $health = NEWSLETTER_SUBSCRIBER_STATUS_OK;
                    break;
                default:
                    $health = NEWSLETTER_SUBSCRIBER_STATUS_OK;
            }

            $subscriptions = $DB->get_records_select('newsletter_subscriptions',
                'userid = :userid AND ( health = :ok OR health = :problematic )',
                array('userid' => $bounce->userid, 'ok' => NEWSLETTER_SUBSCRIBER_STATUS_OK,
                    'problematic' => NEWSLETTER_SUBSCRIBER_STATUS_PROBLEMATIC));
            foreach ($subscriptions as $subcription) {
                if ($subcription->health != $health) {
                    $DB->set_field('newsletter_subscriptions', 'health', $health,
                        array('id' => $subcription->id));
                }
            }
        }
    }

    /**
     * Calculate the bounceratio for a user by providing the userid
     *
     * @param int $userid
     * @return float|int
     */
    public static function calculate_bounceratio($userid) {
        global $DB;
        // Number of latest newsletters to take into account.
        $newsletternumber = 15;
        // Go one year back for the bounces.
        $since = time() - 31556926;
        $bounces = $DB->count_records_select('newsletter_bounces', 'userid = :userid AND timecreated > :since',
            array('userid' => $userid, 'since' => $since));
        $hardbounces = $DB->count_records_select('newsletter_bounces',
            'userid = :userid AND type = :hardbounces AND timecreated > :since',
            array('userid' => $userid, 'hardbounces' => NEWSLETTER_BOUNCE_HARD, 'since' => $since));
        $sent = $DB->count_records_select('newsletter_deliveries', ' userid = :userid AND deliverytime > :since',
            array('userid' => $userid, 'since' => $since));
        // Start with $newsletternumber to have a bounce ratio for the first mails sent under the delete threshold.
        if ($sent < $newsletternumber) {
            $sent = $newsletternumber;
        } else if ($sent > 2 * $newsletternumber) {
            $sent = 2 * $newsletternumber;
        }

        if ($bounces > 0) {
            // Hardbounces have more weight in calculation of bounce ratio. So adding to all bounces the hardbounces again.
            $bounceratio = ($hardbounces + $bounces) / $sent;
        } else {
            $bounceratio = 0;
        }
        return $bounceratio;
    }
}
