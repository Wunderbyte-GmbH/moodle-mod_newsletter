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
 *
 * @package mod_newsletter
 * @subpackage backup-moodle2
 * @copyright 2018 onwards David Bogner {@link http://www.edulabs.org}
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Define all the backup steps that will be used by the backup_newsletter_activity_task
 */

/**
 * Define the complete newsletter structure for backup, with file and id annotations
 */
class backup_newsletter_activity_structure_step extends backup_activity_structure_step {
    /**
     * Define the structure of the newsletter activity backup.
     *
     * @return backup_nested_element the root element of the backup structure
     */
    protected function define_structure() {

        // To know if we are including userinfo.
        $userinfo = $this->get_setting_value('userinfo');

        // Define each element separated.

        $newsletter = new backup_nested_element(
            'newsletter',
            ['id'],
            ['name', 'intro', 'introformat', 'timecreated', 'timemodified',
                    'subscriptionmode', 'allowguestusersubscriptions', 'welcomemessage',
            'welcomemessageguestuser', 'theme', 'accentcolor', 'footertext']
        );

        $sectionfields = ['type', 'variant', 'sortorder', 'data', 'userfilter', 'status', 'sourceid', 'authorid',
            'timecreated', 'timemodified'];
        $librarysections = new backup_nested_element('librarysections');
        $librarysection = new backup_nested_element('librarysection', ['id'], $sectionfields);

        $issues = new backup_nested_element('issues');
        $issue = new backup_nested_element(
            'issue',
            ['id'],
            ['title', 'htmlcontent', 'stylesheetid', 'publishon', 'delivered', 'toc', 'userfilter', 'draft',
                'format', 'theme', 'stylesheetpath', 'stylesheetname']
        );

        $sections = new backup_nested_element('sections');
        $section = new backup_nested_element('section', ['id'], $sectionfields);

        $subscriptions = new backup_nested_element('subscriptions');
        $subscription = new backup_nested_element(
            'subscription',
            ['id'],
            ['userid', 'health', 'timesubscribed', 'timestatuschanged', 'subscriberid',
            'unsubscriberid',
            'sentnewsletters',
            'nounsublink', 'guestsignup']
        );

        $bounces = new backup_nested_element('bounces');
        $bounce = new backup_nested_element(
            'bounce',
            ['id'],
            ['userid', 'statuscode', 'timecreated', 'type', 'timereceived']
        );

        $deliveries = new backup_nested_element('deliveries');
        $delivery = new backup_nested_element(
            'delivery',
            ['id'],
            ['userid', 'deliverytime', 'delivered']
        );

        // Build the tree. The library comes first: sections of issues point at it.

        $newsletter->add_child($librarysections);
        $librarysections->add_child($librarysection);

        $newsletter->add_child($issues);
        $issues->add_child($issue);

        $newsletter->add_child($subscriptions);
        $subscriptions->add_child($subscription);

        $issue->add_child($bounces);
        $bounces->add_child($bounce);

        $issue->add_child($deliveries);
        $deliveries->add_child($delivery);

        $issue->add_child($sections);
        $sections->add_child($section);

        // Define sources.
        $newsletter->set_source_table('newsletter', ['id' => backup::VAR_ACTIVITYID]);
        // The section library is content, like the activity settings.
        $librarysection->set_source_table(
            'newsletter_sections',
            ['newsletterid' => backup::VAR_PARENTID, 'issueid' => backup_helper::is_sqlparam(0)],
            'id ASC'
        );

        // All these source definitions only happen if we are including user info.
        if ($userinfo) {
            // The stylesheet is referenced by file id, which changes on restore: back up its name too.
            $issue->set_source_sql("
                SELECT i.*, f.filepath AS stylesheetpath, f.filename AS stylesheetname
                  FROM {newsletter_issues} i
             LEFT JOIN {files} f ON f.id = i.stylesheetid
                       AND f.component = 'mod_newsletter' AND f.filearea = 'stylesheets'
                 WHERE i.newsletterid = ?", [backup::VAR_PARENTID]);

            // Need bounces ordered by id so parents are always before children on restore.
            $bounce->set_source_table('newsletter_bounces', [
                'issueid' => backup::VAR_PARENTID], 'id ASC');
            $delivery->set_source_table(
                'newsletter_deliveries',
                ['issueid' => backup::VAR_PARENTID,
                'newsletterid' => backup::VAR_ACTIVITYID]
            );
            $subscription->set_source_table(
                'newsletter_subscriptions',
                ['newsletterid' => backup::VAR_PARENTID]
            );
            $section->set_source_table('newsletter_sections', ['issueid' => backup::VAR_PARENTID], 'sortorder ASC, id ASC');
        }

        // Define id annotations; this activity has none to annotate.

        $bounce->annotate_ids('user', 'userid');
        $delivery->annotate_ids('user', 'userid');
        $subscription->annotate_ids('user', 'userid');
        $subscription->annotate_ids('user', 'subscriberid');
        $subscription->annotate_ids('user', 'unsubscriberid');
        $librarysection->annotate_ids('user', 'authorid');
        $section->annotate_ids('user', 'authorid');

        // Define file annotations.
        $newsletter->annotate_files('mod_newsletter', 'intro', null); // This file area has no itemid.
        $newsletter->annotate_files('mod_newsletter', 'stylesheets', 'id');
        $issue->annotate_files('mod_newsletter', 'attachments', 'id');
        $issue->annotate_files('mod_newsletter', 'issue', 'id');
        $newsletter->annotate_files('mod_newsletter', 'logo', null);
        foreach (['section', 'sectionimage'] as $area) {
            $librarysection->annotate_files('mod_newsletter', $area, 'id');
            $section->annotate_files('mod_newsletter', $area, 'id');
        }

        // Return the root element (newsletter), wrapped into standard activity structure.
        return $this->prepare_activity_structure($newsletter);
    }
}
