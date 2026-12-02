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
 * Starts the CaptchaLa widget on a protected form.
 *
 * The page loads the CaptchaLa loader script; this module waits for it,
 * creates the widget and puts the pass token into the form's
 * captchala_token field. On the login form (a template without an
 * extension point) it also places the widget, or a notice when no widget
 * can be shown, above the login button.
 *
 * @module     auth_captchala/widget
 * @copyright  2026 CaptchaLa <supply@captcha.la>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const FIELD = 'captchala_token';
const SUBMIT = 'button[type=submit],input[type=submit],button:not([type])';
const LOGIN_FORM = 'form#login, form.login-form, form[action*="login/index.php"]';

/**
 * The login form and its login button.
 *
 * @returns {{form: HTMLFormElement|null, button: HTMLElement|null}}
 */
const loginForm = () => {
    const form = document.querySelector(LOGIN_FORM);
    const button = form ? form.querySelector('#loginbtn, button[type=submit], input[type=submit]') : null;
    return {form, button};
};

/**
 * Put a node into the login form, above the login button.
 *
 * @param {HTMLElement} node
 * @returns {boolean} false when there is no login form
 */
const placeInLogin = (node) => {
    const {form, button} = loginForm();
    if (!form) {
        return false;
    }
    if (button) {
        button.parentNode.insertBefore(node, button);
    } else {
        form.appendChild(node);
    }
    return true;
};

/**
 * First submit button of a form, outside the widget.
 *
 * @param {HTMLFormElement} form
 * @param {HTMLElement} widget
 * @returns {HTMLElement|null}
 */
const findSubmit = (form, widget) => {
    const buttons = Array.prototype.filter.call(form.querySelectorAll(SUBMIT), (b) => !widget.contains(b));
    return buttons[0] || null;
};

/**
 * Move the widget's form row to just above the row of the submit button
 * (forms whose extension point comes before their fields).
 *
 * @param {HTMLElement} widget
 */
const moveAboveSubmit = (widget) => {
    const form = widget.closest('form');
    const row = widget.closest('.fitem') || widget.closest('.form-group');
    const button = form ? findSubmit(form, widget) : null;
    const target = button ? (button.closest('.fitem') || button.closest('.form-group')) : null;
    if (!row || !target || row === target || row.contains(target)) {
        return;
    }
    target.parentNode.insertBefore(row, target);
};

/**
 * Hidden input carrying the name and value of the clicked submit button
 * (form.submit() does not send it).
 *
 * @param {HTMLFormElement} form
 * @returns {HTMLInputElement}
 */
const submitterField = (form) => {
    let field = form.querySelector('input[data-captchala-submitter]');
    if (!field) {
        field = document.createElement('input');
        field.type = 'hidden';
        field.setAttribute('data-captchala-submitter', '1');
        form.appendChild(field);
    }
    return field;
};

/**
 * Forms with more than one submit button (the forgotten password form
 * searches by user name or by email address): the widget is bound to one
 * button, a click on another one goes through it so the challenge runs,
 * and the clicked button's name and value are sent with the form. Cancel
 * buttons submit as usual (Moodle does not validate a cancelled form).
 *
 * @param {HTMLFormElement} form
 * @param {HTMLElement} widget
 * @param {HTMLElement} main the button the widget is bound to
 */
const relaySubmitButtons = (form, widget, main) => {
    const all = Array.prototype.filter.call(form.querySelectorAll('button,input'),
        (b) => !widget.contains(b) && b.matches(SUBMIT));
    if (all.length < 2) {
        return;
    }
    let relaying = false;
    form.addEventListener('click', (e) => {
        const b = e.target && e.target.closest ? e.target.closest('button,input') : null;
        if (!b || all.indexOf(b) < 0) {
            return;
        }
        if (relaying) {
            relaying = false;
            return;
        }
        if (b.name === 'cancel' || b.hasAttribute('data-skip-validation') || b.hasAttribute('formnovalidate')) {
            return;
        }
        const field = submitterField(form);
        if (b.name) {
            field.name = b.name;
            field.value = b.value || '';
        } else {
            field.removeAttribute('name');
        }
        if (b !== main) {
            e.preventDefault();
            e.stopImmediatePropagation();
            relaying = true;
            main.click();
        }
    }, true);
};

/**
 * Wait until the CaptchaLa loader script has run.
 *
 * @returns {Promise}
 */
const loaderReady = () => new Promise((resolve) => {
    const check = () => {
        if (window.loadCaptchala) {
            resolve();
        } else {
            setTimeout(check, 50);
        }
    };
    check();
});

/**
 * Create the widget in element `widget` of form `form`.
 *
 * @param {HTMLElement} widget
 * @param {HTMLFormElement|null} form
 * @param {Object} config
 */
const start = (widget, form, config) => {
    window.loadCaptchala(() => {
        if (!window.Captchala || !window.Captchala.init) {
            return;
        }
        let hidden = form ? form.querySelector('input[name="' + FIELD + '"]') : null;
        if (!hidden && form) {
            hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = FIELD;
            form.appendChild(hidden);
        }
        const options = {
            appKey: config.appkey,
            serverToken: config.servertoken,
            action: config.action,
            product: config.product,
        };
        if (config.lang) {
            options.lang = config.lang;
        }
        const button = form ? findSubmit(form, widget) : null;
        const instance = window.Captchala.init(options).onSuccess((result) => {
            if (hidden) {
                hidden.value = result ? (result.token || '') : '';
            }
            widget.dispatchEvent(new CustomEvent('captchala:success', {bubbles: true, detail: result}));
            if (!form || config.product !== 'bind' || form.dataset.captchalaSubmitted === '1') {
                return;
            }
            setTimeout(() => {
                form.dataset.captchalaSubmitted = '1';
                if (button && button.name && !form.querySelector('input[data-captchala-submitter]')) {
                    const field = submitterField(form);
                    field.name = button.name;
                    field.value = button.value || '';
                }
                HTMLFormElement.prototype.submit.call(form);
            }, 120);
        }).onError((error) => {
            widget.dispatchEvent(new CustomEvent('captchala:error', {bubbles: true, detail: error}));
        });
        if (config.product === 'bind' && button) {
            instance.bindTo(button);
            relaySubmitButtons(form, widget, button);
        } else {
            instance.appendTo('#' + widget.id);
        }
        // Buttons the widget adds must never submit the form.
        const neuter = () => widget.querySelectorAll('button:not([type])').forEach((b) => {
            b.type = 'button';
        });
        neuter();
        new MutationObserver(neuter).observe(widget, {childList: true, subtree: true});
    });
};

/**
 * Start the widget.
 *
 * @param {Object} config
 * @param {string} config.elementid id of the widget element
 * @param {string} config.appkey CaptchaLa app key
 * @param {string} config.servertoken single-use server token
 * @param {string} config.action CaptchaLa action
 * @param {string} config.product widget mode (bind, popup, float, embed)
 * @param {string} config.lang language tag, '' for the SDK default
 * @param {string} config.place 'login' (create it in the login form), 'abovesubmit' or ''
 */
export const init = (config) => {
    let widget = document.getElementById(config.elementid);
    if (!widget && config.place === 'login') {
        widget = document.createElement('div');
        widget.id = config.elementid;
        widget.className = 'auth_captchala-widget mb-3';
        if (!placeInLogin(widget)) {
            return;
        }
    }
    if (!widget || widget.getAttribute('data-captchala-bound') === '1') {
        return;
    }
    widget.setAttribute('data-captchala-bound', '1');
    if (config.place === 'abovesubmit') {
        moveAboveSubmit(widget);
    }
    const form = widget.closest('form');
    loaderReady().then(() => start(widget, form, config)).catch(() => null);
};

/**
 * Login form: show why no CAPTCHA is shown, above the login button.
 *
 * @param {string} message plain text
 */
export const notice = (message) => {
    const box = document.createElement('div');
    box.className = 'auth_captchala-unavailable alert alert-warning';
    box.setAttribute('role', 'alert');
    box.textContent = message;
    placeInLogin(box);
};
