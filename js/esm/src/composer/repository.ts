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
 * Web service calls of the mod_newsletter composer and preview.
 *
 * @module     mod_newsletter/composer/repository
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {fetchOne} from '@moodle/lms/core/ajax';
import type {IssueStructure, RenderedPreview, SectionSummary} from './types';

/**
 * Call a web service of the plugin.
 *
 * @param name the function name without the mod_newsletter_ prefix
 * @param args the arguments
 */
const call = <T>(name: string, args: Record<string, unknown>): Promise<T> =>
    fetchOne<T>({methodname: `mod_newsletter_${name}`, args});

/**
 * The issue with its sections, section types and template styles.
 *
 * @param issueid the issue
 */
export const getIssueStructure = (issueid: number): Promise<IssueStructure> =>
    call('get_issue_structure', {issueid});

/**
 * Add a new section.
 *
 * @param issueid the issue
 * @param type the section type
 * @param position 0-based position, -1 to append
 * @param variant the variant, empty for the default
 */
export const addSection = (issueid: number, type: string, position: number, variant: string): Promise<SectionSummary> =>
    call('add_section', {issueid, type, position, variant});

/**
 * Change the variant and the audience of a section.
 *
 * @param sectionid the section
 * @param variant the variant
 * @param userfilter the audience filter json, empty for everybody, null to keep it
 */
export const updateSectionLayout = (sectionid: number, variant: string, userfilter: string | null): Promise<SectionSummary> =>
    call('update_section_layout', {sectionid, variant, userfilter});

/**
 * Save a new order of all sections of the issue.
 *
 * @param issueid the issue
 * @param sectionids the section ids in the new order
 */
export const reorderSections = (issueid: number, sectionids: number[]): Promise<{sectionids: number[]}> =>
    call('reorder_sections', {issueid, sectionids});

/**
 * Duplicate a section; the copy follows the original.
 *
 * @param sectionid the section
 */
export const duplicateSection = (sectionid: number): Promise<SectionSummary> =>
    call('duplicate_section', {sectionid});

/**
 * Remove a section.
 *
 * @param sectionid the section
 */
export const deleteSection = (sectionid: number): Promise<{success: boolean}> =>
    call('delete_section', {sectionid});

/**
 * Copy a library section into the issue.
 *
 * @param issueid the issue
 * @param librarysectionid the library section
 * @param position 0-based position, -1 to append
 */
export const insertLibrarySection = (issueid: number, librarysectionid: number, position: number): Promise<SectionSummary> =>
    call('insert_library_section', {issueid, librarysectionid, position});

/**
 * Set the template style of the issue.
 *
 * @param issueid the issue
 * @param theme the style, empty for the style of the newsletter
 */
export const setIssueStyle = (issueid: number, theme: string): Promise<{theme: string}> =>
    call('set_issue_style', {issueid, theme});

/**
 * Render the issue or one of its sections.
 *
 * @param issueid the issue
 * @param sectionid the section, 0 for the whole issue
 * @param userid the recipient to render for, 0 for all sections as written
 */
export const renderPreview = (issueid: number, sectionid: number, userid: number): Promise<RenderedPreview> =>
    call('render_preview', {issueid, sectionid, userid});

/**
 * Send the issue to the current user.
 *
 * @param issueid the issue
 */
export const sendTestMail = (issueid: number): Promise<{success: boolean}> =>
    call('send_test_mail', {issueid});
