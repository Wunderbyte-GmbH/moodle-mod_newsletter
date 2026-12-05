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
 * A server-rendered section or issue in a sandboxed frame. The frame runs no scripts; it keeps the
 * origin of the page, so images of the newsletter load with the user's login and the frame can be measured.
 *
 * @module     mod_newsletter/composer/SectionPreview
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {useEffect, useState, type SyntheticEvent} from 'react';
import {renderPreview} from './repository';
import {showError} from './notify';

/** Props of a section preview. */
export interface SectionPreviewProps {
    issueid: number;
    sectionid: number;
    title: string;
    /** Rendered again when this changes, e.g. after saving. */
    version: string;
    /** Height until the content is measured. */
    height: number;
}

/**
 * The preview of one section.
 *
 * @param props the props
 */
export default function SectionPreview({issueid, sectionid, title, version, height}: SectionPreviewProps) {
    const [html, setHtml] = useState('');
    const [measured, setMeasured] = useState(0);

    /**
     * Fit the frame to its content once it has loaded.
     *
     * @param event the load event of the frame
     */
    const fit = (event: SyntheticEvent<HTMLIFrameElement>) => {
        const content = event.currentTarget.contentDocument?.documentElement;
        if (content && content.scrollHeight > 0) {
            setMeasured(content.scrollHeight);
        }
    };

    useEffect(() => {
        let active = true;
        renderPreview(issueid, sectionid, 0)
            .then(result => {
                if (active) {
                    setHtml(result.html);
                }
                return result;
            })
            .catch(showError);
        return () => {
            active = false;
        };
    }, [issueid, sectionid, version]);

    return (
        <iframe
            className="nl-composer-preview d-block w-100 border-0"
            title={title}
            sandbox="allow-same-origin"
            srcDoc={html}
            onLoad={fit}
            style={{height: measured || height}}
        />
    );
}
