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

namespace mod_newsletter\form;

use context;
use mod_newsletter\external\helper;
use mod_newsletter\local\section\form_data;
use mod_newsletter\local\section\issue_sections;
use mod_newsletter\local\section\section;
use mod_newsletter\newsletter;
use mod_newsletter\userfilter;
use moodle_url;

/**
 * The content and the audience of a section of an issue, edited inside the composer.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class section_form extends \core_form\dynamic_form {
    /** @var section|null the section, once loaded. */
    private $section = null;

    /** @var issue_sections|null the sections of its issue, once loaded. */
    private $sections = null;

    /** @var newsletter|null the newsletter, once loaded. */
    private $newsletter = null;

    /**
     * Load the section, its issue and its newsletter.
     *
     * @return void
     */
    private function load(): void {
        global $DB;

        if ($this->section) {
            return;
        }
        $section = new section($this->optional_param('sectionid', 0, PARAM_INT));
        if ($section->is_library()) {
            throw new \moodle_exception('invalidrecord', 'error', '', 'newsletter_sections');
        }
        $issue = $DB->get_record('newsletter_issues', ['id' => $section->get('issueid')], '*', MUST_EXIST);
        $this->newsletter = newsletter::get_newsletter_by_instance((int) $issue->newsletterid);
        $this->sections = new issue_sections($this->newsletter, $issue);
        $this->section = $section;
    }

    /**
     * The section type, which defines most of the fields.
     *
     * @return \mod_newsletter\local\section\type
     */
    private function get_type(): \mod_newsletter\local\section\type {
        $this->load();
        $type = $this->section->get_section_type();
        if (!$type) {
            throw new \moodle_exception('sectiontypeunknown', 'mod_newsletter', '', s($this->section->get('type')));
        }
        return $type;
    }

    /**
     * The fields of the section type, then the audience.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $type = $this->get_type();

        $mform->addElement('hidden', 'sectionid');
        $mform->setType('sectionid', PARAM_INT);

        $type->define_form($mform, $this->get_context_for_dynamic_submission());

        $mform->addElement('header', 'audienceheader', get_string('sectionaudience', 'mod_newsletter'));
        $mform->addElement('static', 'audienceinfo', '', get_string('sectionaudienceinfo', 'mod_newsletter'));
        userfilter::insert_form_elements(
            $mform,
            (int) $this->newsletter->get_instance()->id,
            $this->section->get('userfilter')
        );
        // Counting recipients needs a page reload, which a form inside the composer does not do.
        $mform->removeElement('calculateusersgroup');
        $mform->setExpanded('audienceheader', $this->section->has_audience());

        $this->add_action_buttons(false, get_string('save'));
    }

    /**
     * Check the content with the section type.
     *
     * @param array $data the submitted data
     * @param array $files the submitted files
     * @return array errors by element
     */
    public function validation($data, $files) {
        return parent::validation($data, $files) + form_data::validate($this->get_type(), $data);
    }

    /**
     * The newsletter context.
     *
     * @return context
     */
    protected function get_context_for_dynamic_submission(): context {
        $this->load();
        return $this->newsletter->get_context();
    }

    /**
     * Only users who may change the issue now.
     *
     * @return void
     */
    protected function check_access_for_dynamic_submission(): void {
        $this->load();
        require_capability('mod/newsletter:editissue', $this->newsletter->get_context());
        if (!$this->sections->can_edit()) {
            throw new \moodle_exception('issuesectionsfrozen', 'mod_newsletter');
        }
    }

    /**
     * Save content, files and audience.
     *
     * @return array the section as the composer shows it
     */
    public function process_dynamic_submission() {
        $this->load();
        $data = (array) $this->get_data();
        $type = $this->get_type();
        $context = $this->newsletter->get_context();

        $content = form_data::save_files($type, $this->section, $data, $context);
        $this->sections->update_content($this->section, $content);
        $section = $this->sections->update_layout(
            (int) $this->section->get('id'),
            $type->resolve_variant((string) $this->section->get('variant')),
            userfilter::return_json_from_form((object) $data)
        );
        return helper::export_section($section);
    }

    /**
     * Current content and audience.
     *
     * @return void
     */
    public function set_data_for_dynamic_submission(): void {
        $this->load();
        $data = form_data::for_form($this->get_type(), $this->section, $this->newsletter->get_context());
        $data['sectionid'] = $this->section->get('id');
        userfilter::set_form_values(
            (object) ['id' => $this->section->get('id'), 'userfilter' => $this->section->get('userfilter')],
            $data
        );
        $this->set_data($data);
    }

    /**
     * The composer of the issue.
     *
     * @return moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): moodle_url {
        $this->load();
        return new moodle_url('/mod/newsletter/view.php', [
            NEWSLETTER_PARAM_ID => $this->newsletter->get_course_module()->id,
            NEWSLETTER_PARAM_ACTION => NEWSLETTER_ACTION_EDIT_ISSUE,
            NEWSLETTER_PARAM_ISSUE => $this->section->get('issueid'),
        ]);
    }
}
