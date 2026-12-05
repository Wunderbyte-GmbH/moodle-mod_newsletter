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
 * Send newsletters to recipients and monitor the process.
 *
 * @package   mod_newsletter
 * @category  task
 * @copyright 2018 David Bogner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_newsletter\task;

use core_user;
use mod_newsletter\cron_helper;
use html_writer;
use mod_newsletter\issue_form;
use mod_newsletter\issue_parser;
use mod_newsletter\local\render\issue_renderer;
use mod_newsletter\local\mail_files;
use stdClass;
use mod_newsletter\newsletter;
use moodle_url;

/**
 * Scheduled task that delivers the pending newsletter issues.
 *
 * @package   mod_newsletter
 * @copyright 2018 David Bogner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_newsletter extends \core\task\scheduled_task {
    /**
     * Name of the task as shown in the admin screens.
     *
     * @return string
     */
    public function get_name() {
        return get_string('send_newsletter', 'mod_newsletter');
    }

    /**
     * Deliver the issues that are due.
     *
     * @return void
     */
    public function execute() {
        global $DB, $CFG;

        require_once($CFG->dirroot . '/mod/newsletter/lib.php');

        $config = get_config('mod_newsletter');

        $debugoutput = $config->debug;
        if ($debugoutput) {
            mtrace("\n");
        }

        // Deletion of unconfirmed guest signup accounts used to live here. It ran every minute, hard-deleted
        // rows straight out of {user} and caught every unconfirmed subscriber rather than only the accounts
        // this module created. It now lives in \mod_newsletter\task\delete_unconfirmed_subscribers.

        cron_helper::lock();

        $unsublinks = [];
        if ($debugoutput) {
            mtrace("Starting scheduled task: Send newsletter...\n");
            mtrace("Collecting data...\n");
        }

        // We add this variable and just count down to 0.
        $sendinglimit = 50;
        if (isset($config->sendinglimit)) {
            $sendinglimit = $config->sendinglimit;
        }

        $nounsublink = []; // Store userids that don't receive unsublinks in an array.
        $issues = $DB->get_records(
            'newsletter_issues',
            ['delivered' => NEWSLETTER_DELIVERY_STATUS_UNKNOWN]
        );
        foreach ($issues as $issue) {
            if (
                empty($issue->draft) && $issue->publishon <= time() && !$DB->record_exists(
                    'newsletter_deliveries',
                    ['issueid' => $issue->id]
                )
            ) {
                // Populate the deliveries table.
                $recipients = newsletter_get_all_valid_recipients($issue->newsletterid, $issue->userfilter);
                $subscriptionobjects = [];
                foreach ($recipients as $recipient) {
                    $sub = new stdClass();
                    $sub->userid = $recipient->userid;
                    $sub->issueid = $issue->id;
                    $sub->newsletterid = $issue->newsletterid;
                    $sub->deliverytime = 0;
                    $sub->delivered = 0;
                    $subscriptionobjects[] = $sub;
                    if ($recipient->nounsublink) {
                        // Who doesn't receive unsublink per issue.
                        $nounsublink[$issue->id][] = $recipient->userid;
                    }
                }
                $DB->insert_records('newsletter_deliveries', $subscriptionobjects);
                $data = new stdClass();
                $data->id = $issue->id;
                $data->timemodified = time();
                $data->delivered = NEWSLETTER_DELIVERY_STATUS_INPROGRESS;
                $DB->update_record('newsletter_issues', $data);
            }
        }

        if ($debugoutput) {
            mtrace("Data collection complete. Delivering...");
        }

        $issuestodeliver = $DB->get_records(
            'newsletter_issues',
            ['delivered' => NEWSLETTER_DELIVERY_STATUS_INPROGRESS],
            null,
            'id, newsletterid'
        );
        foreach ($issuestodeliver as $issueid => $issue) {
            $urlinfo = parse_url($CFG->wwwroot);
            $hostname = $urlinfo['host'];
            $newsletter = newsletter::get_newsletter_by_instance($issue->newsletterid);
            $issue = $newsletter->get_issue($issue->id);
            if (($issue->format ?? newsletter::FORMAT_HTML) === newsletter::FORMAT_SECTIONS) {
                $sendinglimit = $this->send_section_issue($newsletter, $issue, $hostname, $sendinglimit, (bool) $debugoutput);
                if ($sendinglimit <= 0) {
                    break;
                }
                continue;
            }
            $issue->htmlcontent = newsletter::clean_issue_html($issue->htmlcontent);

            if ($newsletter->get_instance()->subscriptionmode != NEWSLETTER_SUBSCRIPTION_MODE_FORCED) {
                $url = new moodle_url(
                    '/mod/newsletter/subscribe.php',
                    ['id' => $newsletter->get_course_module()->id]
                );
                $unsublinks[$newsletter->get_instance()->id] = $url;
            }
            if ($debugoutput) {
                mtrace(
                    "Processing newsletter (id = {$issue->newsletterid}), issue \"{$issue->title}\" (id = {$issue->id})..."
                );
            }
            $fs = get_file_storage();
            $files = $fs->get_area_files(
                $newsletter->get_context()->id,
                'mod_newsletter',
                NEWSLETTER_FILE_AREA_ATTACHMENT,
                $issue->id,
                "",
                false
            );
            // Empty strings, not null: email_to_user() requires strings from Moodle 5.3 on.
            $attachment = '';
            $fname = '';
            if (!empty($files)) {
                foreach ($files as $file) {
                    $attachment = $file->copy_content_to_temp();
                    $fname = $file->get_filename();
                }
            }
            // The link carries a per user and newsletter token, see newsletter::get_unsubscribe_token().
            if (isset($unsublinks[$newsletter->get_instance()->id])) {
                $url = $unsublinks[$newsletter->get_instance()->id];
                $url->param(NEWSLETTER_PARAM_USER, 'replacewithuserid');
                $url->param(NEWSLETTER_PARAM_HASH, 'replacewithsecret');
                // The id in the html elements are used to better remove them later when no
                // unsubscription link should be sent.
                $issue->htmlcontent .= html_writer::start_div(
                    '',
                    ['id' => 'unsubscriptionlink']
                );
                $issue->htmlcontent .= html_writer::empty_tag('hr');
                $issue->htmlcontent .= html_writer::link(
                    $url,
                    get_string('unsubscribe_link_text', 'mod_newsletter')
                );
                $issue->htmlcontent .= html_writer::end_div();
            }

            // Generate table of content.
            $parsedhtml = new issue_parser($issue, true);
            $issue->htmlcontent = $parsedhtml->get_parsed_html();

            $issue->htmlcontent = file_rewrite_pluginfile_urls(
                $issue->htmlcontent,
                'pluginfile.php',
                $newsletter->get_context()->id,
                'mod_newsletter',
                NEWSLETTER_FILE_AREA_ISSUE,
                $issue->id,
                issue_form::editor_options($newsletter->get_context(), $issue->id)
            );
            $plaintexttmp = format_text_email($issue->htmlcontent, FORMAT_HTML);
            $htmltmp = $newsletter->inline_css($issue->htmlcontent, $issue->stylesheetid);
            $deliveries = $DB->get_records(
                'newsletter_deliveries',
                ['issueid' => $issueid, 'delivered' => 0]
            );

            // Configure the $userfrom. All mails are sent from the support user (but as return path for
            // bounce processing, the address in the newsletter admin settings is used.
            $userfrom = core_user::get_support_user();

            if (empty($deliveries)) {
                $data = new stdClass();
                $data->id = $issueid;
                $data->timemodified = time();
                $data->delivered = NEWSLETTER_DELIVERY_STATUS_DELIVERED;
                $DB->update_record('newsletter_issues', $data);
                continue;
            }
            foreach ($deliveries as $deliveryid => $delivery) {
                $recipient = $DB->get_record('user', ['id' => $delivery->userid]);
                if ($debugoutput) {
                    mtrace("Sending message to {$recipient->email}... ");
                }

                // Make this explicit, $htmltmp and $plaintmp need to remain unchanged.
                $htmluser = $htmltmp;
                $plaintextuser = $plaintexttmp;

                // Remove unsub link.
                if (
                    isset($nounsublink[$issueid]) && in_array(
                        $delivery->userid,
                        $nounsublink[$issueid]
                    )
                ) {
                    if ($debugoutput) {
                        mtrace("Sending no unsublink to {$recipient->email} for {$issueid}");
                    }
                    // Find unsub link.
                    $doc = new \DOMDocument();
                    $doc->loadHTML($htmluser, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
                    $unsublink = $doc->getElementById('unsubscriptionlink');
                    $unsublink->parentNode->removeChild($unsublink);
                    $htmluser = $doc->saveHTML();
                    $unsubpattern = '/' . get_string('unsubscribe_link_text', 'mod_newsletter') . '(.+)replacewithsecret]/s';
                    $plaintextuser = preg_replace($unsubpattern, '', $plaintextuser);
                }

                // Replace user specific data here.
                $toreplace = [];
                $replacement = [];

                $tags = $parsedhtml->get_supported_tags();
                foreach ($tags as $name) {
                    $toreplace[$name] = "news://" . $name . "/";
                    if ($name == 'lastname' || $name == 'firstname') {
                        $replacement[$name] = $recipient->$name;
                    } else if ($name == 'fullname') {
                        $replacement[$name] = fullname($recipient);
                    } else {
                        $replacement[$name] = '';
                    }
                }
                // Replace userid in unsubscribe link.
                $toreplace['replacewithuserid'] = 'replacewithuserid';
                $replacement['replacewithuserid'] = $delivery->userid;

                // Unsubscribe link.
                $toreplace['replacewithsecret'] = 'replacewithsecret';
                $replacement['replacewithsecret'] = $newsletter->get_unsubscribe_token((int) $recipient->id);

                $plaintextuser = str_replace($toreplace, $replacement, $plaintextuser);
                $htmluser = str_replace($toreplace, $replacement, $htmluser);
                $contextid = (int) $newsletter->get_context()->id;
                $plaintextuser = mail_files::add_token($plaintextuser, $contextid, (int) $recipient->id);
                $htmluser = mail_files::add_token($htmluser, $contextid, (int) $recipient->id);

                $userfrom->customheaders = $this->get_mail_headers($newsletter, $issue, $recipient, $hostname);
                $result = email_to_user(
                    $recipient,
                    $userfrom,
                    $issue->title,
                    $plaintextuser,
                    $htmluser,
                    $attachment,
                    $fname
                );
                if ($debugoutput) {
                    echo ($result ? "OK" : "FAILED") . "!\n";
                }
                $DB->set_field('newsletter_deliveries', 'deliverytime', time(), ['id' => $deliveryid]);
                $DB->set_field('newsletter_deliveries', 'delivered', 1, ['id' => $deliveryid]);
                $sql = "UPDATE {newsletter_subscriptions} SET sentnewsletters = sentnewsletters + 1
                    WHERE newsletterid = :newsletterid AND userid = :userid ";
                $params = ['newsletterid' => $issue->newsletterid,
                    'userid' => $delivery->userid];
                $DB->execute($sql, $params);
                if (
                    !$DB->record_exists(
                        'newsletter_deliveries',
                        ['issueid' => $issue->id, 'delivered' => 0]
                    )
                ) {
                    $data = new stdClass();
                    $data->id = $issueid;
                    $data->timemodified = time();
                    $data->delivered = NEWSLETTER_DELIVERY_STATUS_DELIVERED;
                    $DB->update_record('newsletter_issues', $data);
                }

                // Count how many mails we sent here.
                $sendinglimit--;
                if ($sendinglimit <= 0) {
                    break 2; // Break delivery and issues loops.
                }
            }
        }

        if ($debugoutput) {
            mtrace("Delivery complete. Updating database...\n");
        }
        if ($debugoutput) {
            mtrace("Database update complete. Cleaning up...\n");
        }
        cron_helper::unlock();
    }

    /**
     * Headers that make newsletter mails easier to track.
     *
     * @param newsletter $newsletter the newsletter
     * @param stdClass $issue the issue
     * @param stdClass $recipient the recipient
     * @param string $hostname the site host
     * @return string[]
     */
    private function get_mail_headers(newsletter $newsletter, stdClass $issue, stdClass $recipient, string $hostname): array {
        global $CFG;
        return [
            'Precedence: Bulk',
            'List-Id: "' . $newsletter->get_instance()->name . '" <newsletter' .
                $newsletter->get_course_module()->instance . '@' . $hostname . '>',
            'List-Help: ' . $CFG->wwwroot . '/mod/newsletter/view.php?id=' . $newsletter->get_context()->instanceid,
            'Message-ID: ' . newsletter_get_email_message_id($issue->id, $recipient->id, $hostname),
            'X-Course-Id: ' . $newsletter->get_instance()->course,
            'X-Course-Name: ' . format_string($newsletter->get_course()->fullname, true),
        ];
    }

    /**
     * Deliver a section issue to its pending recipients.
     *
     * Every section is rendered once; each recipient gets the sections of their audience, their
     * placeholders and unsubscribe link. Recipients without any content section get no mail.
     *
     * @param newsletter $newsletter the newsletter
     * @param stdClass $issue the issue
     * @param string $hostname the site host
     * @param int $sendinglimit how many mails may still be sent in this run
     * @param bool $debugoutput whether to report progress
     * @return int how many mails may still be sent
     */
    private function send_section_issue(
        newsletter $newsletter,
        stdClass $issue,
        string $hostname,
        int $sendinglimit,
        bool $debugoutput
    ): int {
        global $DB;

        $deliveries = $DB->get_records(
            'newsletter_deliveries',
            ['issueid' => $issue->id, 'delivered' => 0],
            'id',
            '*',
            0,
            $sendinglimit
        );
        if ($deliveries) {
            $attachment = '';
            $fname = '';
            $files = get_file_storage()->get_area_files(
                $newsletter->get_context()->id,
                'mod_newsletter',
                NEWSLETTER_FILE_AREA_ATTACHMENT,
                $issue->id,
                'id',
                false
            );
            if ($file = reset($files)) {
                $attachment = $file->copy_content_to_temp();
                $fname = $file->get_filename();
            }
            $nounsublink = $DB->get_records_menu(
                'newsletter_subscriptions',
                ['newsletterid' => $issue->newsletterid, 'nounsublink' => 1],
                '',
                'userid, nounsublink'
            );
            $renderer = new issue_renderer($newsletter, $issue);
            $renderer->prime_audiences(array_column($deliveries, 'userid'));
            $userfrom = core_user::get_support_user();

            foreach ($deliveries as $delivery) {
                $recipient = $DB->get_record('user', ['id' => $delivery->userid, 'deleted' => 0]);
                $rendered = $recipient ? $renderer->render($recipient, !isset($nounsublink[$recipient->id])) : null;
                if ($rendered) {
                    $contextid = (int) $newsletter->get_context()->id;
                    $userfrom->customheaders = $this->get_mail_headers($newsletter, $issue, $recipient, $hostname);
                    $result = email_to_user(
                        $recipient,
                        $userfrom,
                        $issue->title,
                        mail_files::add_token($rendered->text, $contextid, (int) $recipient->id),
                        mail_files::add_token($rendered->html, $contextid, (int) $recipient->id),
                        $attachment,
                        $fname
                    );
                    if ($debugoutput) {
                        mtrace("Sending message to {$recipient->email}... " . ($result ? 'OK' : 'FAILED'));
                    }
                    $DB->execute(
                        "UPDATE {newsletter_subscriptions} SET sentnewsletters = sentnewsletters + 1
                          WHERE newsletterid = :newsletterid AND userid = :userid",
                        ['newsletterid' => $issue->newsletterid, 'userid' => $delivery->userid]
                    );
                    $sendinglimit--;
                } else if ($debugoutput) {
                    mtrace("No section of issue {$issue->id} is meant for user {$delivery->userid}: no mail sent.");
                }
                $DB->update_record('newsletter_deliveries', (object) [
                    'id' => $delivery->id, 'delivered' => 1, 'deliverytime' => time(),
                ]);
                if ($sendinglimit <= 0) {
                    break;
                }
            }
        }

        if (!$DB->record_exists('newsletter_deliveries', ['issueid' => $issue->id, 'delivered' => 0])) {
            $DB->update_record('newsletter_issues', (object) [
                'id' => $issue->id, 'delivered' => NEWSLETTER_DELIVERY_STATUS_DELIVERED, 'timemodified' => time(),
            ]);
        }
        return $sendinglimit;
    }
}
