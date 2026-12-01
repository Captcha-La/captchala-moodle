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
 * CaptchaLa auth plugin.
 *
 * It authenticates nobody itself. When enabled under Manage authentication
 * it protects the login form: loginpage_hook() runs on every login page
 * request before Moodle checks the password, so it adds the widget to the
 * form and, on a login POST, checks the pass token first. Signup and
 * forgotten-password protection come from the callbacks in lib.php.
 *
 * @package    auth_captchala
 * @copyright  2026 CaptchaLa <supply@captcha.la>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

global $CFG;

require_once($CFG->libdir . '/authlib.php');

/**
 * Auth plugin class.
 *
 * @copyright  2026 CaptchaLa <supply@captcha.la>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class auth_plugin_captchala extends auth_plugin_base {
    /**
     * Constructor.
     */
    public function __construct() {
        $this->authtype = 'captchala';
        $this->config = get_config('auth_captchala');
    }

    /**
     * Never authenticates a user itself.
     *
     * @param string $username
     * @param string $password
     * @return bool
     */
    public function user_login($username, $password) {
        return false;
    }

    /**
     * Local passwords stay usable (this method stores none).
     *
     * @return bool
     */
    public function prevent_local_passwords() {
        return false;
    }

    /**
     * Not an internal (password-storing) method.
     *
     * @return bool
     */
    public function is_internal() {
        return false;
    }

    /**
     * Users of this method cannot change a password (there is none).
     *
     * @return bool
     */
    public function can_change_password() {
        return false;
    }

    /**
     * Login page: check a submitted login, otherwise add the widget.
     */
    public function loginpage_hook() {
        global $errormsg, $errorcode;

        if (!\auth_captchala\captcha::enabled('login')) {
            return;
        }

        $username = optional_param('username', null, PARAM_RAW);
        if ($username !== null && data_submitted()) {
            $error = \auth_captchala\captcha::check((string)$username);
            if ($error !== null) {
                // The login page skips authentication when $errormsg is set
                // and shows it on the login form.
                $errormsg = $error;
                $errorcode = AUTH_LOGIN_FAILED_RECAPTCHA;
            }
            return;
        }

        global $PAGE;
        $parts = \auth_captchala\captcha::widget_parts(\Captchala\Cms\Action::LOGIN);
        if ($parts === null) {
            // No widget can be shown (CaptchaLa unreachable, wrong keys, plan limit):
            // say so on the form, worded for the outage setting.
            $notice = \html_writer::div(
                s(\auth_captchala\captcha::unavailable_notice(true)),
                'auth_captchala-unavailable alert alert-warning'
            );
            $PAGE->requires->js_init_code(self::place_js($notice, 'auth_captchala-unavailable-wrap'), false);
            return;
        }
        // The login form is a template without an extension point: put the
        // widget into it, above the login button, then start it.
        \auth_captchala\captcha::require_scripts($parts, self::place_js($parts['markup'], 'auth_captchala-widget mb-3'));
    }

    /**
     * JavaScript that puts $html into the login form, above the login button.
     *
     * @param string $html
     * @param string $class class of the wrapping element
     * @return string
     */
    private static function place_js(string $html, string $class): string {
        return implode('', [
            '(function(){',
            'var f=document.querySelector("form#login, form.login-form, form[action*=\\"login/index.php\\"]");',
            'if(!f){return;}',
            'var b=f.querySelector("#loginbtn, button[type=submit], input[type=submit]");',
            'var w=document.createElement("div");w.className=' . json_encode($class) . ';',
            'w.innerHTML=' . json_encode($html) . ';',
            'if(b){b.parentNode.insertBefore(w,b);}else{f.appendChild(w);}',
            '})();',
        ]);
    }
}
