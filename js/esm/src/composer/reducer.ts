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
 * State of the mod_newsletter issue composer.
 *
 * @module     mod_newsletter/composer/reducer
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import type {IssueStructure, SectionSummary} from './types';

/** The composer state: the issue and the selected section. */
export interface ComposerState {
    structure: IssueStructure;
    selectedid: number | null;
}

/** The changes of the composer state. */
export type ComposerAction =
    | {type: 'load'; structure: IssueStructure}
    | {type: 'select'; id: number | null}
    | {type: 'add'; section: SectionSummary; position: number}
    | {type: 'update'; section: SectionSummary}
    | {type: 'reorder'; ids: number[]}
    | {type: 'remove'; id: number}
    | {type: 'theme'; theme: string};

/**
 * The state for an issue, without a selection.
 *
 * @param structure the issue
 */
export const initialState = (structure: IssueStructure): ComposerState => ({structure, selectedid: null});

/**
 * Move an id one place up (-1) or down (1); ids at the edges or unknown ones stay.
 *
 * @param ids the ids in order
 * @param id the id to move
 * @param delta -1 or 1
 */
export const moveId = (ids: number[], id: number, delta: -1 | 1): number[] => {
    const index = ids.indexOf(id);
    const target = index + delta;
    if (index < 0 || target < 0 || target >= ids.length) {
        return ids;
    }
    const moved = [...ids];
    [moved[index], moved[target]] = [moved[target], moved[index]];
    return moved;
};

/**
 * Whether the ids are the section ids in some order, each once.
 *
 * @param sections the sections
 * @param ids the ids
 */
const isPermutation = (sections: SectionSummary[], ids: number[]): boolean => {
    if (ids.length !== sections.length || new Set(ids).size !== ids.length) {
        return false;
    }
    const known = new Set(sections.map(section => section.id));
    return ids.every(id => known.has(id));
};

/**
 * Apply a change to the composer state.
 *
 * @param state the state
 * @param action the change
 */
export const composerReducer = (state: ComposerState, action: ComposerAction): ComposerState => {
    const sections = state.structure.sections;
    const withSections = (next: SectionSummary[], selectedid = state.selectedid): ComposerState => ({
        structure: {...state.structure, sections: next},
        selectedid,
    });

    switch (action.type) {
        case 'load':
            return initialState(action.structure);
        case 'select':
            return {...state, selectedid: action.id};
        case 'add': {
            const next = [...sections];
            const position = action.position < 0 || action.position > next.length ? next.length : action.position;
            next.splice(position, 0, action.section);
            return withSections(next, action.section.id);
        }
        case 'update':
            return withSections(sections.map(section => (section.id === action.section.id ? action.section : section)));
        case 'reorder': {
            if (!isPermutation(sections, action.ids)) {
                return state;
            }
            const byid = new Map(sections.map(section => [section.id, section]));
            return withSections(action.ids.map(id => byid.get(id) as SectionSummary));
        }
        case 'remove': {
            const index = sections.findIndex(section => section.id === action.id);
            if (index < 0) {
                return state;
            }
            const next = sections.filter(section => section.id !== action.id);
            let selectedid = state.selectedid;
            if (selectedid === action.id) {
                const neighbour = next[index] ?? next[index - 1];
                selectedid = neighbour ? neighbour.id : null;
            }
            return withSections(next, selectedid);
        }
        case 'theme':
            return {...state, structure: {...state.structure, theme: action.theme}};
        default:
            return state;
    }
};
