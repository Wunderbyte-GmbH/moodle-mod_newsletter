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
 * Subscribe and unsubscribe script for the newsletter module.
 *
 * @package    mod_newsletter
 * @copyright  2013 Ivan Sakic <ivan.sakic3@gmail.com>
 * @copyright  2015 onwards David Bogner <info@edulabs.org>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Unsubscribe links are followed from e-mails, so this page must stay reachable to logged-out visitors.
// The user to unsubscribe comes from the link and is only acted on with a valid token for that user
// and newsletter. Everything else is handled by view.php, which requires a login.
// phpcs:ignore moodle.Files.RequireLogin.Missing
require_once(dirname(__FILE__, 3) . '/config.php');
require_once(__DIR__ . '/lib.php');
$id = required_param(NEWSLETTER_PARAM_ID, PARAM_INT);
$userid = optional_param(NEWSLETTER_PARAM_USER, 0, PARAM_INT);
$confirm = optional_param(NEWSLETTER_PARAM_CONFIRM, NEWSLETTER_CONFIRM_UNKNOWN, PARAM_INT);
$secret = optional_param(NEWSLETTER_PARAM_HASH, '', PARAM_ALPHANUM);

$url = new moodle_url('/mod/newsletter/subscribe.php', ['id' => $id]);
$PAGE->set_url($url);
$coursemodule = get_coursemodule_from_id('newsletter', $id, 0, false, MUST_EXIST);
$PAGE->set_context(context_system::instance()); // No login required.

$newsletter = mod_newsletter\newsletter::get_newsletter_by_course_module($id);
$viewurl = new moodle_url('/mod/newsletter/view.php', ['id' => $id]);

$user = null;
if ($userid && $newsletter->is_valid_unsubscribe_token($userid, $secret)) {
    $user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0]);
}

if (!$user || !$newsletter->is_subscribed($user->id)) {
    if ($userid && $secret !== '' && !$user) {
        echo $OUTPUT->header();
        echo $OUTPUT->notification(get_string('unsubscribe_invalidlink', 'mod_newsletter'), 'error');
        echo $OUTPUT->continue_button($viewurl);
        echo $OUTPUT->footer();
        die();
    }
    // Subscribing, and anything without a valid unsubscribe link, needs a login: view.php handles it.
    redirect($viewurl);
}

if ($confirm == NEWSLETTER_CONFIRM_UNKNOWN) {
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        get_string(
            'unsubscribe_question',
            'newsletter',
            ['name' => format_string($newsletter->get_instance()->name), 'email' => s($user->email)]
        ),
        new moodle_url(
            $url,
            [
                NEWSLETTER_PARAM_USER => $user->id,
                NEWSLETTER_PARAM_HASH => $secret,
                NEWSLETTER_PARAM_CONFIRM => NEWSLETTER_CONFIRM_YES,
            ]
        ),
        $viewurl
    );
    echo $OUTPUT->footer();
} else if ($confirm == NEWSLETTER_CONFIRM_YES) {
    $subscriptionid = $newsletter->get_subid($user->id);
    $newsletter->unsubscribe($subscriptionid);
    // Send mail to user just to be sure.
    $a = new stdClass();
    $a->firstname = $user->firstname;
    $a->lastname = $user->lastname;
    $a->newsletterurl = $newsletter->get_subsribe_url()->out();
    $a->newslettertitle = $newsletter->get_instance()->name;
    $unsubsubj = get_string('unsubscribe_mail_subj', 'newsletter');
    $unsubtext = get_string('unsubscribe_mail_text', 'newsletter', $a);
    email_to_user(
        $user,
        core_user::get_support_user(),
        $unsubsubj,
        html_to_text($unsubtext),
        $unsubtext,
        '',
        '',
        false
    );
    echo $OUTPUT->header();
    $stringparams = ['name' => format_string($newsletter->get_instance()->name), 'email' => s($user->email)];
    echo $OUTPUT->box(
        get_string('unsubscription_succesful', 'newsletter', $stringparams),
        'mdl-align'
    );
    echo $OUTPUT->continue_button($viewurl);
    echo $OUTPUT->footer();
} else {
    redirect($viewurl);
}
