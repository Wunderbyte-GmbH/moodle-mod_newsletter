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
 * Tests for the mod_newsletter issue composer against a mocked backend.
 *
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {render, screen, fireEvent, waitFor, within} from '@testing-library/react';
import Composer from '../src/Composer';
import * as repository from '../src/composer/repository';
import {showError} from '../src/composer/notify';
import {strings, section, structure} from './fixtures';

jest.mock('../src/composer/repository');
jest.mock('../src/composer/notify');

const repo = repository as jest.Mocked<typeof repository>;

/** The summaries of the listed sections, in order. */
const listed = () => within(screen.getByRole('list', {name: strings.sections}))
    .getAllByRole('listitem')
    .map(item => item.getAttribute('data-sectionid'));

const renderComposer = (canedit = true) => render(
    <Composer
        issueid={7}
        structure={structure([section(1, 'intro', 'Welcome'), section(2, 'article', 'Spring workshop')], canedit)}
        strings={strings}
    />
);

/** The dynamic forms the composer created, as a stand-in for core_form/dynamicform. */
let forms: FakeDynamicForm[] = [];

/** Records what the composer does with the server-rendered section form. */
class FakeDynamicForm {
    events = {FORM_SUBMITTED: 'submitted'};
    listeners: Record<string, (event: CustomEvent) => void> = {};
    loads: Record<string, unknown>[] = [];

    constructor(public container: HTMLElement, public formclass: string) {
        forms.push(this);
    }

    addEventListener(type: string, listener: (event: CustomEvent) => void) {
        this.listeners[type] = listener;
    }

    load(args: Record<string, unknown>) {
        this.loads.push(args);
        return Promise.resolve();
    }

    /** Act as if the user saved the form and the server returned the section. */
    submit(detail: unknown) {
        this.listeners[this.events.FORM_SUBMITTED](new CustomEvent('submitted', {detail, cancelable: true}));
    }
}

beforeEach(() => {
    forms = [];
    mockAmdModule('core_form/dynamicform', FakeDynamicForm);
    repo.renderPreview.mockResolvedValue({html: '<p>preview</p>', text: 'preview'});
});

describe('Composer', () => {
    it('lists the sections in order with their type', () => {
        renderComposer();

        expect(listed()).toEqual(['1', '2']);
        const items = within(screen.getByRole('list', {name: strings.sections})).getAllByRole('listitem');
        expect(items[1]).toHaveTextContent('Article');
        expect(items[1]).toHaveTextContent('Spring workshop');
    });

    it('moves a section at once and saves the new order', async() => {
        repo.reorderSections.mockResolvedValue({sectionids: [2, 1]});
        renderComposer();

        fireEvent.click(screen.getByRole('button', {name: 'Move down: Welcome'}));

        expect(listed()).toEqual(['2', '1']);
        await waitFor(() => expect(repo.reorderSections).toHaveBeenCalledWith(7, [2, 1]));
        expect(showError).not.toHaveBeenCalled();
    });

    it('restores the order and reports the error when saving fails', async() => {
        repo.reorderSections.mockRejectedValue(new Error('Network down'));
        renderComposer();

        fireEvent.click(screen.getByRole('button', {name: 'Move down: Welcome'}));

        await waitFor(() => expect(showError).toHaveBeenCalled());
        expect(listed()).toEqual(['1', '2']);
    });

    it('adds a section from the palette at the end and selects it', async() => {
        repo.addSection.mockResolvedValue(section(9, 'article', 'New article'));
        renderComposer();

        fireEvent.click(within(screen.getByRole('group', {name: strings.addsection})).getByRole('button', {name: 'Article'}));

        await waitFor(() => expect(listed()).toEqual(['1', '2', '9']));
        expect(repo.addSection).toHaveBeenCalledWith(7, 'article', -1, '');
        const items = within(screen.getByRole('list', {name: strings.sections})).getAllByRole('listitem');
        expect(items[2]).toHaveAttribute('aria-current', 'true');
    });

    it('removes a section after confirmation', async() => {
        repo.deleteSection.mockResolvedValue({success: true});
        renderComposer();

        fireEvent.click(screen.getByRole('button', {name: 'Remove: Spring workshop'}));
        fireEvent.click(screen.getByRole('button', {name: strings.confirmremove}));

        await waitFor(() => expect(listed()).toEqual(['1']));
        expect(repo.deleteSection).toHaveBeenCalledWith(2);
    });

    it('duplicates a section right after the original', async() => {
        repo.duplicateSection.mockResolvedValue(section(5, 'intro', 'Welcome'));
        renderComposer();

        fireEvent.click(screen.getByRole('button', {name: 'Duplicate: Welcome'}));

        await waitFor(() => expect(listed()).toEqual(['1', '5', '2']));
    });

    it('saves a new layout variant of the selected section', async() => {
        repo.updateSectionLayout.mockResolvedValue({...section(1, 'intro', 'Welcome'), variant: 'boxed'});
        renderComposer();

        fireEvent.click(screen.getByText('Welcome'));
        fireEvent.click(within(screen.getByRole('group', {name: strings.layout})).getByRole('radio', {name: 'Boxed'}));

        await waitFor(() => expect(repo.updateSectionLayout).toHaveBeenCalledWith(1, 'boxed', null));
        expect(within(screen.getByRole('group', {name: strings.layout})).getByRole('radio', {name: 'Boxed'})).toBeChecked();
    });

    it('checks the chosen layout before the server answers', () => {
        repo.updateSectionLayout.mockReturnValue(new Promise(() => undefined));
        renderComposer();

        fireEvent.click(screen.getByText('Welcome'));
        fireEvent.click(within(screen.getByRole('group', {name: strings.layout})).getByRole('radio', {name: 'Boxed'}));

        expect(within(screen.getByRole('group', {name: strings.layout})).getByRole('radio', {name: 'Boxed'})).toBeChecked();
    });

    it('goes back to the old layout when saving it fails', async() => {
        repo.updateSectionLayout.mockRejectedValue(new Error('Saving failed'));
        renderComposer();

        fireEvent.click(screen.getByText('Welcome'));
        fireEvent.click(within(screen.getByRole('group', {name: strings.layout})).getByRole('radio', {name: 'Boxed'}));

        await waitFor(() => expect(showError).toHaveBeenCalled());
        expect(within(screen.getByRole('group', {name: strings.layout})).getByRole('radio', {name: 'Boxed'})).not.toBeChecked();
    });

    it('loads the form of the selected section and shows what was saved', async() => {
        renderComposer();

        fireEvent.click(screen.getByRole('button', {name: 'Edit: Spring workshop'}));

        await waitFor(() => expect(forms).toHaveLength(1));
        expect(forms[0].formclass).toBe('mod_newsletter\\form\\section_form');
        expect(forms[0].container).toHaveAttribute('data-region', 'section-form');
        await waitFor(() => expect(forms[0].loads).toEqual([{sectionid: 2}]));

        forms[0].submit({...section(2, 'article', 'Autumn workshop'), hasaudience: true});

        await waitFor(() => expect(screen.getByText('Autumn workshop')).toBeInTheDocument());
        expect(forms[0].loads).toHaveLength(2);
        expect(repo.renderPreview).toHaveBeenCalledTimes(3);
    });

    it('changes the template style of the issue', async() => {
        repo.setIssueStyle.mockResolvedValue({theme: 'minimal'});
        renderComposer();

        fireEvent.change(screen.getByRole('combobox', {name: strings.templatestyle}), {target: {value: 'minimal'}});

        await waitFor(() => expect(repo.setIssueStyle).toHaveBeenCalledWith(7, 'minimal'));
    });

    it('shows server-rendered previews in sandboxed frames', async() => {
        renderComposer();

        await waitFor(() => expect(repo.renderPreview).toHaveBeenCalledWith(7, 1, 0));
        const frames = document.querySelectorAll('iframe');
        expect(frames.length).toBe(2);
        frames.forEach(frame => {
            // Same origin for images with the user's login; still no scripts, forms or navigation.
            expect(frame.getAttribute('sandbox')).toBe('allow-same-origin');
        });
        await waitFor(() => expect(frames[0].getAttribute('srcdoc')).toContain('preview'));
    });

    it('offers no editing for issues that cannot be changed', () => {
        renderComposer(false);

        expect(screen.queryByRole('group', {name: strings.addsection})).not.toBeInTheDocument();
        expect(screen.queryByRole('button', {name: /^Remove:/})).not.toBeInTheDocument();
        expect(listed()).toEqual(['1', '2']);
    });
});
