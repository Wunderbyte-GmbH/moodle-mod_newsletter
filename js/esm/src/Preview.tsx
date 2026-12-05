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
 * The preview page of a section issue: desktop, mobile or plain text, as one recipient gets it.
 *
 * Mounted through data-react-component="@moodle/lms/mod_newsletter/Preview".
 *
 * @module     mod_newsletter/Preview
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {useEffect, useId, useState} from 'react';
import {renderPreview, sendTestMail} from './composer/repository';
import {showError, showToast} from './composer/notify';
import type {RenderedPreview, Strings} from './composer/types';

/** Props of the preview. */
export interface PreviewProps {
    issueid: number;
    /** Recipients to preview for, the current user first. */
    users: {id: number; name: string}[];
    userid: number;
    strings: Strings;
}

type Mode = 'desktop' | 'mobile' | 'plaintext';

/**
 * The preview.
 *
 * @param props the props
 */
export default function Preview({issueid, users, userid, strings}: PreviewProps) {
    const [mode, setMode] = useState<Mode>('desktop');
    const [user, setUser] = useState(userid);
    const [result, setResult] = useState<RenderedPreview | null>(null);
    const [sending, setSending] = useState(false);
    const userselect = useId();

    useEffect(() => {
        let active = true;
        renderPreview(issueid, 0, user)
            .then(rendered => {
                if (active) {
                    setResult(rendered);
                }
                return rendered;
            })
            .catch(showError);
        return () => {
            active = false;
        };
    }, [issueid, user]);

    const send = () => {
        setSending(true);
        sendTestMail(issueid)
            .then(() => showToast(strings.testmailsent))
            .catch(showError)
            .finally(() => setSending(false));
    };

    return (
        <div className="nl-preview">
            <div className="d-flex flex-wrap align-items-end gap-3 mb-3">
                <div>
                    <label className="form-label" htmlFor={userselect}>{strings.previewas}</label>
                    <select
                        id={userselect}
                        className="form-select"
                        value={user}
                        onChange={event => setUser(Number(event.target.value))}
                    >
                        {users.map(option => <option key={option.id} value={option.id}>{option.name}</option>)}
                    </select>
                </div>
                <div className="btn-group" role="group" aria-label={strings.preview}>
                    {(['desktop', 'mobile', 'plaintext'] as Mode[]).map(option => (
                        <button
                            key={option}
                            type="button"
                            className={`btn ${mode === option ? 'btn-primary' : 'btn-outline-primary'}`}
                            aria-pressed={mode === option}
                            onClick={() => setMode(option)}
                        >
                            {strings[option]}
                        </button>
                    ))}
                </div>
                <button type="button" className="btn btn-secondary" disabled={sending} onClick={send}>
                    {strings.sendtestmail}
                </button>
            </div>
            {mode === 'plaintext' ? (
                <pre
                    data-region="preview-text"
                    className="nl-preview-text border rounded p-3 bg-light"
                    style={{whiteSpace: 'pre-wrap'}}
                >
                    {result?.text ?? ''}
                </pre>
            ) : (
                <iframe
                    name="nl-preview"
                    title={strings.preview}
                    sandbox="allow-same-origin"
                    srcDoc={result?.html ?? ''}
                    className="nl-preview-frame d-block border rounded mx-auto"
                    style={{width: mode === 'mobile' ? 375 : '100%', height: '75vh'}}
                />
            )}
        </div>
    );
}
