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
 * Choice of the layout variant of a section, as a radio group.
 *
 * @module     mod_newsletter/composer/VariantPicker
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {useId} from 'react';
import type {Variant} from './types';

/** Props of the variant picker. */
export interface VariantPickerProps {
    legend: string;
    variants: Variant[];
    value: string;
    onChange: (variant: string) => void;
}

/**
 * The variants of a section type; nothing for types with a single variant.
 *
 * @param props the props
 */
export default function VariantPicker({legend, variants, value, onChange}: VariantPickerProps) {
    const name = useId();
    if (variants.length < 2) {
        return null;
    }
    return (
        <fieldset className="nl-composer-variants mb-3">
            <legend className="fs-6 fw-bold">{legend}</legend>
            <div className="d-flex flex-wrap gap-3">
                {variants.map(variant => {
                    const id = `${name}-${variant.id}`;
                    return (
                        <div className="form-check" key={variant.id}>
                            <input
                                className="form-check-input"
                                type="radio"
                                id={id}
                                name={name}
                                value={variant.id}
                                checked={variant.id === value}
                                onChange={() => onChange(variant.id)}
                            />
                            <label className="form-check-label" htmlFor={id}>{variant.label}</label>
                        </div>
                    );
                })}
            </div>
        </fieldset>
    );
}
