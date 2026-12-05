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
 * The buttons of a section in the composer: edit, move, duplicate and remove after confirmation.
 *
 * @module     mod_newsletter/composer/SectionToolbar
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {useState} from 'react';
import type {Strings} from './types';

/** Props of the section toolbar. */
export interface SectionToolbarProps {
    /** Name of the section, part of each button label. */
    label: string;
    isFirst: boolean;
    isLast: boolean;
    strings: Strings;
    onEdit: () => void;
    onMoveUp: () => void;
    onMoveDown: () => void;
    onDuplicate: () => void;
    onRemove: () => void;
}

/**
 * The toolbar of one section.
 *
 * @param props the props
 */
export default function SectionToolbar(props: SectionToolbarProps) {
    const {label, isFirst, isLast, strings} = props;
    const [confirming, setConfirming] = useState(false);
    const name = (action: string) => `${strings[action]}: ${label}`;

    if (confirming) {
        return (
            <div className="nl-composer-toolbar d-flex flex-wrap align-items-center gap-2" role="group" aria-label={name('remove')}>
                <span>{strings.removequestion}</span>
                <button
                    type="button"
                    className="btn btn-sm btn-danger"
                    onClick={() => {
                        setConfirming(false);
                        props.onRemove();
                    }}
                >
                    {strings.confirmremove}
                </button>
                <button type="button" className="btn btn-sm btn-secondary" onClick={() => setConfirming(false)}>
                    {strings.cancel}
                </button>
            </div>
        );
    }

    const button = (action: string, icon: string, onClick: () => void, disabled = false) => (
        <button
            type="button"
            className="btn btn-sm btn-outline-secondary"
            aria-label={name(action)}
            title={strings[action]}
            disabled={disabled}
            onClick={onClick}
        >
            <i className={`fa ${icon}`} aria-hidden="true"></i>
        </button>
    );

    return (
        <div className="nl-composer-toolbar btn-group" role="group" aria-label={label}>
            {button('edit', 'fa-pen', props.onEdit)}
            {button('moveup', 'fa-arrow-up', props.onMoveUp, isFirst)}
            {button('movedown', 'fa-arrow-down', props.onMoveDown, isLast)}
            {button('duplicate', 'fa-copy', props.onDuplicate)}
            {button('remove', 'fa-trash', () => setConfirming(true))}
        </div>
    );
}
