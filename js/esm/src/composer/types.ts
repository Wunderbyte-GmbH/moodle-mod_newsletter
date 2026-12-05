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
 * Types of the mod_newsletter issue composer.
 *
 * @module     mod_newsletter/composer/types
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** A layout variant of a section type. */
export interface Variant {
    id: string;
    label: string;
}

/** A section as the composer lists it. */
export interface SectionSummary {
    id: number;
    type: string;
    typelabel: string;
    variant: string;
    variants: Variant[];
    hasaudience: boolean;
    userfilter?: string;
    summary: string;
    sourceid: number;
}

/** A name with a label, for section types and template styles. */
export interface Option {
    name: string;
    label: string;
}

/** An issue with its sections, as mod_newsletter_get_issue_structure returns it. */
export interface IssueStructure {
    issueid: number;
    title: string;
    theme: string;
    themes: Option[];
    types: Option[];
    sections: SectionSummary[];
    canedit: boolean;
}

/** A ready section of the section library. */
export interface LibraryItem {
    id: number;
    title: string;
    typelabel: string;
}

/** Html and plain text of a rendered issue or section. */
export interface RenderedPreview {
    html: string;
    text: string;
}

/** UI strings by key, as the page passes them in. */
export type Strings = Record<string, string>;
