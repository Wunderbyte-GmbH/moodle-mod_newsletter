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

/**
 * Moves section content into a form and back: editors, images and the type's own fields.
 *
 * Each type has at most one editor and one image: they use the file areas of the section.
 *
 * @package   mod_newsletter
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class form_data {
    /**
     * Form data of a section: content prepared by the type, editors and images in draft areas.
     *
     * @param type $type the section type
     * @param section|null $section the section, null for a new one
     * @param \context $context the module context
     * @return array
     */
    public static function for_form(type $type, ?section $section, \context $context): array {
        $content = $section ? $section->get_content() + $type->get_default_data() : $type->get_default_data();
        $sectionid = $section ? (int) $section->get('id') : null;

        $data = [];
        foreach ($type->get_editor_fields() as $key) {
            $draftid = 0;
            $text = file_prepare_draft_area(
                $draftid,
                $context->id,
                'mod_newsletter',
                issue_sections::FILE_AREA,
                $sectionid,
                issue_sections::editor_options($context),
                (string) ($content[$key] ?? '')
            );
            $data[$key . '_editor'] = ['text' => $text, 'format' => FORMAT_HTML, 'itemid' => $draftid];
            unset($content[$key]);
        }
        foreach ($type->get_image_fields() as $key) {
            $draftid = 0;
            file_prepare_draft_area(
                $draftid,
                $context->id,
                'mod_newsletter',
                issue_sections::FILE_AREA_IMAGE,
                $sectionid,
                issue_sections::image_options()
            );
            $data[$key . '_filemanager'] = $draftid;
            unset($content[$key]);
        }
        return $type->prepare_form_data($content) + $data;
    }

    /**
     * Content from submitted form data, without saving any files.
     *
     * @param type $type the section type
     * @param array $formdata the submitted data
     * @return array the content; editor fields hold the draft text
     */
    public static function to_content(type $type, array $formdata): array {
        $fields = array_keys($type->prepare_form_data($type->get_default_data()));
        $content = array_intersect_key($formdata, array_flip($fields));
        foreach ($type->get_editor_fields() as $key) {
            $content[$key] = (string) ($formdata[$key . '_editor']['text'] ?? '');
        }
        foreach ($content as $key => $value) {
            if (is_string($value)) {
                $content[$key] = trim($value);
            }
        }
        return $type->process_form_data($content);
    }

    /**
     * Errors of submitted form data, by form element.
     *
     * @param type $type the section type
     * @param array $formdata the submitted data
     * @return string[]
     */
    public static function validate(type $type, array $formdata): array {
        $errors = [];
        $editors = $type->get_editor_fields();
        foreach ($type->validate(self::to_content($type, $formdata)) as $key => $error) {
            $errors[in_array($key, $editors, true) ? $key . '_editor' : $key] = $error;
        }
        return $errors;
    }

    /**
     * Save the files of submitted form data and return the content to store.
     *
     * @param type $type the section type
     * @param section $section the saved section, which owns the files
     * @param array $formdata the submitted data
     * @param \context $context the module context
     * @return array the content
     */
    public static function save_files(type $type, section $section, array $formdata, \context $context): array {
        $content = self::to_content($type, $formdata);
        $sectionid = (int) $section->get('id');
        foreach ($type->get_editor_fields() as $key) {
            $editor = $formdata[$key . '_editor'] ?? [];
            if (!empty($editor['itemid'])) {
                $content[$key] = file_save_draft_area_files(
                    $editor['itemid'],
                    $context->id,
                    'mod_newsletter',
                    issue_sections::FILE_AREA,
                    $sectionid,
                    issue_sections::editor_options($context),
                    (string) ($editor['text'] ?? '')
                );
            }
        }
        foreach ($type->get_image_fields() as $key) {
            if (!empty($formdata[$key . '_filemanager'])) {
                file_save_draft_area_files(
                    $formdata[$key . '_filemanager'],
                    $context->id,
                    'mod_newsletter',
                    issue_sections::FILE_AREA_IMAGE,
                    $sectionid,
                    issue_sections::image_options()
                );
            }
        }
        return $content;
    }
}
