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
 * Privacy provider implementation for mod_newsletter.
 *
 * @package mod_newsletter
 * @copyright 2018 Michael Pollak <moodle@michaelpollak.org>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_newsletter\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\helper;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy API implementation for the newsletter module.
 *
 * Personal data: the user's subscriptions, the deliveries of issues to them and the bounces of those
 * mails, plus the user as the one who subscribed or unsubscribed somebody else.
 *
 * @package    mod_newsletter
 * @copyright  2018 onwards David Bogner <info@edulabs.org>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    // This plugin stores personal data.
    \core_privacy\local\metadata\provider,

    // This plugin can tell which users have data in a context.
    \core_privacy\local\request\core_userlist_provider,

    // This plugin is a core_user_data_provider.
    \core_privacy\local\request\plugin\provider {
    /**
     * Return the fields which contain personal data.
     *
     * @param collection $collection a reference to the collection to use to store the metadata.
     * @return collection the updated collection of metadata items.
     */
    public static function get_metadata(collection $collection): collection {

        $collection->add_database_table(
            'newsletter_subscriptions',
            [
                'userid' => 'privacy:metadata:newsletter_subscriptions:userid',
                'newsletterid' => 'privacy:metadata:newsletter_subscriptions:newsletterid',
                'health' => 'privacy:metadata:newsletter_subscriptions:health',
                'timesubscribed' => 'privacy:metadata:newsletter_subscriptions:timesubscribed',
                'timestatuschanged' => 'privacy:metadata:newsletter_subscriptions:timestatuschanged',
                'subscriberid' => 'privacy:metadata:newsletter_subscriptions:subscriberid',
                'unsubscriberid' => 'privacy:metadata:newsletter_subscriptions:unsubscriberid',
                'sentnewsletters' => 'privacy:metadata:newsletter_subscriptions:sentnewsletters',
                'nounsublink' => 'privacy:metadata:newsletter_subscriptions:nounsublink',
                'guestsignup' => 'privacy:metadata:newsletter_subscriptions:guestsignup',
            ],
            'privacy:metadata:newsletter_subscriptions'
        );
        $collection->add_database_table(
            'newsletter_bounces',
            [
                'userid' => 'privacy:metadata:newsletter_bounces:userid',
                'issueid' => 'privacy:metadata:newsletter_bounces:issueid',
                'statuscode' => 'privacy:metadata:newsletter_bounces:statuscode',
                'timecreated' => 'privacy:metadata:newsletter_bounces:timecreated',
                'type' => 'privacy:metadata:newsletter_bounces:type',
                'timereceived' => 'privacy:metadata:newsletter_bounces:timereceived',
            ],
            'privacy:metadata:newsletter_bounces'
        );
        $collection->add_database_table(
            'newsletter_deliveries',
            [
                'userid' => 'privacy:metadata:newsletter_deliveries:userid',
                'issueid' => 'privacy:metadata:newsletter_deliveries:issueid',
                'newsletterid' => 'privacy:metadata:newsletter_deliveries:newsletterid',
                'delivered' => 'privacy:metadata:newsletter_deliveries:delivered',
                'deliverytime' => 'privacy:metadata:newsletter_deliveries:deliverytime',
            ],
            'privacy:metadata:newsletter_deliveries'
        );
        $collection->add_database_table(
            'newsletter_sections',
            [
                'authorid' => 'privacy:metadata:newsletter_sections:authorid',
                'usermodified' => 'privacy:metadata:newsletter_sections:usermodified',
                'data' => 'privacy:metadata:newsletter_sections:data',
                'timemodified' => 'privacy:metadata:newsletter_sections:timemodified',
            ],
            'privacy:metadata:newsletter_sections'
        );

        return $collection;
    }

    /**
     * SQL selecting, per data source, the newsletter instance and the user the data belongs to.
     *
     * @return string[] each query has the columns newsletterid and userid
     */
    private static function user_data_sources(): array {
        return [
            'SELECT newsletterid, userid FROM {newsletter_subscriptions}',
            'SELECT newsletterid, subscriberid AS userid FROM {newsletter_subscriptions} WHERE subscriberid > 0',
            'SELECT newsletterid, unsubscriberid AS userid FROM {newsletter_subscriptions} WHERE unsubscriberid > 0',
            'SELECT newsletterid, userid FROM {newsletter_deliveries}',
            'SELECT i.newsletterid, b.userid FROM {newsletter_bounces} b JOIN {newsletter_issues} i ON i.id = b.issueid',
            'SELECT newsletterid, authorid AS userid FROM {newsletter_sections} WHERE authorid > 0',
            'SELECT newsletterid, usermodified AS userid FROM {newsletter_sections} WHERE usermodified > 0',
        ];
    }

    /**
     * Get the list of contexts that contain user information for the specified user.
     *
     * @param int $userid the userid.
     * @return contextlist the list of contexts containing user info for the user.
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        foreach (self::user_data_sources() as $source) {
            $sql = "SELECT c.id
                      FROM {context} c
                      JOIN {course_modules} cm ON cm.id = c.instanceid AND c.contextlevel = :contextlevel
                      JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                      JOIN ($source) d ON d.newsletterid = cm.instance
                     WHERE d.userid = :userid";
            $contextlist->add_from_sql($sql, [
                'modname' => 'newsletter', 'contextlevel' => CONTEXT_MODULE, 'userid' => $userid,
            ]);
        }
        return $contextlist;
    }

    /**
     * Get the list of users who have data within a context.
     *
     * @param userlist $userlist the userlist containing the list of users who have data in this context.
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }
        $cm = get_coursemodule_from_id('newsletter', $context->instanceid);
        if (!$cm) {
            return;
        }
        foreach (self::user_data_sources() as $source) {
            $userlist->add_from_sql('userid', "SELECT d.userid FROM ($source) d WHERE d.newsletterid = :newsletterid", [
                'newsletterid' => $cm->instance,
            ]);
        }
    }

    /**
     * Export personal data for the given approved_contextlist. User and context information is contained within the contextlist.
     *
     * @param approved_contextlist $contextlist a list of contexts approved for export.
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        $user = $contextlist->get_user();
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_module) {
                continue;
            }
            $cm = get_coursemodule_from_id('newsletter', $context->instanceid);
            if (!$cm) {
                continue;
            }
            $data = [];

            $subscription = $DB->get_record('newsletter_subscriptions', [
                'newsletterid' => $cm->instance, 'userid' => $user->id,
            ]);
            if ($subscription) {
                $data['subscription'] = [
                    'health' => $subscription->health,
                    'timesubscribed' => transform::datetime($subscription->timesubscribed),
                    'timestatuschanged' => transform::datetime($subscription->timestatuschanged),
                    'sentnewsletters' => $subscription->sentnewsletters,
                    'nounsublink' => transform::yesno($subscription->nounsublink),
                    'guestsignup' => transform::yesno($subscription->guestsignup),
                    'subscribedbyyou' => transform::yesno($subscription->subscriberid == $user->id),
                    'unsubscribedbyyou' => transform::yesno($subscription->unsubscriberid == $user->id),
                ];
            }

            $deliveries = $DB->get_records_sql(
                "SELECT d.id, i.title, d.delivered, d.deliverytime
                   FROM {newsletter_deliveries} d
              LEFT JOIN {newsletter_issues} i ON i.id = d.issueid
                  WHERE d.newsletterid = :newsletterid AND d.userid = :userid
               ORDER BY d.id",
                ['newsletterid' => $cm->instance, 'userid' => $user->id]
            );
            foreach ($deliveries as $delivery) {
                $data['deliveries'][] = [
                    'issue' => format_string($delivery->title ?? ''),
                    'delivered' => transform::yesno($delivery->delivered),
                    'deliverytime' => $delivery->deliverytime ? transform::datetime($delivery->deliverytime) : '',
                ];
            }

            $bounces = $DB->get_records_sql(
                "SELECT b.id, i.title, b.statuscode, b.type, b.timecreated
                   FROM {newsletter_bounces} b
                   JOIN {newsletter_issues} i ON i.id = b.issueid
                  WHERE i.newsletterid = :newsletterid AND b.userid = :userid
               ORDER BY b.id",
                ['newsletterid' => $cm->instance, 'userid' => $user->id]
            );
            foreach ($bounces as $bounce) {
                $data['bounces'][] = [
                    'issue' => format_string($bounce->title),
                    'statuscode' => $bounce->statuscode,
                    'type' => $bounce->type,
                    'timecreated' => transform::datetime($bounce->timecreated),
                ];
            }

            // Sections the user wrote, in the library or in issues. They are course content and stay.
            $sections = $DB->get_records_sql(
                "SELECT s.id, s.type, s.data, s.status, s.timecreated, s.timemodified, i.title AS issuetitle
                   FROM {newsletter_sections} s
              LEFT JOIN {newsletter_issues} i ON i.id = s.issueid
                  WHERE s.newsletterid = :newsletterid AND s.authorid = :userid
               ORDER BY s.id",
                ['newsletterid' => $cm->instance, 'userid' => $user->id]
            );
            foreach ($sections as $record) {
                $section = new \mod_newsletter\local\section\section(0, $record);
                $data['sectionsauthored'][] = [
                    'title' => $section->get_title(),
                    'type' => $record->type,
                    'issue' => $record->issuetitle !== null ? format_string($record->issuetitle) : '',
                    'status' => $record->status,
                    'timecreated' => transform::datetime($record->timecreated),
                    'timemodified' => transform::datetime($record->timemodified),
                ];
            }

            // Subscriptions of other users the user created or ended: only that it happened, not who.
            $data['subscriptionsofotherssubscribedbyyou'] = $DB->count_records_select(
                'newsletter_subscriptions',
                'newsletterid = :newsletterid AND subscriberid = :userid AND userid <> :self',
                ['newsletterid' => $cm->instance, 'userid' => $user->id, 'self' => $user->id]
            );
            $data['subscriptionsofothersunsubscribedbyyou'] = $DB->count_records_select(
                'newsletter_subscriptions',
                'newsletterid = :newsletterid AND unsubscriberid = :userid AND userid <> :self',
                ['newsletterid' => $cm->instance, 'userid' => $user->id, 'self' => $user->id]
            );

            $contextdata = (object) array_merge((array) helper::get_context_data($context, $user), $data);
            writer::with_context($context)->export_data([], $contextdata);
            helper::export_context_files($context, $user);
        }
    }

    /**
     * Delete all data for all users in the specified context.
     *
     * @param \context $context the context to delete in.
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if (!$context instanceof \context_module) {
            return;
        }
        $cm = get_coursemodule_from_id('newsletter', $context->instanceid);
        if (!$cm) {
            return;
        }
        $DB->delete_records('newsletter_subscriptions', ['newsletterid' => $cm->instance]);
        $DB->delete_records('newsletter_deliveries', ['newsletterid' => $cm->instance]);
        $DB->set_field('newsletter_sections', 'authorid', 0, ['newsletterid' => $cm->instance]);
        $DB->set_field('newsletter_sections', 'usermodified', 0, ['newsletterid' => $cm->instance]);
        $DB->delete_records_select(
            'newsletter_bounces',
            'issueid IN (SELECT id FROM {newsletter_issues} WHERE newsletterid = :newsletterid)',
            ['newsletterid' => $cm->instance]
        );
    }

    /**
     * Delete all user data for the specified user, in the specified contexts.
     *
     * @param approved_contextlist $contextlist a list of contexts approved for deletion.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            self::delete_users_data($context, [$userid]);
        }
    }

    /**
     * Delete multiple users within a single context.
     *
     * @param approved_userlist $userlist the approved context and user information to delete information for.
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        self::delete_users_data($userlist->get_context(), $userlist->get_userids());
    }

    /**
     * Delete the data of some users in one newsletter.
     *
     * Their own subscriptions, deliveries and bounces go; where they subscribed or unsubscribed
     * somebody else, that subscription stays and only forgets who did it.
     *
     * @param \context $context the newsletter context
     * @param int[] $userids the users
     */
    private static function delete_users_data(\context $context, array $userids): void {
        global $DB;

        if (empty($userids) || !$context instanceof \context_module) {
            return;
        }
        $cm = get_coursemodule_from_id('newsletter', $context->instanceid);
        if (!$cm) {
            return;
        }
        [$usersql, $userparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params = ['newsletterid' => $cm->instance] + $userparams;

        $DB->delete_records_select('newsletter_subscriptions', "newsletterid = :newsletterid AND userid $usersql", $params);
        $DB->delete_records_select('newsletter_deliveries', "newsletterid = :newsletterid AND userid $usersql", $params);
        $DB->delete_records_select(
            'newsletter_bounces',
            "userid $usersql AND issueid IN (SELECT id FROM {newsletter_issues} WHERE newsletterid = :newsletterid)",
            $params
        );
        // Sections are course content: they stay, without their author.
        foreach (['authorid', 'usermodified'] as $actor) {
            $DB->set_field_select(
                'newsletter_sections',
                $actor,
                0,
                "newsletterid = :newsletterid AND $actor $usersql",
                $params
            );
        }
        foreach (['subscriberid', 'unsubscriberid'] as $actor) {
            $DB->set_field_select(
                'newsletter_subscriptions',
                $actor,
                0,
                "newsletterid = :newsletterid AND $actor $usersql",
                $params
            );
        }
    }
}
