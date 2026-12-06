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

namespace mod_newsletter\local\render;

use mod_newsletter\local\section\issue_sections;
use mod_newsletter\local\section\section;
use mod_newsletter\newsletter;
use moodle_url;
use stdClass;

/**
 * What sections are rendered with: the newsletter, the issue and the template style.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class render_context {
    /** @var newsletter the newsletter. */
    private $newsletter;

    /** @var stdClass the issue. */
    private $issue;

    /** @var theme the template style. */
    private $theme;

    /** @var moodle_url|false|null the logo, false when there is none, null before looking. */
    private $logo = null;

    /** @var array|null width and height of the logo image, when known. */
    private $logosize = null;

    /**
     * Create the context.
     *
     * @param newsletter $newsletter the newsletter
     * @param stdClass $issue the issue
     * @param theme $theme the template style
     */
    public function __construct(newsletter $newsletter, stdClass $issue, theme $theme) {
        $this->newsletter = $newsletter;
        $this->issue = $issue;
        $this->theme = $theme;
    }

    /**
     * The context of an issue, in its template style.
     *
     * @param newsletter $newsletter the newsletter
     * @param stdClass $issue the issue
     * @return self
     */
    public static function for_issue(newsletter $newsletter, stdClass $issue): self {
        return new self($newsletter, $issue, theme::for_issue($newsletter, $issue));
    }

    /**
     * The newsletter.
     *
     * @return newsletter
     */
    public function get_newsletter(): newsletter {
        return $this->newsletter;
    }

    /**
     * The issue.
     *
     * @return stdClass
     */
    public function get_issue(): stdClass {
        return $this->issue;
    }

    /**
     * The template style.
     *
     * @return theme
     */
    public function get_theme(): theme {
        return $this->theme;
    }

    /**
     * The tokens of the template style.
     *
     * @return array
     */
    public function get_tokens(): array {
        return $this->theme->get_tokens();
    }

    /**
     * The module context.
     *
     * @return \context_module
     */
    public function get_context(): \context_module {
        return $this->newsletter->get_context();
    }

    /**
     * The renderer for templates.
     *
     * @return \renderer_base
     */
    public function get_output(): \renderer_base {
        global $PAGE;
        return $PAGE->get_renderer('core');
    }

    /**
     * Rich text of a section, cleaned and with working file links.
     *
     * @param string $html the stored html
     * @param section $section the section the files belong to
     * @return string
     */
    public function format_html(string $html, section $section): string {
        if (trim($html) === '') {
            return '';
        }
        $html = file_rewrite_pluginfile_urls(
            $html,
            'pluginfile.php',
            $this->get_context()->id,
            'mod_newsletter',
            issue_sections::FILE_AREA,
            $section->get('id')
        );
        return format_text($html, FORMAT_HTML, [
            'context' => $this->get_context(),
            'noclean' => false,
            'filter' => false,
            'para' => false,
        ]);
    }

    /**
     * The image of a section.
     *
     * @param section $section the section
     * @param string $key the content key of the image field
     * @return moodle_url|null
     */
    public function get_image_url(section $section, string $key): ?moodle_url {
        $files = get_file_storage()->get_area_files(
            $this->get_context()->id,
            'mod_newsletter',
            issue_sections::FILE_AREA_IMAGE,
            $section->get('id'),
            'filepath, filename',
            false
        );
        foreach ($files as $file) {
            if ($file->is_valid_image()) {
                return moodle_url::make_pluginfile_url(
                    $file->get_contextid(),
                    'mod_newsletter',
                    issue_sections::FILE_AREA_IMAGE,
                    $file->get_itemid(),
                    $file->get_filepath(),
                    $file->get_filename()
                );
            }
        }
        return null;
    }

    /**
     * The newsletter logo.
     *
     * @return moodle_url|null
     */
    public function get_logo_url(): ?moodle_url {
        if ($this->logo === null) {
            $this->logo = false;
            $files = get_file_storage()->get_area_files(
                $this->get_context()->id,
                'mod_newsletter',
                newsletter::FILE_AREA_LOGO,
                0,
                'filepath, filename',
                false
            );
            if ($file = reset($files)) {
                $info = $file->get_imageinfo();
                if ($info && !empty($info['width']) && !empty($info['height'])) {
                    $this->logosize = [(int) $info['width'], (int) $info['height']];
                }
                $this->logo = moodle_url::make_pluginfile_url(
                    $file->get_contextid(),
                    'mod_newsletter',
                    newsletter::FILE_AREA_LOGO,
                    0,
                    $file->get_filepath(),
                    $file->get_filename()
                );
            }
        }
        return $this->logo ?: null;
    }

    /**
     * The width of the logo shown at the given height, so mail clients that need a width (Outlook) keep its proportions.
     *
     * @param int $height the height the logo is shown at
     * @return int|null the width, or null when there is no logo or its size is unknown
     */
    public function get_logo_width(int $height): ?int {
        if (!$this->get_logo_url() || !$this->logosize) {
            return null;
        }
        [$width, $imageheight] = $this->logosize;
        return max(1, (int) round($width * $height / $imageheight));
    }

    /**
     * Plain text of rich text.
     *
     * @param string $html the html
     * @return string
     */
    public static function html_to_plain(string $html): string {
        return trim(html_to_text($html, 0, false));
    }
}
