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

namespace mod_newsletter\local\section\types;

use mod_newsletter\local\render\render_context;
use mod_newsletter\local\section\section;
use mod_newsletter\local\section\type;

/**
 * Event overview: upcoming events of the course calendar at the time of sending, or entered by hand.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class events extends type {
    /** Events from the course calendar. */
    const SOURCE_CALENDAR = 'calendar';

    /** Events entered by the author. */
    const SOURCE_MANUAL = 'manual';

    /**
     * The name.
     *
     * @return string
     */
    public function get_name(): string {
        return 'events';
    }

    /**
     * The label.
     *
     * @return string
     */
    public function get_label(): string {
        return get_string('sectiontypeevents', 'mod_newsletter');
    }

    /**
     * The variants.
     *
     * @return array
     */
    public function get_variants(): array {
        return [
            'list' => get_string('variantlist', 'mod_newsletter'),
            'compact' => get_string('variantcompact', 'mod_newsletter'),
        ];
    }

    /**
     * Default content.
     *
     * @return array
     */
    public function get_default_data(): array {
        return ['title' => '', 'source' => self::SOURCE_CALENDAR, 'days' => 30, 'items' => []];
    }

    /**
     * Title, source, period and the hand-made list.
     *
     * @param \MoodleQuickForm $mform the form
     * @param \context $context the module context
     * @return void
     */
    public function define_form(\MoodleQuickForm $mform, \context $context): void {
        $this->add_text($mform, 'title', get_string('sectiontitle', 'mod_newsletter'));
        $mform->addElement('select', 'source', get_string('eventssource', 'mod_newsletter'), [
            self::SOURCE_CALENDAR => get_string('eventssourcecalendar', 'mod_newsletter'),
            self::SOURCE_MANUAL => get_string('eventssourcemanual', 'mod_newsletter'),
        ]);
        $mform->addElement('text', 'days', get_string('eventsdays', 'mod_newsletter'), ['size' => 4]);
        $mform->setType('days', PARAM_INT);
        $mform->hideIf('days', 'source', 'neq', self::SOURCE_CALENDAR);
        $mform->addElement('textarea', 'itemstext', get_string('eventsitems', 'mod_newsletter'), ['rows' => 6, 'cols' => 60]);
        $mform->setType('itemstext', PARAM_TEXT);
        $mform->addHelpButton('itemstext', 'eventsitems', 'mod_newsletter');
        $mform->hideIf('itemstext', 'source', 'neq', self::SOURCE_MANUAL);
    }

    /**
     * The hand-made list is edited as one line per event.
     *
     * @param array $content the content
     * @return array form data
     */
    public function prepare_form_data(array $content): array {
        $lines = [];
        foreach ($content['items'] ?? [] as $item) {
            $lines[] = implode(' | ', [$item['date'] ?? '', $item['title'] ?? '', $item['place'] ?? '']);
        }
        $content['itemstext'] = implode("\n", $lines);
        unset($content['items']);
        return $content;
    }

    /**
     * Turn the lines of the hand-made list into events.
     *
     * @param array $formdata the form data
     * @return array content
     */
    public function process_form_data(array $formdata): array {
        $items = [];
        foreach (preg_split('/\R/', (string) ($formdata['itemstext'] ?? '')) as $line) {
            if (trim($line) === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line, 3)) + ['', '', ''];
            $items[] = ['date' => $parts[0], 'title' => $parts[1], 'place' => $parts[2]];
        }
        unset($formdata['itemstext']);
        $formdata['items'] = $items;
        return $formdata;
    }

    /**
     * A known source; the period is one day to a year.
     *
     * @param array $data the content
     * @return array
     */
    public function validate(array $data): array {
        $errors = [];
        $source = $data['source'] ?? self::SOURCE_CALENDAR;
        if (!in_array($source, [self::SOURCE_CALENDAR, self::SOURCE_MANUAL], true)) {
            $errors['source'] = get_string('invaliddata', 'error');
        }
        $days = (int) ($data['days'] ?? 30);
        if ($source === self::SOURCE_CALENDAR && ($days < 1 || $days > 365)) {
            $errors['days'] = get_string('eventsdaysrange', 'mod_newsletter');
        }
        return $errors;
    }

    /**
     * Template context, with the events as they are now.
     *
     * @param section $section the section
     * @param render_context $context the render context
     * @return array
     */
    public function export_for_template(section $section, render_context $context): array {
        $content = $section->get_content() + $this->get_default_data();
        if ($content['source'] === self::SOURCE_MANUAL) {
            $events = [];
            foreach ((array) $content['items'] as $item) {
                $events[] = [
                    'name' => (string) ($item['title'] ?? ''),
                    'date' => (string) ($item['date'] ?? ''),
                    'place' => (string) ($item['place'] ?? ''),
                    'url' => '',
                ];
            }
        } else {
            $events = $this->get_calendar_events($context, max(1, min(365, (int) $content['days'])));
        }
        foreach ($events as $index => $event) {
            $events[$index]['hasplace'] = $event['place'] !== '';
            $events[$index]['hasurl'] = $event['url'] !== '';
            $events[$index]['first'] = $index === 0;
        }
        return [
            'title' => (string) $content['title'],
            'events' => $events,
            'hasevents' => !empty($events),
            'noevents' => get_string('eventsnone', 'mod_newsletter'),
        ];
    }

    /**
     * Upcoming course events of the newsletter's course, soonest first.
     *
     * Only course events: activity dates can be hidden from some recipients by restrictions.
     *
     * @param render_context $context the render context
     * @param int $days how many days ahead
     * @return array
     */
    private function get_calendar_events(render_context $context, int $days): array {
        global $DB;

        $now = time();
        $courseid = (int) $context->get_newsletter()->get_instance()->course;
        $records = $DB->get_records_select(
            'event',
            "courseid = :courseid AND eventtype = 'course' AND visible = 1 AND timestart >= :from AND timestart <= :to",
            ['courseid' => $courseid, 'from' => $now, 'to' => $now + $days * DAYSECS],
            'timestart ASC, id ASC',
            'id, name, timestart, location',
            0,
            50
        );
        $format = get_string('strftimedaydatetime', 'langconfig');
        $events = [];
        foreach ($records as $record) {
            $events[] = [
                'name' => format_string($record->name, true, ['context' => \context_course::instance($courseid)]),
                'date' => userdate($record->timestart, $format),
                'place' => (string) $record->location,
                'url' => (new \moodle_url('/calendar/view.php', [
                    'view' => 'day', 'course' => $courseid, 'time' => $record->timestart,
                ]))->out(false),
            ];
        }
        return $events;
    }

    /**
     * Plain text.
     *
     * @param section $section the section
     * @param render_context $context the render context
     * @return string
     */
    public function get_plain_text(section $section, render_context $context): string {
        $data = $this->export_for_template($section, $context);
        $lines = $data['title'] !== '' ? [$data['title'], ''] : [];
        foreach ($data['events'] as $event) {
            $lines[] = '- ' . implode(', ', array_filter([$event['date'], $event['name'], $event['place']], 'strlen'));
        }
        if (!$data['hasevents']) {
            $lines[] = $data['noevents'];
        }
        return trim(implode("\n", $lines));
    }
}
