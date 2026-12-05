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
 * Shared test data for the mod_newsletter composer tests.
 *
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import type {IssueStructure, SectionSummary} from '../src/composer/types';

/** The UI strings, as the page passes them in. */
export const strings: Record<string, string> = {
    addsection: 'Add section',
    audience: 'Audience',
    cancel: 'Cancel',
    confirmremove: 'Yes, remove',
    duplicate: 'Duplicate',
    edit: 'Edit',
    layout: 'Layout',
    movedown: 'Move down',
    moveup: 'Move up',
    preview: 'Preview',
    remove: 'Remove',
    sections: 'Sections of this issue',
    templatestyle: 'Template style',
};

/**
 * A section summary as the web services return it.
 *
 * @param id the section id
 * @param type the type
 * @param summary the summary shown in the list
 */
export const section = (id: number, type = 'intro', summary = `Section ${id}`): SectionSummary => ({
    id,
    type,
    typelabel: type === 'article' ? 'Article' : 'Intro text',
    variant: 'plain',
    variants: [{id: 'plain', label: 'Plain'}, {id: 'boxed', label: 'Boxed'}],
    hasaudience: false,
    summary,
    sourceid: 0,
});

/**
 * An issue structure as the web services return it.
 *
 * @param sections the sections
 * @param canedit whether the user may change the issue
 */
export const structure = (sections: SectionSummary[], canedit = true): IssueStructure => ({
    issueid: 7,
    title: 'December issue',
    theme: '',
    themes: [{name: 'classic', label: 'Classic'}, {name: 'fresh', label: 'Fresh'}, {name: 'minimal', label: 'Minimal'}],
    types: [{name: 'intro', label: 'Intro text'}, {name: 'article', label: 'Article'}],
    sections,
    canedit,
});
