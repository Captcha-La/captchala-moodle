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
 * Admin settings page for auth_captchala.
 *
 * Loaded by the admin settings tree; `$ADMIN` and `$settings` come from
 * the including code.
 *
 * @package    auth_captchala
 * @copyright  2026 CaptchaLa <supply@captcha.la>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_heading(
        'auth_captchala/heading_credentials',
        get_string('settings_credentials', 'auth_captchala'),
        get_string('settings_credentials_desc', 'auth_captchala')
    ));

    $settings->add(new \auth_captchala\admin\setting_appkey(
        'auth_captchala/app_key',
        get_string('settings_app_key', 'auth_captchala'),
        get_string('settings_app_key_desc', 'auth_captchala'),
        '',
        PARAM_TEXT,
        60
    ));

    $settings->add(new \auth_captchala\admin\setting_appsecret(
        'auth_captchala/app_secret',
        get_string('settings_app_secret', 'auth_captchala'),
        get_string('settings_app_secret_desc', 'auth_captchala'),
        ''
    ));

    $settings->add(new admin_setting_heading(
        'auth_captchala/heading_widget',
        get_string('settings_widget', 'auth_captchala'),
        ''
    ));

    $settings->add(new admin_setting_configselect(
        'auth_captchala/product',
        get_string('settings_product', 'auth_captchala'),
        get_string('settings_product_desc', 'auth_captchala'),
        'bind',
        [
            'bind'  => get_string('settings_product_bind', 'auth_captchala'),
            'popup' => get_string('settings_product_popup', 'auth_captchala'),
            'float' => get_string('settings_product_float', 'auth_captchala'),
            'embed' => get_string('settings_product_embed', 'auth_captchala'),
        ]
    ));

    $settings->add(new admin_setting_configtext(
        'auth_captchala/lang',
        get_string('settings_lang', 'auth_captchala'),
        get_string('settings_lang_desc', 'auth_captchala'),
        'auto',
        PARAM_TEXT,
        16
    ));

    // Forms that already use Moodle's own reCAPTCHA are left to it.
    $corecaptcha = [];
    foreach (['login', 'signup', 'forgot'] as $form) {
        if (\auth_captchala\captcha::core_captcha_active($form)) {
            $corecaptcha[] = get_string('settings_protect_' . $form, 'auth_captchala');
        }
    }
    $protectdesc = get_string('settings_protect_desc', 'auth_captchala');
    if ($corecaptcha) {
        $protectdesc .= \html_writer::div(
            get_string('settings_core_captcha_notice', 'auth_captchala', implode(', ', $corecaptcha)),
            'alert alert-warning mt-2'
        );
    }
    $settings->add(new admin_setting_heading(
        'auth_captchala/heading_protect',
        get_string('settings_protect', 'auth_captchala'),
        $protectdesc
    ));

    foreach (['login', 'signup', 'forgot'] as $form) {
        $settings->add(new admin_setting_configcheckbox(
            'auth_captchala/protect_' . $form,
            get_string('settings_protect_' . $form, 'auth_captchala'),
            get_string('settings_protect_' . $form . '_desc', 'auth_captchala'),
            1
        ));
    }

    $settings->add(new admin_setting_configselect(
        'auth_captchala/outage',
        get_string('settings_outage', 'auth_captchala'),
        get_string('settings_outage_desc', 'auth_captchala'),
        \auth_captchala\captcha::OUTAGE_ADMINS,
        [
            \auth_captchala\captcha::OUTAGE_ADMINS => get_string('settings_outage_admins', 'auth_captchala'),
            \auth_captchala\captcha::OUTAGE_BLOCK => get_string('settings_outage_block', 'auth_captchala'),
            \auth_captchala\captcha::OUTAGE_OPEN => get_string('settings_outage_open', 'auth_captchala'),
        ]
    ));

    $settings->add(new admin_setting_description(
        'auth_captchala/test_connection',
        get_string('settings_test_connection', 'auth_captchala'),
        '<button type="button" class="btn btn-secondary" id="auth_captchala_test_connection">'
            . s(get_string('settings_test_connection_button', 'auth_captchala'))
            . '</button>'
            . '<div id="auth_captchala_test_connection_result" class="mt-2"></div>'
    ));

    // Lazy-load the AMD module that wires up the Test Connection button.
    global $PAGE;
    if ($PAGE instanceof moodle_page) {
        $PAGE->requires->js_call_amd('auth_captchala/settings', 'init');
    }
}
