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
 * English language strings for auth_captchala.
 *
 * @package    auth_captchala
 * @category   string
 * @copyright  2026 CaptchaLa <supply@captcha.la>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['auth_captchaladescription'] = 'CaptchaLa is a privacy-first CAPTCHA service. This plugin adds a CaptchaLa challenge to the login form (when enabled under Manage authentication), the self-registration form and the forgotten password form. It does not authenticate users itself.';
$string['error_app_disabled'] = 'CAPTCHA is currently disabled for this site.';
$string['error_config_missing'] = 'CAPTCHA is not configured for this site. Contact the site owner.';
$string['error_empty'] = 'Please complete the CAPTCHA verification.';
$string['error_generic'] = 'CAPTCHA verification did not pass. Please try again.';
$string['error_invalid_action'] = 'CAPTCHA verification did not pass. Please try again.';
$string['error_invalid_app_key'] = 'CAPTCHA configuration error - please contact the site owner.';
$string['error_invalid_app_secret'] = 'CAPTCHA configuration error - please contact the site owner.';
$string['error_rate_limit_exceeded'] = 'Too many CAPTCHA attempts. Please wait a moment.';
$string['error_request_failed'] = 'CAPTCHA service is temporarily unavailable. Please try again shortly.';
$string['error_service_unavailable'] = 'CAPTCHA service is temporarily unavailable. Please try again shortly.';
$string['error_token_action_mismatch'] = 'CAPTCHA was solved for a different action. Please refresh.';
$string['error_token_consumed'] = 'CAPTCHA token already used. Please refresh and try again.';
$string['error_token_expired'] = 'CAPTCHA token expired. Please refresh and try again.';
$string['error_token_ip_mismatch'] = 'CAPTCHA was solved from a different network. Please refresh.';
$string['error_token_uid_mismatch'] = 'CAPTCHA was not solved by the expected user.';
$string['pluginname'] = 'CaptchaLa';
$string['privacy:metadata:captchala'] = 'The CAPTCHA on the protected forms (login, self-registration and forgotten password) is provided by the external CaptchaLa service. While the challenge runs, the visitor\'s browser exchanges data with CaptchaLa directly; when the form is submitted, Moodle sends the resulting one-time token to CaptchaLa to check it. No Moodle user name, email address or user ID is sent, and the plugin stores nothing in Moodle.';
$string['privacy:metadata:captchala:action'] = 'Which kind of form the challenge is for (login, sign-up or password reset).';
$string['privacy:metadata:captchala:browserinfo'] = 'Browser and device characteristics, such as screen size and language, used to tell people from automated software.';
$string['privacy:metadata:captchala:interaction'] = 'The visitor\'s answer to the challenge.';
$string['privacy:metadata:captchala:ipaddress'] = 'The IP address of the visitor\'s device, seen by CaptchaLa when the browser loads and answers the challenge. Moodle does not send it.';
$string['privacy:metadata:captchala:token'] = 'The one-time CAPTCHA token from the submitted form, sent by Moodle together with the site\'s CaptchaLa app key and secret.';
$string['privacy:metadata:captchala:useragent'] = 'The browser\'s user agent string.';
$string['settings_app_key'] = 'App key';
$string['settings_app_key_desc'] = 'Public key used by the widget. Required.';
$string['settings_app_secret'] = 'App secret';
$string['settings_app_secret_desc'] = 'Used only by the server to check tokens. It is never sent to the browser.';
$string['settings_core_captcha_notice'] = 'Moodle\'s own reCAPTCHA is turned on for: {$a}. CaptchaLa is not added to these forms; turn reCAPTCHA off for them to use CaptchaLa.';
$string['settings_credentials'] = 'Credentials';
$string['settings_credentials_desc'] = 'A CaptchaLa account is required. Sign up at https://dash.captcha.la/ (a free plan is available) and copy the app key and secret of your site from the dashboard.';
$string['settings_keys_rejected'] = 'CaptchaLa did not accept this app key and secret (error: {$a}). Copy both again from https://dash.captcha.la/. They were not saved.';
$string['settings_lang'] = 'Language';
$string['settings_lang_desc'] = 'BCP 47 language tag (for example ja or pt-BR), or "auto" to use the language the page is shown in.';
$string['settings_outage'] = 'When CaptchaLa cannot be used';
$string['settings_outage_admins'] = 'Only site administrators can sign in (recommended)';
$string['settings_outage_block'] = 'Refuse all protected forms';
$string['settings_outage_desc'] = 'What the protected forms do while no CAPTCHA can be shown: CaptchaLa cannot be reached, the keys are wrong, or the plan does not allow more checks. A missing or failed CAPTCHA is always refused while CaptchaLa works. "Only site administrators can sign in" (the default) lets accounts that are site administrators sign in with their password alone, so you can fix the settings; everyone else, and the sign-up and forgotten password forms, wait until CaptchaLa is back. "Refuse" refuses every protected form (recover with the command line, see the README). "Allow without CAPTCHA" lets every protected form through unchecked while the problem lasts: bots are not stopped then.';
$string['settings_outage_open'] = 'Allow without CAPTCHA (not recommended)';
$string['settings_product'] = 'Widget mode';
$string['settings_product_bind'] = 'Bind to submit button';
$string['settings_product_desc'] = 'How the challenge appears in the form. "Bind to submit button" starts the challenge when the form\'s submit button is clicked; the other modes show it in a pop-up dialog, as a floating button or inline in the form.';
$string['settings_product_embed'] = 'Inline embed';
$string['settings_product_float'] = 'Floating button';
$string['settings_product_popup'] = 'Pop-up dialog';
$string['settings_protect'] = 'Protected forms';
$string['settings_protect_desc'] = 'Choose which forms require a CaptchaLa challenge.';
$string['settings_protect_forgot'] = 'Forgotten password form';
$string['settings_protect_forgot_desc'] = 'Adds CaptchaLa to the forgotten password form (/login/forgot_password.php).';
$string['settings_protect_login'] = 'Login form';
$string['settings_protect_login_desc'] = 'Adds CaptchaLa to the login form. Takes effect when the CaptchaLa plugin is enabled under Site administration > Plugins > Authentication > Manage authentication.';
$string['settings_protect_signup'] = 'Self-registration form';
$string['settings_protect_signup_desc'] = 'Adds CaptchaLa to the self-registration form (/login/signup.php), whichever self-registration method is used.';
$string['settings_test_connection'] = 'Test connection';
$string['settings_test_connection_button'] = 'Test connection';
$string['settings_widget'] = 'Widget';
$string['test_connection_failure'] = 'Connection failed: {$a}';
$string['test_connection_success'] = 'Connection OK.';
$string['unavailable_block'] = 'The CAPTCHA could not be loaded, so this form cannot be used right now. Please try again later.';
$string['unavailable_login_admins'] = 'The CAPTCHA could not be loaded. Until it is back, only site administrators can sign in. Please try again later.';
$string['unavailable_open'] = 'The CAPTCHA could not be loaded. The form can be used without it for now.';
