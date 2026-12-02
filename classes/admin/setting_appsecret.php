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
 * App secret setting, checked with CaptchaLa when it is saved.
 *
 * @package    auth_captchala
 * @copyright  2026 CaptchaLa <supply@captcha.la>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace auth_captchala\admin;

/**
 * App secret setting whose value must work with the app key.
 *
 * @copyright  2026 CaptchaLa <supply@captcha.la>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_appsecret extends \admin_setting_configpasswordunmask {
    /**
     * Refuse a secret CaptchaLa does not accept together with the key being saved.
     *
     * @param string $data
     * @return true|string
     */
    public function validate($data) {
        $valid = parent::validate($data);
        if ($valid !== true) {
            return $valid;
        }
        return \auth_captchala\captcha::validate_keys(self::submitted_or_saved('app_key'), (string)$data);
    }

    /**
     * Save, then forget the last reachability result (the keys changed).
     *
     * @param string $data
     * @return string
     */
    public function write_setting($data) {
        $result = parent::write_setting($data);
        \auth_captchala\captcha::forget_availability();
        return $result;
    }

    /**
     * The value of another auth_captchala setting as submitted with this save, else as saved.
     *
     * @param string $name setting name
     * @return string
     */
    public static function submitted_or_saved(string $name): string {
        // App keys and secrets are letters, digits, '_' and '-'.
        $submitted = optional_param('s_auth_captchala_' . $name, null, PARAM_ALPHANUMEXT);
        if ($submitted !== null) {
            return (string)$submitted;
        }
        return (string)get_config('auth_captchala', $name);
    }
}
