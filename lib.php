<?php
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
 * Callbacks that add CaptchaLa to Moodle's self-registration and
 * forgotten-password forms. Moodle calls these for every installed plugin
 * that defines them, whichever authentication method handles the signup.
 *
 * @package    auth_captchala
 * @copyright  2026 CaptchaLa <supply@captcha.la>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Add the widget to the signup form (login/signup.php).
 *
 * @param MoodleQuickForm $mform
 */
function auth_captchala_extend_signup_form($mform) {
    if (!\auth_captchala\captcha::enabled('signup')) {
        return;
    }
    \auth_captchala\captcha::add_form_widget($mform, \Captchala\Cms\Action::REGISTER);
}

/**
 * Check the signup form's pass token.
 *
 * @param array $data
 * @return array field => error
 */
function auth_captchala_validate_extend_signup_form($data) {
    if (!\auth_captchala\captcha::enabled('signup')) {
        return [];
    }
    $error = \auth_captchala\captcha::check();
    return $error === null ? [] : ['captchala_widget' => $error];
}

/**
 * Add the widget to the forgotten password form (login/forgot_password.php).
 *
 * @param MoodleQuickForm $mform
 */
function auth_captchala_extend_forgot_password_form($mform) {
    if (!\auth_captchala\captcha::enabled('forgot')) {
        return;
    }
    // The extension point comes before the form's fields: show the widget above the Search button.
    \auth_captchala\captcha::add_form_widget($mform, \Captchala\Cms\Action::LOST_PASSWORD, true);
}

/**
 * Check the forgotten password form's pass token.
 *
 * @param array $data
 * @return array field => error
 */
function auth_captchala_validate_extend_forgot_password_form($data) {
    if (!\auth_captchala\captcha::enabled('forgot')) {
        return [];
    }
    $error = \auth_captchala\captcha::check();
    return $error === null ? [] : ['captchala_widget' => $error];
}
