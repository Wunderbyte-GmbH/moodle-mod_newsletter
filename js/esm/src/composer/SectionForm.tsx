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
 * The content and audience form of a section: a core dynamic form rendered by the server.
 *
 * @module     mod_newsletter/composer/SectionForm
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {useEffect, useRef} from 'react';
import {requireAsync} from '@moodle/lms/core/amd';
import {showError} from './notify';
import type {SectionSummary} from './types';

/** The parts of core_form/dynamicform the composer uses. */
interface DynamicForm {
    events: {FORM_SUBMITTED: string};
    addEventListener: (type: string, listener: (event: CustomEvent) => void) => void;
    load: (args: Record<string, unknown>) => Promise<unknown>;
}

/** The core_form/dynamicform class. */
type DynamicFormClass = new (element: HTMLElement, formclass: string) => DynamicForm;

/** Props of the section form. */
export interface SectionFormProps {
    sectionid: number;
    onSaved: (section: SectionSummary) => void;
}

/**
 * The form of one section; it loads again after each save.
 *
 * @param props the props
 */
export default function SectionForm({sectionid, onSaved}: SectionFormProps) {
    const container = useRef<HTMLDivElement>(null);
    const saved = useRef(onSaved);
    saved.current = onSaved;

    useEffect(() => {
        let active = true;
        const reload = (form: DynamicForm) => {
            form.load({sectionid}).catch(showError);
        };
        const loaded: Promise<DynamicFormClass> = requireAsync('core_form/dynamicform');
        loaded
            .then(DynamicFormModule => {
                if (!active || !container.current) {
                    return null;
                }
                const form = new DynamicFormModule(container.current, 'mod_newsletter\\form\\section_form');
                form.addEventListener(form.events.FORM_SUBMITTED, event => {
                    event.preventDefault();
                    saved.current(event.detail as SectionSummary);
                    reload(form);
                });
                reload(form);
                return form;
            })
            .catch(showError);
        return () => {
            active = false;
        };
    }, [sectionid]);

    return <div ref={container} data-region="section-form" className="nl-composer-form" />;
}
