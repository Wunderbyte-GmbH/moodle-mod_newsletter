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
 * This file contains a renderer for the newsletter module
 *
 * @package mod_newsletter
 * @copyright 2013 Ivan Šakić <ivan.sakic3@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * A custom renderer class that extends the plugin_renderer_base and is used by the newsletter
 * module.
 */
class mod_newsletter_renderer extends plugin_renderer_base {
    /**
     * Render the page header of a newsletter.
     *
     * @param newsletter_header $header the header to render
     * @return string
     */
    public function render_newsletter_header(newsletter_header $header) {
        global $CFG;
        $output = '';

        $this->page->set_title(get_string('pluginname', 'mod_newsletter'));
        $this->page->set_heading($header->newsletter->name);
        if ($header->embed) {
            $this->page->add_body_class('embed');
            $CFG->allowframembedding = 1;
            $this->page->set_pagelayout('embedded');
        }
        $output .= $this->output->header();

        return $output;
    }

    /**
     * Renders a generic form
     *
     * @param assign_form $form The form to render
     * @return string
     */
    public function render_newsletter_form(newsletter_form $form) {
        $output = '';
        if ($form->jsinitfunction) {
            $this->page->requires->js_init_call($form->jsinitfunction, []);
        }
        $output .= $this->output->box_start('boxaligncenter ' . $form->classname);
        $output .= $this->moodleform($form->form);
        $output .= $this->output->box_end();

        return $output;
    }

    /**
     * Render a list of issue sections.
     *
     * @param newsletter_section_list $sectionlist
     * @return string
     */
    public function render_newsletter_section_list(newsletter_section_list $sectionlist) {
        $output = html_writer::start_tag('div', ['class' => 'mod_newsletter__section-list']);
        $page = optional_param('page', 0, PARAM_INT);
        $data = (array) $sectionlist->sections;
        $totalcount = count($data);
        $baseurl = newsletter_get_baseurl();
        $perpage = 5;
        $pagingbar = new paging_bar($totalcount, $page, $perpage, $baseurl, $pagevar = 'page');
        $paginbarhtml = $this->render($pagingbar);

        $start = $page * $perpage;
        $output .= html_writer::start_tag('ul', ['class' => 'list-group']);
        foreach (array_slice($data, $start, $perpage) as $section) {
            $output .= html_writer::start_tag('li', ['class' => 'list-group-item']);
            $output .= $this->render($section);
            $output .= html_writer::end_tag('li');
        }
        $output .= html_writer::end_tag('ul');
        $output .= $paginbarhtml;
        $output .= html_writer::end_tag('div');
        return $output;
    }

    /**
     * Render section.
     *
     * @param newsletter_section $section
     * @return string
     */
    public function render_newsletter_section(newsletter_section $section) {
        $output = html_writer::start_tag('div', ['class' => 'mod_newsletter__section']);
        $output .= html_writer::start_tag('h3');
        $output .= $section->heading;
        $output .= html_writer::end_tag('h3');
        $output .= $this->render($section->summarylist);
        $output .= html_writer::end_tag('div');

        return $output;
    }

    /**
     * Render list.
     *
     * @param newsletter_issue_summary_list $list
     * @return string
     */
    public function render_newsletter_issue_summary_list(newsletter_issue_summary_list $list) {
        $output = html_writer::start_tag('div', ['class' => 'mod_newsletter__issue-list']);
        $output .= html_writer::start_tag('ul');
        foreach ($list->issues as $issue) {
            $output .= html_writer::start_tag('li');
            $output .= $this->render($issue);
            $output .= html_writer::end_tag('li');
        }
        $output .= html_writer::end_tag('ul');
        $output .= html_writer::end_tag('div');

        return $output;
    }

    /**
     * Render issue.
     *
     * @param newsletter_issue $issue
     * @return string
     */
    public function render_newsletter_issue(newsletter_issue $issue) {
        $output = html_writer::start_tag(
            'div',
            ['class' => 'mod_newsletter__issue--full__container']
        );
        $output .= $issue->htmlcontent;
        $output .= html_writer::end_tag('div');
        return $output;
    }

    /**
     * Render issue summary
     *
     * @param newsletter_issue_summary $issue
     * @return string
     */
    public function render_newsletter_issue_summary(newsletter_issue_summary $issue) {
        global $CFG;

        $link = '';
        if ($CFG->branch >= 33) {
            $link .= $this->output->image_icon(
                'icon',
                '',
                'mod_newsletter',
                ['class' => 'mod_newsletter__issue--summary__link-read-icon']
            );
        } else {
            $link .= html_writer::empty_tag(
                'img',
                ['src' => $this->output->pix_url('icon', 'mod_newsletter'),
                'class' => 'mod_newsletter__issue--summary__link-read-icon']
            );
        }
        $link .= html_writer::start_tag('span');
        $link .= format_string($issue->title) . " (" . userdate($issue->publishon, '%d %B %Y') . ")";
        $link .= html_writer::end_tag('span');
        $url = new moodle_url(
            '/mod/newsletter/view.php',
            ['id' => $issue->cmid, 'action' => NEWSLETTER_ACTION_READ_ISSUE,
            'issue' => $issue->id]
        );

        $now = time();
        $output = html_writer::start_tag('div', ['class' => 'mod_newsletter__issue--summary']);
        $output .= html_writer::start_tag(
            'div',
            ['class' => 'mod_newsletter__issue--summary__link-read']
        );
        $output .= html_writer::link($url, $link);
        $output .= html_writer::end_tag('div');
        if ($issue->editissue) {
            $output .= html_writer::start_tag(
                'div',
                ['class' => 'mod_newsletter__issue--summary__link-edit']
            );
            $output .= $this->render(
                new newsletter_action_button(
                    $issue->cmid,
                    $issue->id,
                    NEWSLETTER_ACTION_EDIT_ISSUE,
                    get_string('edit_issue', 'mod_newsletter')
                )
            );
            $output .= html_writer::end_tag('div');
        }
        if ($issue->duplicateissue) {
            $output .= html_writer::start_tag(
                'div',
                ['class' => 'mod_newsletter__issue--summary__link-edit']
            );
            $output .= $this->render(
                new newsletter_action_button(
                    $issue->cmid,
                    $issue->id,
                    NEWSLETTER_ACTION_DUPLICATE_ISSUE,
                    get_string('duplicate_issue', 'mod_newsletter')
                )
            );
            $output .= html_writer::end_tag('div');
        }
        if (($issue->draft || $now < $issue->publishon) && $issue->deleteissue) {
            $output .= html_writer::start_tag(
                'div',
                ['class' => 'mod_newsletter__issue--summary__link-edit']
            );
            $output .= $this->render(
                new newsletter_action_button(
                    $issue->cmid,
                    $issue->id,
                    NEWSLETTER_ACTION_DELETE_ISSUE,
                    get_string('delete_issue', 'mod_newsletter')
                )
            );
            $output .= html_writer::end_tag('div');
        }
        if ($issue->draft) {
            $output .= html_writer::div(
                get_string('issuedraftlabel', 'mod_newsletter'),
                'badge bg-warning text-dark mod_newsletter__issue--summary__draft'
            );
        } else if ($now > $issue->publishon) {
            if ($issue->editissue) {
                $output .= $this->render(
                    new newsletter_progressbar($issue->numnotyetdelivered, $issue->numdelivered)
                );
            }
        } else {
            $output .= $this->render(new newsletter_publish_countdown($now, $issue->publishon));
        }
        $output .= html_writer::end_tag('div');

        return $output;
    }

    /**
     *
     * @param newsletter_navigation_bar $navigationbar
     * @return string
     */
    public function render_newsletter_navigation_bar(newsletter_navigation_bar $navigationbar) {
        $url = new moodle_url('/mod/newsletter/view.php');
        if (!empty($navigationbar->firstissue)) {
            $urlparams = ['id' => $navigationbar->currentissue->cmid,
                    'action' => NEWSLETTER_ACTION_READ_ISSUE, 'issue' => $navigationbar->firstissue->id];
            $link = html_writer::link(
                new moodle_url($url, $urlparams),
                '',
                ['class' => 'mod-newsletter__navigation-bar__button--first']
            );
        }

        $firstissuelink = $navigationbar->firstissue ? $link : '';
        if (!empty($navigationbar->previousissue)) {
            $urlparams = ['id' => $navigationbar->currentissue->cmid,
                    'action' => NEWSLETTER_ACTION_READ_ISSUE,
                    'issue' => $navigationbar->previousissue->id];
            $link = html_writer::link(
                new moodle_url($url, $urlparams),
                '',
                ['class' => 'mod-newsletter__navigation-bar__button--previous']
            );
        }

        $previousissuelink = $navigationbar->previousissue ? $link : '';
        if (!empty($navigationbar->nextissue)) {
            $urlparams = ['id' => $navigationbar->currentissue->cmid,
                    'action' => NEWSLETTER_ACTION_READ_ISSUE, 'issue' => $navigationbar->nextissue->id];
            $link = html_writer::link(
                new moodle_url($url, $urlparams),
                '',
                ['class' => 'mod-newsletter__navigation-bar__button--next']
            );
        }

        $nextissuelink = $navigationbar->nextissue ? $link : '';
        if (!empty($navigationbar->lastissue)) {
            $urlparams = ['id' => $navigationbar->currentissue->cmid,
                    'action' => NEWSLETTER_ACTION_READ_ISSUE, 'issue' => $navigationbar->lastissue->id];
            $link = html_writer::link(
                new moodle_url($url, $urlparams),
                '',
                ['class' => 'mod-newsletter__navigation-bar__button--last']
            );
        }
        $lastissuelink = $navigationbar->lastissue ? $link : '';

        $output = html_writer::start_tag(
            'div',
            ['class' => 'mod-newsletter__navigation-bar__container']
        );
        $output .= html_writer::start_tag('div', ['class' => 'mod-newsletter__navigation-bar']);
        $output .= $firstissuelink;
        $output .= $previousissuelink;
        $output .= html_writer::start_tag(
            'span',
            ['class' => 'mod-newsletter__navigation-bar__title']
        );
        $output .= format_string($navigationbar->currentissue->title);
        $output .= html_writer::end_tag('span');
        $output .= $nextissuelink;
        $output .= $lastissuelink;
        $output .= html_writer::end_tag('div');
        $output .= html_writer::end_tag('div');
        return $output;
    }

    /**
     *
     * @param newsletter_action_button $button
     * @return string
     */
    public function render_newsletter_action_button(newsletter_action_button $button) {
        if ($button->issueid !== 0) {
            $url = new moodle_url(
                '/mod/newsletter/view.php',
                ['id' => $button->cmid, 'action' => $button->action,
                'issue' => $button->issueid]
            );
        } else {
            $url = new moodle_url(
                '/mod/newsletter/view.php',
                ['id' => $button->cmid, 'action' => $button->action]
            );
        }
        if ($button->action === NEWSLETTER_ACTION_DUPLICATE_ISSUE) {
            // Duplicating changes data right away.
            $url->param('sesskey', sesskey());
        }
        $output = html_writer::start_tag('div', ['class' => 'mod-newsletter__action-link']);
        $output .= html_writer::link($url, $button->label, ['class' => 'btn btn-primary m-2']);
        $output .= html_writer::end_tag('div');
        return $output;
    }

    /**
     * Render the toolbar shown above the issue list.
     *
     * @param newsletter_main_toolbar $toolbar the toolbar to render
     * @return string
     */
    public function render_newsletter_main_toolbar(newsletter_main_toolbar $toolbar) {
        $output = html_writer::start_tag('div', ['class' => 'newsletter-toolbar']);
        $output .= html_writer::tag('div', get_string('groupby', 'mod_newsletter'));
        $options = [NEWSLETTER_GROUP_ISSUES_BY_YEAR => get_string('year'),
                NEWSLETTER_GROUP_ISSUES_BY_MONTH => get_string('month'),
                NEWSLETTER_GROUP_ISSUES_BY_WEEK => get_string('week')];
        $output .= html_writer::start_div('newsletter-toolbar');
        $output .= html_writer::start_tag(
            'form',
            ['method' => 'GET', 'action' => new moodle_url('/mod/newsletter/view.php')]
        );
        $output .= html_writer::empty_tag(
            'input',
            ['type' => 'hidden', 'name' => 'id', 'value' => $toolbar->cmid]
        );
        $output .= html_writer::select($options, NEWSLETTER_PARAM_GROUP_BY, $toolbar->groupby, false);
        $output .= html_writer::empty_tag(
            'input',
            ['type' => 'submit', 'value' => get_string('refresh'), 'class' => 'btn btn-secondary m-2']
        );
        $output .= html_writer::end_tag('form');
        $output .= html_writer::end_div();
        if ($toolbar->createissues) {
            $output .= $this->render(
                new newsletter_action_button(
                    $toolbar->cmid,
                    0,
                    NEWSLETTER_ACTION_CREATE_ISSUE,
                    get_string('create_new_issue', 'mod_newsletter')
                )
            );
        }
        if ($toolbar->managesubs) {
            $output .= $this->render(
                new newsletter_action_button(
                    $toolbar->cmid,
                    0,
                    NEWSLETTER_ACTION_MANAGE_SUBSCRIPTIONS,
                    get_string('manage_subscriptions', 'mod_newsletter')
                )
            );
        }
        $output .= html_writer::end_tag('div');
        return $output;
    }

    /**
     * Renders the footer
     *
     * @return string
     */
    public function render_footer() {
        return $this->output->footer();
    }

    /**
     * Helper method dealing with the fact we can not just fetch the output of moodleforms
     *
     * @param moodleform $mform
     * @return string HTML of the form
     */
    public function moodleform(moodleform $mform) {
        ob_start();
        $mform->display();
        $output = ob_get_contents();
        ob_end_clean();
        return $output;
    }

    /**
     * Render the delivery progress of an issue.
     *
     * @param newsletter_progressbar $progressbar the progress to render
     * @return string
     */
    public function render_newsletter_progressbar(newsletter_progressbar $progressbar) {
        $output = '';

        if (($progressbar->completed + $progressbar->tocomplete) == 0) {
            return $output;
        }
        $value = $progressbar->completed / ($progressbar->completed + $progressbar->tocomplete) * 100;
        $invertedvalue = 100 - $value;
        if ($progressbar->tocomplete > 0) {
            $remaining = $progressbar->tocomplete;
        } else {
            $remaining = '';
        }
        if ($progressbar->completed > 0) {
            $completed = $progressbar->completed;
        } else {
            $completed = '';
        }

        $output .= html_writer::start_tag('div', ['class' => 'progress']);
        $output .= html_writer::div(
            $completed,
            'progress-bar',
            ['role' => 'progressbar',
                        'aria-valuenow' => $value, 'aria-valuemin' => '0', 'aria-valuemax' => '100',
            'style' => 'width:' . $value . '%']
        );
        $output .= html_writer::end_tag('div');
        return $output;
    }

    /**
     * Render the subscription management table.
     *
     * @param newsletter_subscription_list $list
     * @return string
     */
    public function render_newsletter_subscription_list(newsletter_subscription_list $list) {
        global $CFG;

        $table = new html_table();

        $header = [];
        foreach ($list->columns as $column) {
            switch ($column) {
                case NEWSLETTER_SUBSCRIPTION_LIST_COLUMN_EMAIL:
                    $content = get_string('header_email', 'mod_newsletter');
                    break;
                case NEWSLETTER_SUBSCRIPTION_LIST_COLUMN_NAME:
                    $content = get_string('header_name', 'mod_newsletter');
                    break;
                case NEWSLETTER_SUBSCRIPTION_LIST_COLUMN_HEALTH:
                    $content = get_string('header_health', 'mod_newsletter');
                    break;
                case NEWSLETTER_SUBSCRIPTION_LIST_COLUMN_BOUNCERATIO:
                    $content = get_string('header_bounceratio', 'mod_newsletter');
                    break;
                case NEWSLETTER_SUBSCRIPTION_LIST_COLUMN_TIMESUBSCRIBED:
                    $content = get_string('header_timesubscribed', 'mod_newsletter');
                    break;
                case NEWSLETTER_SUBSCRIPTION_LIST_COLUMN_ACTIONS:
                    $content = get_string('header_actions', 'mod_newsletter');
                    break;
                default:
                    throw new \moodle_exception('Unsupported column type: ' . $column, 'mod_newsletter');
                    break;
            }
            $cell = new html_table_cell($content);
            $cell->header = true;
            $header[] = $cell;
        }
        $table->head = $header;

        $rows = [];
        foreach ($list->subscriptions as $subscription) {
            $row = $rows[] = new html_table_row();
            foreach ($list->columns as $column) {
                switch ($column) {
                    case NEWSLETTER_SUBSCRIPTION_LIST_COLUMN_EMAIL:
                        $content = html_writer::link(
                            "mailto:{$subscription->email}",
                            s($subscription->email),
                            ['target' => '_blank']
                        );
                        break;
                    case NEWSLETTER_SUBSCRIPTION_LIST_COLUMN_NAME:
                        $profileurl = new moodle_url(
                            '/user/view.php',
                            ['id' => $subscription->userid]
                        );
                        $name = fullname($subscription);
                        $content = html_writer::link($profileurl, s($name));
                        break;
                    case NEWSLETTER_SUBSCRIPTION_LIST_COLUMN_HEALTH:
                        $content = get_string("health_{$subscription->health}", 'newsletter');
                        $content .= " ($subscription->sentnewsletters / $subscription->bounces)";
                        break;
                    case NEWSLETTER_SUBSCRIPTION_LIST_COLUMN_BOUNCERATIO:
                        // TODO: MDL-0000 Improve bounce ratio, see
                        // mod_newsletter\bounce\bounceprocessor::calculate_bounceratio().
                        $content = 0;
                        break;
                    case NEWSLETTER_SUBSCRIPTION_LIST_COLUMN_TIMESUBSCRIBED:
                        $content = userdate(
                            $subscription->timesubscribed,
                            get_string('strftimedate')
                        );
                        break;
                    case NEWSLETTER_SUBSCRIPTION_LIST_COLUMN_ACTIONS:
                        $url = new moodle_url(
                            '/mod/newsletter/view.php',
                            [NEWSLETTER_PARAM_ID => $list->cmid,
                                        NEWSLETTER_PARAM_ACTION => NEWSLETTER_ACTION_EDIT_SUBSCRIPTION,
                            NEWSLETTER_PARAM_SUBSCRIPTION => $subscription->id]
                        );
                        if ($CFG->branch >= 33) {
                            $content = \html_writer::link(
                                $url,
                                $this->output->image_icon('t/edit', get_string('edit')),
                                ['class' => 'editbutton', 'title' => get_string('edit')]
                            );
                        } else {
                            $content = \html_writer::link(
                                $url,
                                \html_writer::empty_tag(
                                    'img',
                                    ['src' => $this->output->pix_icon('t/edit')]
                                ),
                                ['class' => 'editbutton', 'title' => get_string('edit')]
                            );
                        }
                        $url = new \moodle_url(
                            '/mod/newsletter/view.php',
                            [NEWSLETTER_PARAM_ID => $list->cmid,
                                        NEWSLETTER_PARAM_ACTION => NEWSLETTER_ACTION_DELETE_SUBSCRIPTION,
                            NEWSLETTER_PARAM_SUBSCRIPTION => $subscription->id]
                        );
                        if ($CFG->branch >= 33) {
                            $content .= \html_writer::link(
                                $url,
                                $this->output->image_icon('t/delete', get_string('delete')),
                                ['class' => 'deletebutton',
                                'title' => get_string('delete')]
                            );
                        } else {
                            $content .= \html_writer::link(
                                $url,
                                \html_writer::empty_tag(
                                    'img',
                                    ['src' => $this->output->pix_icon('t/delete')]
                                ),
                                ['class' => 'deletebutton',
                                'title' => get_string('delete')]
                            );
                        }
                        break;
                    default:
                        throw new \moodle_exception('Unsupported column type: ' . $column);
                        break;
                }
                $cell = new html_table_cell($content);
                $row->cells[] = $cell;
            }
        }
        $table->data = $rows;
        return html_writer::table($table);
    }

    /**
     * Render publish countdown
     *
     * @param newsletter_publish_countdown $countdown
     * @return string
     * @throws coding_exception
     */
    public function render_newsletter_publish_countdown(newsletter_publish_countdown $countdown) {
        $output = html_writer::start_tag('span');
        if ($countdown->now > $countdown->until) {
            $output .= get_string('already_published', 'mod_newsletter');
        } else {
            $a = [];
            [$a['days'], $a['hours'], $a['minutes'], $a['seconds']] = $this->newsletter_get_countdown(
                $countdown->until - $countdown->now
            );
            $output .= get_string('publish_in', 'newsletter', $a);
        }
        $output .= html_writer::end_tag('span');
        return $output;
    }

    /**
     * Split a number of seconds into days, hours, minutes and seconds.
     *
     * @param int $time the number of seconds
     * @return array|int
     */
    private function newsletter_get_countdown($time) {
        $secsinday = 24 * ($secsinhour = 60 * ($secsinmin = 60));
        $days = intval($time / $secsinday);
        $hrs = intval(($time % $secsinday) / $secsinhour);
        $min = intval(($time % $secsinhour) / $secsinmin);
        $sec = intval($time % $secsinmin);
        return [$days, $hrs, $min, $sec];
    }

    /**
     * Count the bounces recorded for a user on a newsletter.
     *
     * @param int $newsletterid the newsletter instance id
     * @param int $userid the user to count bounces for
     * @return int
     */
    private function newsletter_count_bounces($newsletterid, $userid) {
        global $DB;

        $sql = "SELECT count(*)
		        FROM {newsletter_bounces} nb
				INNER JOIN {newsletter_issues} ni on ni.id = nb.issueid
		        WHERE ni.newsletterid = :newsletterid
		        AND nb.userid = :userid";
        $params = ['newsletterid' => $newsletterid, 'userid' => $userid];
        $bounces = $DB->count_records_sql($sql, $params);
        return $bounces;
    }

    /**
     * Render the paging controls of the issue list.
     *
     * @param newsletter_pager $pager the pager to render
     * @return string
     */
    public function render_newsletter_pager(newsletter_pager $pager) {
        $url = $pager->url;
        $pagefrom = array_keys($pager->pages);
        $from = $pager->from;
        $firstpage = reset($pagefrom);
        $lastpage = end($pagefrom);
        $previouspage = ($from - $pager->count >= $pager->count) ? $from - $pager->count : $firstpage;
        $nextpage = ($from + $pager->count <= $lastpage) ? $from + $pager->count : $lastpage;

        $output = html_writer::start_tag('div', ['class' => 'mod_newsletter__pager']);
        $output .= html_writer::span(get_string('allusers', 'mod_newsletter') . $pager->totalentries);
        $output .= html_writer::span(
            get_string('filteredusers', 'mod_newsletter') . $pager->totalfiltered
        );
        $output .= html_writer::start_tag('ul', []);
        if ($from != $firstpage) {
            $output .= html_writer::start_tag('li');
            $output .= html_writer::link(
                new moodle_url($url, ['from' => $firstpage, 'count' => $pager->count]),
                get_string('page_first', 'mod_newsletter'),
                ['class' => 'mod_newsletter__pager__link']
            );
            $output .= html_writer::end_tag('li');
            $output .= html_writer::start_tag('li');
            $output .= html_writer::link(
                new moodle_url($url, ['from' => $previouspage, 'count' => $pager->count]),
                get_string('page_previous', 'mod_newsletter'),
                ['class' => 'mod_newsletter__pager__link']
            );
            $output .= html_writer::end_tag('li');
        } else {
            $output .= html_writer::start_tag('li');
            $output .= get_string('page_first', 'mod_newsletter');
            $output .= html_writer::end_tag('li');
            $output .= html_writer::start_tag('li');
            $output .= get_string('page_previous', 'mod_newsletter');
            $output .= html_writer::end_tag('li');
        }

        for (
            $i = max(
                $firstpage,
                $from - $pager->count * 2
            ); $i <= min($lastpage, $from + $pager->count * 2); $i += $pager->count
        ) {
            if ($i == $pager->from) {
                $output .= html_writer::start_tag('li');
                $output .= $pager->pages[$i];
                $output .= html_writer::end_tag('li');
            } else {
                $output .= html_writer::start_tag('li');
                $output .= html_writer::link(
                    new moodle_url($url, ['from' => $i, 'count' => $pager->count]),
                    $pager->pages[$i],
                    ['class' => 'mod_newsletter__pager__link']
                );
                $output .= html_writer::end_tag('li');
            }
        }

        if ($from != $lastpage) {
            $output .= html_writer::start_tag('li');
            $output .= html_writer::link(
                new moodle_url($url, ['from' => $nextpage, 'count' => $pager->count]),
                get_string('page_next', 'mod_newsletter'),
                ['class' => 'mod_newsletter__pager__link']
            );
            $output .= html_writer::end_tag('li');
            $output .= html_writer::start_tag('li');
            $output .= html_writer::link(
                new moodle_url($url, ['from' => $lastpage, 'count' => $pager->count]),
                get_string('page_last', 'mod_newsletter'),
                ['class' => 'mod_newsletter__pager__link']
            );
            $output .= html_writer::end_tag('li');
        } else {
            $output .= html_writer::start_tag('li');
            $output .= get_string('page_next', 'mod_newsletter');
            $output .= html_writer::end_tag('li');
            $output .= html_writer::start_tag('li');
            $output .= get_string('page_last', 'mod_newsletter');
            $output .= html_writer::end_tag('li');
        }
        $output .= html_writer::end_tag('ul');
        $output .= html_writer::end_tag('div');
        return $output;
    }

    /**
     * Render the attachments of an issue.
     *
     * @param newsletter_attachment_list $list the attachments to render
     * @return string
     */
    public function render_newsletter_attachment_list(newsletter_attachment_list $list) {
        $output = html_writer::start_tag('div', [
                'class' => 'mod_newsletter__attachment_list']);
        $output .= html_writer::start_tag('h3');
        $output .= get_string('attachments', 'mod_newsletter');
        $output .= html_writer::end_tag('h3');
        $output .= html_writer::start_tag('ul');
        foreach ($list->files as $file) {
            $output .= html_writer::start_tag('li');
            $iconimage = $this->output->pix_icon(
                file_file_icon($file),
                get_mimetype_description($file),
                'moodle',
                ['class' => 'icon']
            );
            $url = moodle_url::make_pluginfile_url(
                $file->get_contextid(),
                $file->get_component(),
                $file->get_filearea(),
                $file->get_itemid(),
                $file->get_filepath(),
                $file->get_filename()
            );
            $output .= html_writer::link($url, $iconimage . " " . $file->get_filename());
            $output .= html_writer::end_tag('li');
        }
        $output .= html_writer::end_tag('ul');
        $output .= html_writer::end_tag('div');
        return $output;
    }

    /**
     * Render the placeholder shown when an issue has no attachments.
     *
     * @return string
     */
    public function render_newsletter_attachment_list_empty() {
        $output = html_writer::start_tag('div', [
                'class' => 'mod_newsletter__attachment_list']);
        $output .= html_writer::start_tag('h3');
        $output .= get_string('attachments_no', 'mod_newsletter');
        $output .= html_writer::end_tag('h3');
        $output .= html_writer::end_tag('div');
        return $output;
    }

    /**
     * Render a link that carries out an action.
     *
     * @param newsletter_action_link $link the link to render
     * @return string
     */
    public function render_newsletter_action_link(newsletter_action_link $link) {
        $output = html_writer::start_tag('span');
        $output .= html_writer::link($link->url, $link->text, ['class' => $link->class]);
        $output .= html_writer::end_tag('span');
        return $output;
    }
}
