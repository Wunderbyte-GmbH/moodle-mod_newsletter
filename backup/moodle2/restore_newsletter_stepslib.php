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
 * Define all the restore steps that will be used by the restore_newsletter_activity_task
 */

/**
 * Structure step to restore one newsletter activity
 */
class restore_newsletter_activity_structure_step extends restore_activity_structure_step {
    /** @var array stylesheet [filepath, filename] by restored issue id, resolved once files are restored. */
    protected $issuestylesheets = [];

    /**
     * Define the structure of the newsletter activity restore.
     *
     * @return array the restore path elements
     */
    protected function define_structure() {
        $paths = [];
        $userinfo = $this->get_setting_value('userinfo');

        $paths[] = new restore_path_element('newsletter', '/activity/newsletter');
        $paths[] = new restore_path_element(
            'newsletter_librarysection',
            '/activity/newsletter/librarysections/librarysection'
        );
        if ($userinfo) {
            $paths[] = new restore_path_element(
                'newsletter_issue',
                '/activity/newsletter/issues/issue'
            );
            $paths[] = new restore_path_element(
                'newsletter_subscription',
                '/activity/newsletter/subscriptions/subscription'
            );
            $paths[] = new restore_path_element(
                'newsletter_bounce',
                '/activity/newsletter/issues/issue/bounces/bounce'
            );
            $paths[] = new restore_path_element(
                'newsletter_delivery',
                '/activity/newsletter/issues/issue/deliveries/delivery'
            );
            $paths[] = new restore_path_element(
                'newsletter_section',
                '/activity/newsletter/issues/issue/sections/section'
            );
        }

        // Return the paths wrapped into standard activity structure.
        return $this->prepare_activity_structure($paths);
    }

    /**
     * Restore one newsletter instance.
     *
     * @param object $data the newsletter record being restored
     * @return void
     */
    protected function process_newsletter($data) {
        global $DB;

        $data = (object) $data;
        $data->course = $this->get_courseid();

        $newitemid = $DB->insert_record('newsletter', $data);
        $this->apply_activity_instance($newitemid);
    }

    /**
     * Restore one newsletter issue.
     *
     * @param object $data the issue record being restored
     * @return void
     */
    protected function process_newsletter_issue($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;

        $data->newsletterid = $this->get_new_parentid('newsletter');
        // The filter's field names end up in SQL: keep only valid conditions from the backup file.
        $data->userfilter = \mod_newsletter\userfilter::clean_json($data->userfilter ?? '');
        // The stylesheet file gets a new id: it is looked up by name in after_execute().
        $stylesheet = !empty($data->stylesheetid) && !empty($data->stylesheetname)
            ? [$data->stylesheetpath ?? '/', $data->stylesheetname] : null;
        $data->stylesheetid = 0; // The default stylesheet.
        $newitemid = $DB->insert_record('newsletter_issues', $data);
        if ($stylesheet) {
            $this->issuestylesheets[$newitemid] = $stylesheet;
        }
        $this->set_mapping('newsletter_issue', $oldid, $newitemid, true); // Fourth parameter is restorefiles.
    }

    /**
     * Restore one section of the section library.
     *
     * @param array $data the section record being restored
     * @return void
     */
    protected function process_newsletter_librarysection($data) {
        $this->restore_section((object) $data, 0);
    }

    /**
     * Restore one section of an issue.
     *
     * @param array $data the section record being restored
     * @return void
     */
    protected function process_newsletter_section($data) {
        $this->restore_section((object) $data, (int) $this->get_new_parentid('newsletter_issue'));
    }

    /**
     * Restore a section of the library or of an issue.
     *
     * @param \stdClass $data the section record being restored
     * @param int $issueid the restored issue, 0 for the library
     * @return void
     */
    private function restore_section(\stdClass $data, int $issueid): void {
        global $DB;

        $oldid = $data->id;
        $data->newsletterid = $this->get_new_parentid('newsletter');
        $data->issueid = $issueid;
        $data->userfilter = \mod_newsletter\userfilter::clean_json($data->userfilter ?? '') ?: null;
        $data->sourceid = empty($data->sourceid) ? 0 : (int) $this->get_mappingid('newsletter_section', $data->sourceid);
        // Without user data the authors are not restored: the sections become the restorer's.
        $data->authorid = (int) $this->get_mappingid('user', $data->authorid ?? 0) ?: $this->task->get_userid();
        $data->usermodified = $this->task->get_userid();
        $newitemid = $DB->insert_record('newsletter_sections', $data);
        $this->set_mapping('newsletter_section', $oldid, $newitemid, true);
    }

    /**
     * Restore one newsletter subscription.
     *
     * @param object $data the subscription record being restored
     * @return void
     */
    protected function process_newsletter_subscription($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;

        $data->newsletterid = $this->get_new_parentid('newsletter');
        $data->userid = $this->get_mappingid('user', $data->userid);
        if (!$data->userid) {
            return;
        }
        $data->subscriberid = (int) $this->get_mappingid('user', $data->subscriberid ?? 0);
        $data->unsubscriberid = (int) $this->get_mappingid('user', $data->unsubscriberid ?? 0);

        $newitemid = $DB->insert_record('newsletter_subscriptions', $data);
        $this->set_mapping('newsletter_subscription', $oldid, $newitemid, true);
    }

    /**
     * Restore one recorded bounce.
     *
     * @param object $data the bounce record being restored
     * @return void
     */
    protected function process_newsletter_bounce($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;

        $data->issueid = $this->get_new_parentid('newsletter_issue');
        $data->userid = $this->get_mappingid('user', $data->userid);

        // Create only a new bounce if it does not already exist (see MDL-59854).
        $newitemid = $DB->insert_record('newsletter_bounces', $data);
        $this->set_mapping('newsletter_bounce', $oldid, $newitemid, true);
    }

    /**
     * Restore one delivery record.
     *
     * @param object $data the delivery record being restored
     * @return void
     */
    protected function process_newsletter_delivery($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;

        $data->issueid = $this->get_new_parentid('newsletter_issue');
        $data->newsletterid = $this->get_new_parentid('newsletter');
        $data->userid = $this->get_mappingid('user', $data->userid);

        $newitemid = $DB->insert_record('newsletter_deliveries', $data);
        $this->set_mapping('newsletter_delivery', $oldid, $newitemid, true);
    }

    /**
     * Add the files belonging to the restored newsletter.
     *
     * @return void
     */
    protected function after_execute() {
        // Add newsletter related files, no need to match by itemname (just internally handled
        // context).
        $this->add_related_files('mod_newsletter', 'intro', null);

        // Add post related files, matching by itemname = 'newsletter_issue'.
        $this->add_related_files('mod_newsletter', 'stylesheets', 'newsletter');
        $this->add_related_files('mod_newsletter', 'attachments', 'newsletter_issue');
        $this->add_related_files('mod_newsletter', 'issue', 'newsletter_issue');
        $this->add_related_files('mod_newsletter', 'logo', null);
        $this->add_related_files('mod_newsletter', 'section', 'newsletter_section');
        $this->add_related_files('mod_newsletter', 'sectionimage', 'newsletter_section');

        // Point the issues at their restored stylesheet files.
        if (!empty($this->issuestylesheets)) {
            global $DB;
            $fs = get_file_storage();
            $newsletterid = $this->get_new_parentid('newsletter');
            foreach ($this->issuestylesheets as $issueid => [$filepath, $filename]) {
                $file = $fs->get_file(
                    $this->task->get_contextid(),
                    'mod_newsletter',
                    'stylesheets',
                    $newsletterid,
                    $filepath,
                    $filename
                );
                if ($file) {
                    $DB->set_field('newsletter_issues', 'stylesheetid', $file->get_id(), ['id' => $issueid]);
                }
            }
        }
    }
}
