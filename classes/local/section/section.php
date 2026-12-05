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

namespace mod_newsletter\local\section;

use lang_string;

/**
 * A section of a section issue, or of the section library of a newsletter when issueid is 0.
 *
 * The content is stored as json in the data field; its keys depend on the section type.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class section extends \core\persistent {
    /** The table. */
    const TABLE = 'newsletter_sections';

    /** Library status: being written. */
    const STATUS_DRAFT = 'draft';

    /** Library status: waiting for review. */
    const STATUS_REVIEW = 'review';

    /** Library status: ready to be used in issues. */
    const STATUS_READY = 'ready';

    /**
     * The properties.
     *
     * @return array
     */
    protected static function define_properties(): array {
        return [
            'newsletterid' => ['type' => PARAM_INT],
            'issueid' => ['type' => PARAM_INT, 'default' => 0],
            'type' => ['type' => PARAM_ALPHANUMEXT],
            'variant' => ['type' => PARAM_ALPHANUMEXT, 'default' => '', 'null' => NULL_ALLOWED],
            'sortorder' => ['type' => PARAM_INT, 'default' => 0],
            'data' => ['type' => PARAM_RAW, 'default' => '{}'],
            'userfilter' => ['type' => PARAM_RAW, 'default' => null, 'null' => NULL_ALLOWED],
            'status' => [
                'type' => PARAM_ALPHA,
                'default' => '',
                'null' => NULL_ALLOWED,
                'choices' => ['', null, self::STATUS_DRAFT, self::STATUS_REVIEW, self::STATUS_READY],
            ],
            'sourceid' => ['type' => PARAM_INT, 'default' => 0],
            'authorid' => ['type' => PARAM_INT, 'default' => 0],
        ];
    }

    /**
     * The library statuses, in their order.
     *
     * @return string[]
     */
    public static function get_statuses(): array {
        return [self::STATUS_DRAFT, self::STATUS_REVIEW, self::STATUS_READY];
    }

    /**
     * Library sections need a status, sections of issues have none.
     *
     * @param string $value the status
     * @return true|lang_string
     */
    protected function validate_status($value) {
        if ((int) $this->raw_get('issueid') === 0 && (string) $value === '') {
            return new lang_string('invaliddata', 'error');
        }
        return true;
    }

    /**
     * The content of the section.
     *
     * @return array the decoded content, empty when the stored json is broken
     */
    public function get_content(): array {
        $content = json_decode((string) $this->raw_get('data'), true);
        return is_array($content) ? $content : [];
    }

    /**
     * Replace the content of the section.
     *
     * @param array $content the content
     * @return void
     */
    public function set_content(array $content): void {
        $this->raw_set('data', json_encode($content));
    }

    /**
     * Whether this is a section of the library.
     *
     * @return bool
     */
    public function is_library(): bool {
        return (int) $this->raw_get('issueid') === 0;
    }

    /**
     * Whether the section is limited to some recipients.
     *
     * @return bool
     */
    public function has_audience(): bool {
        return \mod_newsletter\userfilter::get_valid_filters($this->raw_get('userfilter')) !== [];
    }

    /**
     * The section type, null when its plugin is gone.
     *
     * @return type|null
     */
    public function get_section_type(): ?type {
        return registry::get_type((string) $this->raw_get('type'));
    }

    /**
     * A title for lists, e.g. the article title, or else the type name.
     *
     * @return string plain text
     */
    public function get_title(): string {
        $type = $this->get_section_type();
        return $type ? $type->get_title($this) : (string) $this->raw_get('type');
    }
}
