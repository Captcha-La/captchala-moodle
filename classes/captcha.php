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

    /** @var array|null result of this request's single validation: [error or null] */
    private static $checked = null;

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
     * Issue a server token and build the widget parts for $action.
     *
     * @param string $action CaptchaLa action
     * @param string $bindto CSS selector of the submit button ('' = auto)
     * @return array|null Widget::renderParts() result, null when the token could not be issued
     */
    public static function widget_parts(string $action, string $bindto = ''): ?array {
        $client = self::client();
        if ($client === null) {
            return null;
        }
        try {
            $issue = $client->issueServerToken($action, null, self::TOKEN_TTL, null, null);
        } catch (\Throwable $e) {
            return null;
        }
        if (!$issue->isOk()) {
            return null;
        }
        $config = get_config('auth_captchala');
        $opts = ['product' => (string)($config->product ?? 'bind') ?: 'bind'];
        $lang = trim((string)($config->lang ?? ''));
        if ($lang === '' || $lang === 'auto') {
            $lang = self::bcp47(current_language());
        }
        if ($lang !== '') {
            $opts['lang'] = $lang;
        }
        if ($bindto !== '') {
            $opts['bind_to'] = $bindto;
        }
        $opts['uniq'] = substr(bin2hex(random_bytes(6)), 0, 12);
        $parts = Widget::renderParts(trim((string)$config->app_key), (string)$issue->getToken(), $action, $opts);
        $parts['element_id'] = 'captchala-' . $opts['uniq'];
        $parts['product'] = $opts['product'];
        return $parts;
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
     * Queue the widget's scripts on $PAGE.
     *
     * @param array $parts widget_parts() result
     * @param string $placejs optional JavaScript run first (puts the markup into the page)
     */
    public static function require_scripts(array $parts, string $placejs = ''): void {
        global $PAGE;
        $PAGE->requires->js(new \moodle_url($parts['loader_url']));
        $relay = $parts['product'] === 'bind' ? self::submit_relay_js($parts['element_id']) : '';
        $PAGE->requires->js_init_code($placejs . $parts['inline_script'] . $relay, false);
    }

    /**
     * JavaScript for forms with more than one submit button (for example the
     * forgotten password form of Moodle 4.x, which searches by username or by
     * email address). The widget is bound to one button; a click on another
     * one is routed through the bound button so the challenge runs, and the
     * clicked button's name and value are sent with the form. Cancel buttons
     * submit as usual (Moodle does not validate a cancelled form).
     *
     * @param string $elementid id of the widget element
     * @return string
     */
    private static function submit_relay_js(string $elementid): string {
        return implode('', [
            '(function(){',
            'var el=document.getElementById(' . json_encode($elementid) . ');',
            'var form=el&&el.closest?el.closest("form"):null;if(!form){return;}',
            'var isSubmit=function(b){return !el.contains(b)&&b.matches(',
            '"button[type=submit],input[type=submit],button:not([type])");};',
            'var all=Array.prototype.filter.call(form.querySelectorAll("button,input"),isSubmit);',
            'if(all.length<2){return;}',
            'var main=null;["button[type=submit]","input[type=submit]","button:not([type])"].some(function(sel){',
            'main=Array.prototype.filter.call(form.querySelectorAll(sel),isSubmit)[0]||null;return !!main;});',
            'var relay=false;',
            'form.addEventListener("click",function(e){',
            'var b=e.target&&e.target.closest?e.target.closest("button,input"):null;',
            'if(!b||all.indexOf(b)<0){return;}',
            'if(relay){relay=false;return;}',
            'if(b.name==="cancel"||b.hasAttribute("data-skip-validation")||b.hasAttribute("formnovalidate")){return;}',
            'var h=form.querySelector("input[data-captchala-submitter]");',
            'if(!h){h=document.createElement("input");h.type="hidden";',
            'h.setAttribute("data-captchala-submitter","1");form.appendChild(h);}',
            'if(b.name){h.name=b.name;h.value=b.value||"";}else{h.removeAttribute("name");}',
            'if(b!==main){e.preventDefault();e.stopImmediatePropagation();relay=true;main.click();}',
            '},true);',
            '})();',
        ]);
    }

    /**
     * Widget markup for a Moodle form (scripts are queued on $PAGE), or a notice.
     *
     * The markup is wrapped in a full-width block so the widget is as wide
     * as the form fields instead of shrinking to its content.
     *
     * @param string $action
     * @param bool $abovesubmit move the widget's form row to just above the submit button
     * @return string
     */
    public static function widget_html(string $action, bool $abovesubmit = false): string {
        $parts = self::widget_parts($action);
        if ($parts === null) {
            return \html_writer::div(get_string('error_service_unavailable', 'auth_captchala'), 'alert alert-warning');
        }
        self::require_scripts($parts, $abovesubmit ? self::move_above_submit_js($parts['element_id']) : '');
        return \html_writer::div($parts['markup'], 'auth_captchala-widget');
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
     * JavaScript that moves the widget's form row to just above the row of
     * the form's submit button (for forms whose extension point comes before
     * the fields).
     *
     * @param string $elementid id of the widget element
     * @return string
     */
    private static function move_above_submit_js(string $elementid): string {
        return implode('', [
            '(function(){',
            'var el=document.getElementById(' . json_encode($elementid) . ');',
            'var form=el&&el.closest?el.closest("form"):null;if(!form){return;}',
            'var row=el.closest(".fitem")||el.closest(".form-group");',
            'var btn=form.querySelector("input[type=submit]:not([name=cancel]),button[type=submit]:not([name=cancel])");',
            'var target=btn?(btn.closest(".fitem")||btn.closest(".form-group")):null;',
            'if(!row||!target||row===target||row.contains(target)){return;}',
            'target.parentNode.insertBefore(row,target);',
            '})();',
        ]);
    }

    /**
     * Validate the request's pass token (at most once per request: the
     * token is single-use). The client IP is not sent.
     *
     * @return string|null error message, null when valid
     */
    public static function check(): ?string {
        if (self::$checked !== null) {
            return self::$checked[0];
        }
        self::$checked = [self::run_check()];
        return self::$checked[0];
    }

    /**
     * Validate the submitted pass token with CaptchaLa.
     *
     * @return string|null error message, null when valid
     */
    private static function run_check(): ?string {
        $client = self::client();
        if ($client === null) {
            return null;
        }
        $token = trim((string)optional_param(self::FIELD, '', PARAM_RAW_TRIMMED));
        if ($token === '') {
            return get_string('error_empty', 'auth_captchala');
        }
        try {
            $result = $client->validate($token, false, null);
        } catch (\Throwable $e) {
            return get_string('error_service_unavailable', 'auth_captchala');
        }
        if ($result->isValid()) {
            return null;
        }
        return self::error_text($result->getError());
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
