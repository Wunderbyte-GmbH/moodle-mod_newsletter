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
 * The composer of section issues: sections in order with previews, a palette, the library and the selected section.
 *
 * Mounted through data-react-component="@moodle/lms/mod_newsletter/Composer".
 *
 * @module     mod_newsletter/Composer
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {useId, useReducer, useRef, useState} from 'react';
import {composerReducer, initialState, moveId} from './composer/reducer';
import * as repository from './composer/repository';
import {showError} from './composer/notify';
import SectionToolbar from './composer/SectionToolbar';
import VariantPicker from './composer/VariantPicker';
import SectionPreview from './composer/SectionPreview';
import SectionForm from './composer/SectionForm';
import type {IssueStructure, LibraryItem, SectionSummary, Strings} from './composer/types';

/** Props of the composer. */
export interface ComposerProps {
    issueid: number;
    structure: IssueStructure;
    strings: Strings;
    /** Ready sections of the library, offered for the issue. */
    library?: LibraryItem[];
}

/** Preview heights by section type, used until a frame has measured its content. */
const PREVIEW_HEIGHTS: Record<string, number> = {header: 160, footer: 120, cta: 180};

/**
 * The composer.
 *
 * @param props the props
 */
export default function Composer({issueid, structure, strings, library = []}: ComposerProps) {
    const [state, dispatch] = useReducer(composerReducer, structure, initialState);
    const [versions, setVersions] = useState<Record<number, number>>({});
    const panel = useRef<HTMLDivElement>(null);
    const styleid = useId();

    const {sections, canedit, theme} = state.structure;
    const selected = sections.find(section => section.id === state.selectedid) ?? null;
    const ids = sections.map(section => section.id);

    /** Render a section again. */
    const refresh = (id: number) => setVersions(current => ({...current, [id]: (current[id] ?? 0) + 1}));

    /** Where new sections go: before a footer at the end, else at the end. */
    const newPosition = () => (sections.length && sections[sections.length - 1].type === 'footer' ? sections.length - 1 : -1);

    const updated = (section: SectionSummary) => {
        dispatch({type: 'update', section});
        refresh(section.id);
    };

    const move = (id: number, delta: -1 | 1) => {
        const before = ids;
        const after = moveId(ids, id, delta);
        dispatch({type: 'reorder', ids: after});
        repository.reorderSections(issueid, after).catch(error => {
            dispatch({type: 'reorder', ids: before});
            showError(error);
        });
    };

    const add = (type: string) => {
        const position = newPosition();
        repository.addSection(issueid, type, position, '')
            .then(section => dispatch({type: 'add', section, position}))
            .catch(showError);
    };

    const insertFromLibrary = (librarysectionid: number) => {
        const position = newPosition();
        repository.insertLibrarySection(issueid, librarysectionid, position)
            .then(section => dispatch({type: 'add', section, position}))
            .catch(showError);
    };

    const duplicate = (id: number) => {
        const position = ids.indexOf(id) + 1;
        repository.duplicateSection(id)
            .then(section => dispatch({type: 'add', section, position}))
            .catch(showError);
    };

    const remove = (id: number) => {
        repository.deleteSection(id)
            .then(() => dispatch({type: 'remove', id}))
            .catch(showError);
    };

    /** Show the chosen layout at once, so the radio stays checked, and go back to the old one if saving fails. */
    const changeVariant = (section: SectionSummary, variant: string) => {
        dispatch({type: 'update', section: {...section, variant}});
        repository.updateSectionLayout(section.id, variant, null)
            .then(updated)
            .catch(error => {
                dispatch({type: 'update', section});
                showError(error);
            });
    };

    const changeStyle = (value: string) => {
        repository.setIssueStyle(issueid, value)
            .then(result => {
                dispatch({type: 'theme', theme: result.theme});
                return setVersions(current => Object.fromEntries(ids.map(id => [id, (current[id] ?? 0) + 1])));
            })
            .catch(showError);
    };

    const edit = (id: number) => {
        dispatch({type: 'select', id});
        window.setTimeout(() => panel.current?.scrollIntoView?.({behavior: 'smooth', block: 'start'}), 0);
    };

    return (
        <div className="nl-composer row g-4">
            <div className="col-lg-7">
                <div className="mb-3">
                    <label className="form-label fw-bold" htmlFor={styleid}>{strings.templatestyle}</label>
                    <select
                        id={styleid}
                        className="form-select w-auto"
                        value={theme}
                        disabled={!canedit}
                        onChange={event => changeStyle(event.target.value)}
                    >
                        <option value="">{strings.styledefault}</option>
                        {state.structure.themes.map(option => (
                            <option key={option.name} value={option.name}>{option.label}</option>
                        ))}
                    </select>
                </div>
                <ol className="nl-composer-sections list-unstyled" aria-label={strings.sections}>
                    {sections.map((section, index) => {
                        const isselected = section.id === state.selectedid;
                        return (
                            <li
                                key={section.id}
                                data-sectionid={section.id}
                                aria-current={isselected ? 'true' : undefined}
                                className={`nl-composer-section card mb-3${isselected ? ' border-primary' : ''}`}
                            >
                                <div className="card-header d-flex flex-wrap align-items-center gap-2">
                                    <div
                                        className="nl-composer-section-name flex-grow-1"
                                        onClick={() => dispatch({type: 'select', id: section.id})}
                                    >
                                        <span className="badge bg-secondary me-2">{section.typelabel}</span>
                                        <span>{section.summary}</span>
                                        {section.hasaudience && (
                                            <span className="badge bg-info text-dark ms-2">{strings.audience}</span>
                                        )}
                                    </div>
                                    {canedit && (
                                        <SectionToolbar
                                            label={section.summary}
                                            isFirst={index === 0}
                                            isLast={index === sections.length - 1}
                                            strings={strings}
                                            onEdit={() => edit(section.id)}
                                            onMoveUp={() => move(section.id, -1)}
                                            onMoveDown={() => move(section.id, 1)}
                                            onDuplicate={() => duplicate(section.id)}
                                            onRemove={() => remove(section.id)}
                                        />
                                    )}
                                </div>
                                <SectionPreview
                                    issueid={issueid}
                                    sectionid={section.id}
                                    title={`${strings.preview}: ${section.summary}`}
                                    version={`${theme}-${versions[section.id] ?? 0}`}
                                    height={PREVIEW_HEIGHTS[section.type] ?? 300}
                                />
                            </li>
                        );
                    })}
                </ol>
            </div>
            <div className="col-lg-5">
                {canedit && (
                    <div className="nl-composer-palette mb-4">
                        <div role="group" aria-label={strings.addsection} className="mb-3">
                            <div className="fw-bold mb-2" aria-hidden="true">{strings.addsection}</div>
                            <div className="d-flex flex-wrap gap-2">
                                {state.structure.types.map(type => (
                                    <button
                                        key={type.name}
                                        type="button"
                                        className="btn btn-outline-primary btn-sm"
                                        onClick={() => add(type.name)}
                                    >
                                        {type.label}
                                    </button>
                                ))}
                            </div>
                        </div>
                        <div role="group" aria-label={strings.library}>
                            <div className="fw-bold mb-2" aria-hidden="true">{strings.library}</div>
                            {library.length ? (
                                <div className="d-flex flex-wrap gap-2">
                                    {library.map(item => (
                                        <button
                                            key={item.id}
                                            type="button"
                                            className="btn btn-outline-secondary btn-sm"
                                            title={item.typelabel}
                                            onClick={() => insertFromLibrary(item.id)}
                                        >
                                            {item.title}
                                        </button>
                                    ))}
                                </div>
                            ) : (
                                <div className="text-muted small">{strings.libraryempty}</div>
                            )}
                        </div>
                    </div>
                )}
                <div ref={panel} className="nl-composer-panel">
                    {selected && canedit ? (
                        <div className="card">
                            <div className="card-body">
                                <h3 className="h5">{`${selected.typelabel}: ${selected.summary}`}</h3>
                                <VariantPicker
                                    legend={strings.layout}
                                    variants={selected.variants}
                                    value={selected.variant}
                                    onChange={variant => changeVariant(selected, variant)}
                                />
                                <SectionForm key={selected.id} sectionid={selected.id} onSaved={updated} />
                            </div>
                        </div>
                    ) : (
                        canedit && <div className="text-muted">{strings.selectsection}</div>
                    )}
                </div>
            </div>
        </div>
    );
}
