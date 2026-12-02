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
 * Server-token issue, widget rendering and pass-token validation.
 *
 * Uses the official CaptchaLa PHP SDK (bundled in vendor/).
 *
 * @package    auth_captchala
 * @copyright  2026 CaptchaLa <supply@captcha.la>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace auth_captchala;

use Captchala\Cms\Errors;
use Captchala\Cms\Widget;

/**
 * CaptchaLa helper for the protected forms.
 *
 * @copyright  2026 CaptchaLa <supply@captcha.la>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class captcha {
    /** Request field carrying the pass token. */
    public const FIELD = 'captchala_token';

    /** Server token lifetime in seconds. */
    public const TOKEN_TTL = 900;

    /** Timeout of each request to CaptchaLa, in seconds. */
    public const HTTP_TIMEOUT = 5;

    /** Seconds a reachability result is reused (see service_available()). */
    public const PROBE_TTL = 60;

    /** Outage policy: only site administrators may sign in without a CAPTCHA (default). */
    public const OUTAGE_ADMINS = 'admins';

    /** Outage policy: every protected form is refused. */
    public const OUTAGE_BLOCK = 'block';

    /** Outage policy: the protected forms work without a CAPTCHA. */
    public const OUTAGE_OPEN = 'open';

    /** @var array|null result of this request's single validation: [error or null] */
    private static $checked = null;

    /** @var bool|null this request's reachability result */
    private static $available = null;

    /**
     * Is form $form ('signup', 'forgot', 'login') protected and are keys set?
     *
     * @param string $form
     * @return bool
     */
    public static function enabled(string $form): bool {
        $config = get_config('auth_captchala');
        if (empty($config->{'protect_' . $form})) {
            return false;
        }
        // Never stack a second CAPTCHA on a form that already uses Moodle's own reCAPTCHA.
        if (self::core_captcha_active($form)) {
            return false;
        }
        return self::client() !== null;
    }

    /**
     * Is Moodle's built-in reCAPTCHA active on form $form?
     *
     * @param string $form 'signup', 'forgot' or 'login'
     * @return bool
     */
    public static function core_captcha_active(string $form): bool {
        global $CFG;
        if (empty($CFG->recaptchapublickey) || empty($CFG->recaptchaprivatekey)) {
            return false;
        }
        try {
            switch ($form) {
                case 'signup':
                    return !empty($CFG->registerauth) && function_exists('signup_captcha_enabled')
                        && signup_captcha_enabled();
                case 'login':
                    return function_exists('login_captcha_enabled') ? login_captcha_enabled()
                        : !empty($CFG->enableloginrecaptcha);
                case 'forgot':
                    return function_exists('forgotpassword_captcha_enabled') ? forgotpassword_captcha_enabled()
                        : !empty($CFG->enableforgotpasswordrecaptcha);
            }
        } catch (\Throwable $e) {
            return false;
        }
        return false;
    }

    /**
     * Load the bundled CaptchaLa PHP SDK (vendor/, see thirdpartylibs.xml).
     */
    public static function load_sdk(): void {
        $autoload = __DIR__ . '/../vendor/autoload.php';
        if (!class_exists(\Captchala\Client::class, false) && is_readable($autoload)) {
            require_once($autoload);
        }
    }

    /**
     * SDK client from the saved keys, or null when not configured.
     *
     * @return \Captchala\Client|null
     */
    public static function client(): ?\Captchala\Client {
        self::load_sdk();
        $config = get_config('auth_captchala');
        $appkey = trim((string)($config->app_key ?? ''));
        $appsecret = trim((string)($config->app_secret ?? ''));
        if ($appkey === '' || $appsecret === '' || !class_exists(\Captchala\Client::class)) {
            return null;
        }
        return self::new_client($appkey, $appsecret);
    }

    /**
     * SDK client for the given keys that sends its requests through Moodle's
     * HTTP client (so the site's proxy and blocked-hosts settings apply).
     *
     * @param string $appkey
     * @param string $appsecret
     * @return \Captchala\Client
     */
    public static function new_client(string $appkey, string $appsecret): \Captchala\Client {
        $client = new \Captchala\Client($appkey, $appsecret);
        $client->setTransport([self::class, 'http_post']);
        // Never accept a client-only token (one the browser makes up when it cannot reach
        // CaptchaLa): it carries nothing the server can check. An outage is handled by the
        // outage setting instead (see outage_allows()).
        $client->setRejectClientOnly(true);
        return $client;
    }

    /**
     * POST a JSON body with Moodle's curl class (transport for the SDK).
     *
     * @param string $url URL chosen by the SDK
     * @param array $body request body
     * @param array $headers request headers ("Name: value")
     * @return array|null decoded response, null on transport failure
     */
    public static function http_post(string $url, array $body, array $headers): ?array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        $curl = new \curl();
        $curl->setHeader($headers);
        $response = $curl->post($url, json_encode($body), [
            'CURLOPT_TIMEOUT' => self::HTTP_TIMEOUT,
            'CURLOPT_CONNECTTIMEOUT' => self::HTTP_TIMEOUT,
        ]);
        $info = $curl->get_info();
        $status = (int)($info['http_code'] ?? 0);
        if ($curl->get_errno() || !empty($curl->error) || $status === 0 || !is_string($response)) {
            return null;
        }
        $decoded = json_decode($response, true);
        if (!is_array($decoded)) {
            return null;
        }
        // A success code on an HTTP error status is never a success.
        if (($status < 200 || $status > 299) && ($decoded['code'] ?? -1) === 0) {
            $decoded['code'] = -1;
        }
        return $decoded;
    }

    /**
     * Issue a server token and build the widget's configuration for $action.
     *
     * @param string $action CaptchaLa action
     * @return array|null configuration for the auth_captchala/widget AMD module, null when the token could not be issued
     */
    public static function widget_config(string $action): ?array {
        $client = self::client();
        if ($client === null) {
            return null;
        }
        try {
            $issue = $client->issueServerToken($action, null, self::TOKEN_TTL, null, null);
        } catch (\Throwable $e) {
            self::remember_available(false);
            return null;
        }
        if (!$issue->isOk()) {
            self::remember_available(false);
            return null;
        }
        self::remember_available(true);
        $config = get_config('auth_captchala');
        $product = (string)($config->product ?? 'bind');
        if (!in_array($product, ['bind', 'popup', 'float', 'embed'], true)) {
            $product = 'bind';
        }
        $lang = trim((string)($config->lang ?? ''));
        if ($lang === '' || $lang === 'auto') {
            $lang = self::bcp47(current_language());
        }
        return [
            'elementid' => 'captchala-' . bin2hex(random_bytes(6)),
            'appkey' => trim((string)$config->app_key),
            'servertoken' => (string)$issue->getToken(),
            'action' => $action,
            'product' => $product,
            'lang' => preg_replace('/[^A-Za-z-]/', '', $lang),
            'place' => '',
        ];
    }

    /**
     * Moodle language code (en, pt_br, zh_cn) as a BCP 47 tag (en, pt-BR, zh-CN).
     *
     * @param string $moodlelang
     * @return string
     */
    public static function bcp47(string $moodlelang): string {
        $parts = explode('_', $moodlelang);
        $tag = strtolower(array_shift($parts));
        if ($parts) {
            $tag .= '-' . strtoupper(array_shift($parts));
        }
        return preg_replace('/[^A-Za-z-]/', '', $tag);
    }

    /**
     * Load the CaptchaLa loader and start the widget (auth_captchala/widget AMD module).
     *
     * @param array $widget widget_config() result
     */
    public static function start_widget(array $widget): void {
        global $PAGE;
        $PAGE->requires->js(new \moodle_url(Widget::LOADER_URL));
        $PAGE->requires->js_call_amd('auth_captchala/widget', 'init', [$widget]);
    }

    /**
     * Widget for a Moodle form (its script is queued on $PAGE), or a notice.
     *
     * @param string $action
     * @param bool $abovesubmit move the widget's form row to just above the submit button
     * @return string HTML
     */
    public static function widget_html(string $action, bool $abovesubmit = false): string {
        global $OUTPUT;
        $widget = self::widget_config($action);
        if ($widget === null) {
            return $OUTPUT->notification(self::unavailable_notice(false), \core\output\notification::NOTIFY_WARNING, false);
        }
        $widget['place'] = $abovesubmit ? 'abovesubmit' : '';
        self::start_widget($widget);
        return $OUTPUT->render_from_template('auth_captchala/widget', ['elementid' => $widget['elementid']]);
    }

    /**
     * Add the widget to a Moodle form as the 'captchala_widget' element
     * (validation errors are shown on it).
     *
     * @param \MoodleQuickForm $mform
     * @param string $action CaptchaLa action
     * @param bool $abovesubmit move the widget's form row to just above the submit button
     */
    public static function add_form_widget(\MoodleQuickForm $mform, string $action, bool $abovesubmit = false): void {
        $element = $mform->addElement('static', 'captchala_widget', '', self::widget_html($action, $abovesubmit));
        // The class goes on the row and on the static box; styles.css makes the box full width.
        $element->updateAttributes(['class' => 'auth_captchala-row']);
    }

    /**
     * Validate the request's pass token (at most once per request: the
     * token is single-use). The client IP is not sent.
     *
     * @param string|null $loginusername the user name (or email) of a login attempt, for the outage policy
     * @return string|null error message, null when valid
     */
    public static function check(?string $loginusername = null): ?string {
        if (self::$checked !== null) {
            return self::$checked[0];
        }
        self::$checked = [self::run_check($loginusername)];
        return self::$checked[0];
    }

    /**
     * Validate the submitted pass token with CaptchaLa.
     *
     * A missing or failed token is refused. Only when CaptchaLa cannot be
     * used at all right now (see service_available()) does the outage
     * setting decide: by default a site administrator may still sign in.
     *
     * @param string|null $loginusername
     * @return string|null error message, null when valid
     */
    private static function run_check(?string $loginusername): ?string {
        $client = self::client();
        if ($client === null) {
            return null;
        }
        // Pass tokens are letters, digits, '_' and '-': anything else is not a token.
        $token = trim((string)optional_param(self::FIELD, '', PARAM_ALPHANUMEXT));
        $error = null;
        if ($token === '') {
            $error = get_string('error_empty', 'auth_captchala');
        } else {
            try {
                $result = $client->validate($token, false, null);
                if ($result->isValid()) {
                    return null;
                }
                $error = self::error_text($result->getError());
            } catch (\Throwable $e) {
                $error = get_string('error_service_unavailable', 'auth_captchala');
            }
        }
        if (self::service_available()) {
            return $error;
        }
        if (self::outage_allows($loginusername)) {
            return null;
        }
        return self::unavailable_notice($loginusername !== null);
    }

    /**
     * The configured outage policy.
     *
     * @return string one of the OUTAGE_* constants
     */
    public static function outage_policy(): string {
        $policy = (string)(get_config('auth_captchala', 'outage') ?: self::OUTAGE_ADMINS);
        return in_array($policy, [self::OUTAGE_ADMINS, self::OUTAGE_BLOCK, self::OUTAGE_OPEN], true)
            ? $policy : self::OUTAGE_ADMINS;
    }

    /**
     * While CaptchaLa cannot be used: may this submission go on without a CAPTCHA?
     *
     * @param string|null $loginusername user name (or email) of a login attempt, null for other forms
     * @return bool
     */
    private static function outage_allows(?string $loginusername): bool {
        $policy = self::outage_policy();
        if ($policy === self::OUTAGE_OPEN) {
            return true;
        }
        // Moodle still checks the password (and its lockout rules) afterwards.
        return $policy === self::OUTAGE_ADMINS && $loginusername !== null
            && self::is_site_admin_login($loginusername);
    }

    /**
     * Does the login name (user name, or email when login by email is on) belong to a site administrator?
     *
     * @param string $loginname
     * @return bool
     */
    public static function is_site_admin_login(string $loginname): bool {
        global $CFG, $DB;
        $loginname = trim(\core_text::strtolower($loginname));
        if ($loginname === '') {
            return false;
        }
        $params = ['mnethostid' => $CFG->mnet_localhost_id];
        $user = $DB->get_record('user', $params + ['username' => $loginname, 'deleted' => 0], 'id');
        if (!$user && !empty($CFG->authloginviaemail)) {
            $select = $DB->sql_equal('email', ':email', false) . ' AND mnethostid = :mnethostid AND deleted = 0';
            $users = $DB->get_records_select('user', $select, $params + ['email' => $loginname], '', 'id', 0, 2);
            $user = count($users) === 1 ? reset($users) : false;
        }
        return $user && is_siteadmin($user->id);
    }

    /**
     * Can CaptchaLa be used right now (a server token can be issued with the
     * saved keys)? A wrong key, an exhausted plan and an unreachable service
     * all count as "no". The answer is reused for PROBE_TTL seconds.
     *
     * @return bool
     */
    public static function service_available(): bool {
        if (self::$available !== null) {
            return self::$available;
        }
        $cache = self::probe_cache();
        $cached = $cache ? $cache->get('available') : false;
        if (is_array($cached) && ($cached[1] ?? 0) > time()) {
            return self::$available = (bool)$cached[0];
        }
        $client = self::client();
        $ok = false;
        if ($client !== null) {
            try {
                $ok = $client->issueServerToken(\Captchala\Cms\Action::LOGIN, null, 60, 1, null)->isOk();
            } catch (\Throwable $e) {
                $ok = false;
            }
        }
        self::remember_available($ok);
        return $ok;
    }

    /**
     * Record whether a server token could be issued just now.
     *
     * @param bool $ok
     */
    private static function remember_available(bool $ok): void {
        self::$available = $ok;
        $cache = self::probe_cache();
        if ($cache) {
            $cache->set('available', [$ok, time() + self::PROBE_TTL]);
        }
    }

    /**
     * Drop the remembered reachability result (after the keys are changed).
     */
    public static function forget_availability(): void {
        self::$available = null;
        $cache = self::probe_cache();
        if ($cache) {
            $cache->delete('available');
        }
    }

    /**
     * Application cache for the reachability result, or null when caching is not available.
     *
     * @return \cache|null
     */
    private static function probe_cache(): ?\cache {
        try {
            return \cache::make_from_params(\cache_store::MODE_APPLICATION, 'auth_captchala', 'probe');
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Message shown when CaptchaLa cannot be used, worded for the outage policy.
     *
     * @param bool $login for the login form
     * @return string
     */
    public static function unavailable_notice(bool $login): string {
        $policy = self::outage_policy();
        if ($policy === self::OUTAGE_OPEN) {
            return get_string('unavailable_open', 'auth_captchala');
        }
        if ($login && $policy === self::OUTAGE_ADMINS) {
            return get_string('unavailable_login_admins', 'auth_captchala');
        }
        return get_string('unavailable_block', 'auth_captchala');
    }

    /**
     * Settings validation: can a server token be issued with these keys?
     * Empty keys (plugin not configured) and an unreachable service are
     * accepted; keys CaptchaLa rejects are not.
     *
     * @param string $appkey
     * @param string $appsecret
     * @return true|string true, or the error to show on the setting
     */
    public static function validate_keys(string $appkey, string $appsecret) {
        $appkey = trim($appkey);
        $appsecret = trim($appsecret);
        if ($appkey === '' || $appsecret === '') {
            return true;
        }
        self::load_sdk();
        if (!class_exists(\Captchala\Client::class)) {
            return true;
        }
        try {
            $issue = self::new_client($appkey, $appsecret)->issueServerToken(\Captchala\Cms\Action::LOGIN, null, 60, 1, null);
        } catch (\Throwable $e) {
            return true;
        }
        if ($issue->isOk() || $issue->getError() === 'request_failed') {
            return true;
        }
        return get_string('settings_keys_rejected', 'auth_captchala', s((string)($issue->getError() ?: 'unknown_error')));
    }

    /**
     * Translated message for an API error code.
     *
     * @param string|null $code
     * @return string
     */
    public static function error_text(?string $code): string {
        if ($code === null || $code === '') {
            return get_string('error_generic', 'auth_captchala');
        }
        $id = 'error_' . preg_replace('/[^a-z0-9_]/', '_', strtolower($code));
        if (get_string_manager()->string_exists($id, 'auth_captchala')) {
            return get_string($id, 'auth_captchala');
        }
        return Errors::standardize($code);
    }
}
