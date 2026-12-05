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
 * A server-rendered section or issue in a sandboxed frame: no scripts, no access to the page.
 *
 * @module     mod_newsletter/composer/SectionPreview
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {useEffect, useState} from 'react';
import {renderPreview} from './repository';
import {showError} from './notify';

/** Props of a section preview. */
export interface SectionPreviewProps {
    issueid: number;
    sectionid: number;
    title: string;
    /** Rendered again when this changes, e.g. after saving. */
    version: string;
    height: number;
}

/**
 * The preview of one section.
 *
 * @param props the props
 */
export default function SectionPreview({issueid, sectionid, title, version, height}: SectionPreviewProps) {
    const [html, setHtml] = useState('');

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
            sandbox=""
            srcDoc={html}
            style={{height}}
        />
    );
}
