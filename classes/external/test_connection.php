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
 * External function backing the "Test connection" button.
 *
 * @package    auth_captchala
 * @copyright  2026 CaptchaLa <supply@captcha.la>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace auth_captchala\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Checks CaptchaLa keys from the admin settings page.
 *
 * Issues a short-lived server token with the given keys: success means
 * the keys are valid. Only site administrators (moodle/site:config) can
 * call it.
 *
 * @copyright  2026 CaptchaLa <supply@captcha.la>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class test_connection extends external_api {
    /**
     * Describe the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'appkey'    => new external_value(PARAM_ALPHANUMEXT, 'CaptchaLa App Key'),
            'appsecret' => new external_value(PARAM_ALPHANUMEXT, 'CaptchaLa App Secret'),
        ]);
    }

    /**
     * Issue a test server token with the given keys.
     *
     * @param string $appkey
     * @param string $appsecret
     * @return array{ok: bool, message: string}
     */
    public static function execute(string $appkey, string $appsecret): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'appkey'    => $appkey,
            'appsecret' => $appsecret,
        ]);

        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('moodle/site:config', $context);

        $appkey = trim($params['appkey']);
        $appsecret = trim($params['appsecret']);
        if ($appkey === '' || $appsecret === '') {
            return ['ok' => false, 'message' => get_string('error_config_missing', 'auth_captchala')];
        }

        \auth_captchala\captcha::load_sdk();
        try {
            $client = \auth_captchala\captcha::new_client($appkey, $appsecret);
            $issue = $client->issueServerToken(\Captchala\Cms\Action::GENERIC_FORM, null, 60, 1, null);
        } catch (\Throwable $e) {
            $reason = get_string('error_service_unavailable', 'auth_captchala');
            return ['ok' => false, 'message' => get_string('test_connection_failure', 'auth_captchala', $reason)];
        }

        if ($issue->isOk()) {
            return ['ok' => true, 'message' => get_string('test_connection_success', 'auth_captchala')];
        }

        $reason = \auth_captchala\captcha::error_text((string)($issue->getError() ?? ''));
        return ['ok' => false, 'message' => get_string('test_connection_failure', 'auth_captchala', $reason)];
    }

    /**
     * Describe the return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'ok'      => new external_value(PARAM_BOOL, 'Connection succeeded'),
            'message' => new external_value(PARAM_TEXT, 'Human-readable status'),
        ]);
    }
}
