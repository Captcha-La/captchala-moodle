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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Wires up the "Test connection" button on the auth_captchala settings page.
 *
 * Calls the auth_captchala_test_connection external function through
 * core/ajax, which adds the session key.
 *
 * @module     auth_captchala/settings
 * @copyright  2026 CaptchaLa <supply@captcha.la>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';

/**
 * Current value of an input, or '' when it is missing.
 *
 * @param {string} id Element id.
 * @returns {string}
 */
const readField = (id) => {
    const el = document.getElementById(id);
    return el ? el.value : '';
};

/**
 * Show the result under the button.
 *
 * @param {boolean} ok Whether the test passed.
 * @param {string} message Text to show.
 */
const showResult = (ok, message) => {
    const box = document.getElementById('auth_captchala_test_connection_result');
    if (!box) {
        return;
    }
    box.className = 'alert ' + (ok ? 'alert-success' : 'alert-danger');
    box.textContent = message;
};

/**
 * Run the test with the keys currently in the form.
 *
 * @param {Event} e Click event.
 */
const onClick = (e) => {
    e.preventDefault();
    Ajax.call([{
        methodname: 'auth_captchala_test_connection',
        args: {
            appkey: readField('id_s_auth_captchala_app_key'),
            appsecret: readField('id_s_auth_captchala_app_secret'),
        },
    }])[0].then((response) => {
        showResult(!!response.ok, response.message);
        return null;
    }).catch(Notification.exception);
};

/**
 * Attach the click handler.
 */
export const init = () => {
    const btn = document.getElementById('auth_captchala_test_connection');
    if (btn) {
        btn.addEventListener('click', onClick);
    }
};
