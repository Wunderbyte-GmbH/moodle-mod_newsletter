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
 * Tests for the section toolbar and the variant picker of the mod_newsletter composer.
 *
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {render, screen, fireEvent} from '@testing-library/react';
import SectionToolbar from '../src/composer/SectionToolbar';
import VariantPicker from '../src/composer/VariantPicker';
import {strings} from './fixtures';

describe('SectionToolbar', () => {
    const handlers = () => ({
        onEdit: jest.fn(),
        onMoveUp: jest.fn(),
        onMoveDown: jest.fn(),
        onDuplicate: jest.fn(),
        onRemove: jest.fn(),
    });

    it('labels every button with the action and the section', () => {
        render(<SectionToolbar label="Spring workshop" isFirst={false} isLast={false} strings={strings} {...handlers()} />);
        for (const action of ['Edit', 'Move up', 'Move down', 'Duplicate', 'Remove']) {
            expect(screen.getByRole('button', {name: `${action}: Spring workshop`})).toBeInTheDocument();
        }
    });

    it('cannot move the first section up or the last one down', () => {
        const {rerender} = render(
            <SectionToolbar label="A" isFirst={true} isLast={false} strings={strings} {...handlers()} />
        );
        expect(screen.getByRole('button', {name: 'Move up: A'})).toBeDisabled();
        expect(screen.getByRole('button', {name: 'Move down: A'})).toBeEnabled();

        rerender(<SectionToolbar label="A" isFirst={false} isLast={true} strings={strings} {...handlers()} />);
        expect(screen.getByRole('button', {name: 'Move up: A'})).toBeEnabled();
        expect(screen.getByRole('button', {name: 'Move down: A'})).toBeDisabled();
    });

    it('calls the handler of each button', () => {
        const h = handlers();
        render(<SectionToolbar label="A" isFirst={false} isLast={false} strings={strings} {...h} />);
        fireEvent.click(screen.getByRole('button', {name: 'Edit: A'}));
        fireEvent.click(screen.getByRole('button', {name: 'Move up: A'}));
        fireEvent.click(screen.getByRole('button', {name: 'Move down: A'}));
        fireEvent.click(screen.getByRole('button', {name: 'Duplicate: A'}));
        expect(h.onEdit).toHaveBeenCalledTimes(1);
        expect(h.onMoveUp).toHaveBeenCalledTimes(1);
        expect(h.onMoveDown).toHaveBeenCalledTimes(1);
        expect(h.onDuplicate).toHaveBeenCalledTimes(1);
    });

    it('asks before removing', () => {
        const h = handlers();
        render(<SectionToolbar label="A" isFirst={false} isLast={false} strings={strings} {...h} />);

        fireEvent.click(screen.getByRole('button', {name: 'Remove: A'}));
        expect(h.onRemove).not.toHaveBeenCalled();

        fireEvent.click(screen.getByRole('button', {name: 'Yes, remove'}));
        expect(h.onRemove).toHaveBeenCalledTimes(1);
    });

    it('can cancel removing', () => {
        const h = handlers();
        render(<SectionToolbar label="A" isFirst={false} isLast={false} strings={strings} {...h} />);

        fireEvent.click(screen.getByRole('button', {name: 'Remove: A'}));
        fireEvent.click(screen.getByRole('button', {name: 'Cancel'}));

        expect(h.onRemove).not.toHaveBeenCalled();
        expect(screen.queryByRole('button', {name: 'Yes, remove'})).not.toBeInTheDocument();
    });
});

describe('VariantPicker', () => {
    const variants = [{id: 'imageleft', label: 'Image left'}, {id: 'card', label: 'Card'}];

    it('shows the variants as a radio group with the current one checked', () => {
        render(<VariantPicker legend="Layout" variants={variants} value="card" onChange={jest.fn()} />);

        expect(screen.getByRole('group', {name: 'Layout'})).toBeInTheDocument();
        expect(screen.getByRole('radio', {name: 'Card'})).toBeChecked();
        expect(screen.getByRole('radio', {name: 'Image left'})).not.toBeChecked();
    });

    it('reports the chosen variant', () => {
        const onChange = jest.fn();
        render(<VariantPicker legend="Layout" variants={variants} value="card" onChange={onChange} />);

        fireEvent.click(screen.getByRole('radio', {name: 'Image left'}));

        expect(onChange).toHaveBeenCalledWith('imageleft');
    });

    it('is hidden for types with a single variant', () => {
        const {container} = render(
            <VariantPicker legend="Layout" variants={[{id: 'default', label: 'Default'}]} value="default" onChange={jest.fn()} />
        );
        expect(container).toBeEmptyDOMElement();
    });
});
