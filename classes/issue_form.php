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
 * The form for creating and editing newsletter issues
 *
 * @package    mod_newsletter
 * @copyright  2013 Ivan Šakić <ivan.sakic3@gmail.com>
 * @copyright  2015 onwards David Bogner <info@edulabs.org>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_newsletter;

use moodleform;
use context_module;
use context_system;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');
require_once($CFG->dirroot . '/repository/lib.php');

/**
 * Form used to create and edit a newsletter issue.
 *
 * @package   mod_newsletter
 * @copyright 2013 Ivan Sakic <ivan.sakic3@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class issue_form extends moodleform {
    /**
     * Returns the options array to use in filemanager for newsletter attachments
     *
     * @param \context $context the newsletter context
     * @param int $maxfile maximum number of files
     * @return array
     */
    public static function attachment_options($context, $maxfile) {
        global $COURSE, $CFG;
        $maxbytes = get_user_max_upload_file_size($context, $CFG->maxbytes, $COURSE->maxbytes);
        return ['subdirs' => 0, 'maxbytes' => $maxbytes, 'maxfiles' => $maxfile,
            'accepted_types' => '*', 'return_types' => FILE_INTERNAL];
    }

    /**
     * Returns the options array to use in newsletter text editor
     *
     * @param context_module $context
     * @param int|null $issueid id of newsletter issue, use null when adding new issue
     * @return array
     */
    public static function editor_options(context_module $context, $issueid) {
        global $COURSE, $CFG;
        $maxbytes = get_user_max_upload_file_size($context, $CFG->maxbytes, $COURSE->maxbytes);
        return ['maxfiles' => EDITOR_UNLIMITED_FILES, 'maxbytes' => $maxbytes,
            'trusttext' => true, 'return_types' => FILE_INTERNAL | FILE_EXTERNAL,
            'subdirs' => file_area_contains_subdirs(
                $context,
                'mod_newsletter',
                NEWSLETTER_FILE_AREA_ISSUE,
                $issueid
            )];
    }

    /**
     * Defines forms elements
     */
    public function definition() {
        $mform = &$this->_form;
        $data = &$this->_customdata;

        $newsletter = $data['newsletter'];
        $issue = $data['issue'];
        $context = $data['context'];

        $userfilter = $issue ? $issue->userfilter ?? null : null;
        // New issues are composed of sections; older ones keep their html editor.
        $sections = empty($issue->id) || ($issue->format ?? newsletter::FORMAT_HTML) === newsletter::FORMAT_SECTIONS;
        $newsletterid = $issue ? $issue->newsletterid : 0;

        $mform->addElement('hidden', 'id', $newsletter->get_course_module()->id);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'issue', $issue ? $issue->id : 0);
        $mform->setType('issue', PARAM_INT);
        $mform->addElement('hidden', 'action', NEWSLETTER_ACTION_EDIT_ISSUE);
        $mform->setType('action', PARAM_ALPHA);
        if ($sections && !empty($issue->id)) {
            // Without it, the issue opens in the composer instead of saving the settings.
            $mform->addElement('hidden', 'settings', 1);
            $mform->setType('settings', PARAM_BOOL);
        }

        $mform->addElement(
            'header',
            'header_content',
            get_string('header_content', 'mod_newsletter')
        );

        $mform->addElement(
            'text',
            'title',
            get_string('issue_title', 'mod_newsletter'),
            ['size' => '64']
        );
        $mform->setType('title', PARAM_TEXT);
        $mform->addRule('title', null, 'required', null, 'client');
        $mform->addRule('title', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('title', 'issue_title', 'mod_newsletter');

        if (!$sections) {
            $mform->addElement(
                'editor',
                'htmlcontent',
                get_string('issue_htmlcontent', 'mod_newsletter'),
                null,
                self::editor_options($context, (empty($issue->id) ? null : $issue->id))
            );
            $mform->setType('htmlcontent', PARAM_RAW);
            $mform->addRule('htmlcontent', get_string('required'), 'required', null, 'client');

            $fs = get_file_storage();
            $files = $fs->get_area_files(
                $context->id,
                'mod_newsletter',
                NEWSLETTER_FILE_AREA_STYLESHEET,
                $newsletter->get_instance()->id,
                'filename',
                false
            );
            $options = [];
            $options[NEWSLETTER_DEFAULT_STYLESHEET] = get_string('default_stylesheet', 'mod_newsletter');
            foreach ($files as $file) {
                $options[$file->get_id()] = $file->get_filename();
            }

            $mform->addElement(
                'select',
                'stylesheetid',
                get_string('issue_stylesheet', 'mod_newsletter'),
                $options
            );
            $mform->setType('stylesheetid', PARAM_INT);
        }

        $mform->addElement(
            'filemanager',
            'attachments',
            get_string('attachments', 'mod_newsletter'),
            null,
            self::attachment_options($context, 1)
        );
        $mform->addHelpButton('attachments', 'attachments', 'mod_newsletter');

        if (!$sections) {
            $mform->addElement('header', 'toc_header', get_string('toc_header', 'mod_newsletter'));
            $toctypes = [0 => get_string('toc_no', 'mod_newsletter'),
                1 => get_string('toc_yes', 'mod_newsletter', 1),
                2 => get_string('toc_yes', 'mod_newsletter', 2),
                3 => get_string('toc_yes', 'mod_newsletter', 3),
                4 => get_string('toc_yes', 'mod_newsletter', 4)];
            $mform->addElement('select', 'toc', get_string('toc', 'mod_newsletter'), $toctypes);
            $mform->addHelpButton('toc', 'toc', 'mod_newsletter');
        }

        $mform->addElement(
            'header',
            'header_filteruser',
            get_string('header_filteruser', 'mod_newsletter')
        );
        $mform->addElement(
            'static',
            'filteruserinfo',
            '',
            get_string('header_filteruserinfo', 'mod_newsletter')
        );

        userfilter::insert_form_elements($mform, $newsletterid, $userfilter);

        $mform->addElement(
            'header',
            'header_publish',
            get_string('header_publish', 'mod_newsletter')
        );
        $mform->addElement(
            'static',
            'publishinfo',
            '',
            get_string('header_publishinfo', 'mod_newsletter')
        );

        $mform->addElement('hidden', 'deliverystarted', 'no');
        $mform->setType('deliverystarted', PARAM_ALPHANUM);

        if ($data['newsletter']->can_publish()) {
            $mform->addElement('advcheckbox', 'draft', get_string('issuedraft', 'mod_newsletter'));
            $mform->addHelpButton('draft', 'issuedraft', 'mod_newsletter');
            $mform->disabledIf('draft', 'deliverystarted', 'eq', 'yes');
            $mform->addElement(
                'date_time_selector',
                'publishon',
                get_string('publishon', 'mod_newsletter')
            );
            $mform->disabledIf('publishon', 'deliverystarted', 'eq', 'yes');
            $mform->disabledIf('publishon', 'draft', 'checked');
        } else {
            // Without the right to publish, issues are saved as drafts for somebody else to release.
            $mform->addElement('static', 'draftinfo', '', get_string('issuedraftinfo', 'mod_newsletter'));
        }
        $this->add_action_buttons(false);
    }

    /**
     * Form validation
     *
     * @param array $data data from the newsletter.
     * @param array $files files uploaded.
     * @return array of errors.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if ($this->_form->elementExists('htmlcontent') && empty($data['htmlcontent']['text'])) {
            $errors['htmlcontent'] = get_string('erroremptymessage', 'forum');
        }
        if (empty($data['title'])) {
            $errors['title'] = get_string('erroremptysubject', 'forum');
        }
        return $errors;
    }
}
