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
 * Tests for the composer state reducer of mod_newsletter.
 *
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {composerReducer, initialState, moveId} from '../src/composer/reducer';
import type {IssueStructure, SectionSummary} from '../src/composer/types';

const section = (id: number, type = 'intro'): SectionSummary => ({
    id,
    type,
    typelabel: type,
    variant: 'plain',
    variants: [{id: 'plain', label: 'Plain'}, {id: 'boxed', label: 'Boxed'}],
    hasaudience: false,
    summary: `Section ${id}`,
    sourceid: 0,
});

const structure = (ids: number[]): IssueStructure => ({
    issueid: 7,
    title: 'December issue',
    theme: '',
    themes: [{name: 'classic', label: 'Classic'}, {name: 'fresh', label: 'Fresh'}],
    types: [{name: 'intro', label: 'Intro text'}],
    sections: ids.map(id => section(id)),
    canedit: true,
});

const ids = (state: ReturnType<typeof initialState>) => state.structure.sections.map(s => s.id);

describe('moveId', () => {
    it('moves an id up and down', () => {
        expect(moveId([1, 2, 3], 2, -1)).toEqual([2, 1, 3]);
        expect(moveId([1, 2, 3], 2, 1)).toEqual([1, 3, 2]);
    });

    it('keeps the order at the edges and for unknown ids', () => {
        expect(moveId([1, 2, 3], 1, -1)).toEqual([1, 2, 3]);
        expect(moveId([1, 2, 3], 3, 1)).toEqual([1, 2, 3]);
        expect(moveId([1, 2, 3], 9, 1)).toEqual([1, 2, 3]);
    });
});

describe('composerReducer', () => {
    it('starts without a selection', () => {
        const state = initialState(structure([1, 2]));
        expect(state.selectedid).toBeNull();
        expect(ids(state)).toEqual([1, 2]);
    });

    it('inserts an added section at its position and selects it', () => {
        const state = composerReducer(initialState(structure([1, 2])), {type: 'add', section: section(5), position: 1});
        expect(ids(state)).toEqual([1, 5, 2]);
        expect(state.selectedid).toBe(5);
    });

    it('appends an added section for position -1', () => {
        const state = composerReducer(initialState(structure([1, 2])), {type: 'add', section: section(5), position: -1});
        expect(ids(state)).toEqual([1, 2, 5]);
    });

    it('replaces an updated section', () => {
        const updated = {...section(2), variant: 'boxed', hasaudience: true};
        const state = composerReducer(initialState(structure([1, 2])), {type: 'update', section: updated});
        expect(state.structure.sections[1].variant).toBe('boxed');
        expect(state.structure.sections[1].hasaudience).toBe(true);
    });

    it('reorders by ids', () => {
        const state = composerReducer(initialState(structure([1, 2, 3])), {type: 'reorder', ids: [3, 1, 2]});
        expect(ids(state)).toEqual([3, 1, 2]);
    });

    it('ignores a reorder that is not a permutation of the sections', () => {
        const before = initialState(structure([1, 2, 3]));
        expect(composerReducer(before, {type: 'reorder', ids: [1, 2]})).toBe(before);
        expect(composerReducer(before, {type: 'reorder', ids: [1, 2, 2]})).toBe(before);
        expect(composerReducer(before, {type: 'reorder', ids: [1, 2, 9]})).toBe(before);
    });

    it('moves the selection to the next section when the selected one is removed', () => {
        let state = composerReducer(initialState(structure([1, 2, 3])), {type: 'select', id: 2});
        state = composerReducer(state, {type: 'remove', id: 2});
        expect(ids(state)).toEqual([1, 3]);
        expect(state.selectedid).toBe(3);

        state = composerReducer(state, {type: 'select', id: 3});
        state = composerReducer(state, {type: 'remove', id: 3});
        expect(state.selectedid).toBe(1);

        state = composerReducer(state, {type: 'remove', id: 1});
        expect(state.selectedid).toBeNull();
    });

    it('keeps the selection when another section is removed', () => {
        let state = composerReducer(initialState(structure([1, 2, 3])), {type: 'select', id: 1});
        state = composerReducer(state, {type: 'remove', id: 3});
        expect(state.selectedid).toBe(1);
    });

    it('changes the issue style', () => {
        const state = composerReducer(initialState(structure([1])), {type: 'theme', theme: 'classic'});
        expect(state.structure.theme).toBe('classic');
    });

    it('replaces everything on load', () => {
        let state = composerReducer(initialState(structure([1, 2])), {type: 'select', id: 2});
        state = composerReducer(state, {type: 'load', structure: structure([4])});
        expect(ids(state)).toEqual([4]);
        expect(state.selectedid).toBeNull();
    });
});
