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
 * Messages to the user of the mod_newsletter composer, through the core notification modules.
 *
 * @module     mod_newsletter/composer/notify
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {requireAsync} from '@moodle/lms/core/amd';

/** The parts of core/notification used here. */
type NotificationModule = {exception: (problem: unknown) => void};

/** The parts of core/toast used here. */
type ToastModule = {add: (message: string) => void};

/**
 * Show an error, e.g. a failed web service call.
 *
 * @param problem the error
 */
export const showError = (problem: unknown): void => {
    const loaded: Promise<NotificationModule> = requireAsync('core/notification');
    loaded
        .then(notification => notification.exception(problem))
        .catch(() => window.console.error(problem));
};

/**
 * Show a short confirmation.
 *
 * @param message the message
 */
export const showToast = (message: string): void => {
    const loaded: Promise<ToastModule> = requireAsync('core/toast');
    loaded
        .then(toast => toast.add(message))
        .catch(showError);
};
