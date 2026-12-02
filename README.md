# CaptchaLa for Moodle

Privacy-first CAPTCHA for Moodle 4.4 through 5.3. Adds a CaptchaLa
challenge to the login form, the self-registration form and the forgotten
password form, with server-side validation of every submission.

* Vendor: CaptchaLa — <https://captcha.la/>
* Dashboard: <https://dash.captcha.la/>
* Component: `auth_captchala`
* License: GPL-3.0-or-later (matches Moodle core)
* Supported: Moodle 4.4 – 5.3 (tested on 4.4.12 with MariaDB 11.4 and 5.3.1 with PostgreSQL 17)

## Requirements

* A CaptchaLa account: sign up at <https://dash.captcha.la/> (a free plan is
  available) and copy your site's **App key** and **App secret** from the
  dashboard. Nothing changes on your site until both are saved.
* The Moodle server must be able to make outgoing HTTPS requests to
  CaptchaLa. Requests go through Moodle's HTTP client, so the site's proxy
  settings apply.

## Install

1. Download the plugin ZIP (the GitHub "Download ZIP" of this repository
   works as is; it already includes the bundled SDK).
2. In Moodle, go to **Site administration → Plugins → Install plugins**.
3. Drag the ZIP onto the upload box, then run the installer.
4. Open the CaptchaLa settings page and paste your **App Key** and
   **App Secret** from <https://dash.captcha.la/>. Click **Test connection**.
5. Pick the protected forms (all on by default). Login protection also
   needs the CaptchaLa method enabled under **Site administration →
   Plugins → Authentication → Manage authentication** (it authenticates
   nobody itself; it only checks the CAPTCHA before Moodle checks the
   password).

### Test keys

Public test keys work against the live API without an account and are
never billed:

| Behaviour | App key | App secret |
|-----------|---------|------------|
| Always pass | `test_pass_7f3c9a2e5b18d4f6` | `test_secret_pass_c41e8b0d27a95f3e` |
| Always fail | `test_fail_2d9e6b4a0c7f1835` | `test_secret_fail_9b5f03e7d1a46c28` |

With the pass keys the widget completes without a puzzle and every form is
accepted; with the fail keys every protected form is refused.

## How it works

* When a protected form renders, the plugin issues a single-use server
  token for the form's action and adds the CaptchaLa widget, bound to the
  form's submit button.
* The visitor passes the challenge; the widget puts the pass token into the
  `captchala_token` field and submits.
* The plugin validates the token once with the CaptchaLa API through the
  official PHP SDK (bundled in `vendor/`) before Moodle acts on the form.
  A failure is shown on the form. A missing token, a made-up token and a
  token CaptchaLa does not confirm are all refused.
* The app key and secret are checked with CaptchaLa when they are saved;
  keys CaptchaLa rejects are not saved.

The settings hold the keys, widget mode, language, the protected forms and
what happens when CaptchaLa cannot be used.
With language set to `auto` the widget uses the language the Moodle page is
shown in.

## Notes

* **Moodle's own reCAPTCHA.** If Moodle's built-in reCAPTCHA is turned on
  for a form, CaptchaLa is not added to that form (the settings page shows
  which forms are affected). Turn reCAPTCHA off for a form to use CaptchaLa
  on it.
* **Not covered:** `login/token.php` (mobile app / web service token login)
  and other authentication entry points that do not use the login form.
* **When CaptchaLa cannot be used** (the service cannot be reached from
  your server, the keys stopped working, or the plan allows no more
  checks), no widget can be shown. The protected forms then show a notice,
  and the setting **When CaptchaLa cannot be used** decides what happens:
  * *Only site administrators can sign in* (default): accounts that are
    site administrators can sign in with their password alone, so they can
    fix the settings. Everyone else, and the sign-up and forgotten password
    forms, wait until CaptchaLa is back.
  * *Refuse all protected forms*: nobody gets through without a CAPTCHA.
  * *Allow without CAPTCHA*: the protected forms work unchecked while the
    problem lasts, so bots are not stopped during that time. Off unless you
    choose it.

  The plugin re-checks every minute and goes back to normal on its own.
* **Locked out?** If the login form cannot be used anyway (for example
  with *Refuse all protected forms*), turn login protection off from the
  server's command line:

  ```sh
  php admin/cli/cfg.php --component=auth_captchala --name=protect_login --set=0
  ```

  Run it from the Moodle directory as the web server user.

## Files of interest

| Path | Purpose |
|------|---------|
| `version.php` | Plugin metadata Moodle reads at install. |
| `auth.php` | `auth_plugin_captchala` — login form check (`loginpage_hook`). |
| `lib.php` | Signup / forgotten password form callbacks. |
| `classes/captcha.php` | Server token, widget configuration and validation helper. |
| `amd/src/widget.js` | AMD module that starts the widget (and places it on the login form). |
| `templates/widget.mustache` | Widget element on the sign-up and forgotten password forms. |
| `settings.php` | Admin settings. |
| `classes/admin/` | App key and secret settings, checked with CaptchaLa when saved. |
| `classes/external/test_connection.php` | External function backing the Test connection button. |
| `classes/privacy/provider.php` | Privacy API: declares the data sent to CaptchaLa (nothing is stored in Moodle). |
| `lang/en/auth_captchala.php` | English strings. |
| `thirdpartylibs.xml` | Declares the bundled SDK. |

## Privacy

The plugin has no database tables and stores nothing about users in
Moodle. The CAPTCHA is provided by the external CaptchaLa service:

* While the challenge runs, the visitor's browser talks to CaptchaLa
  directly. CaptchaLa sees the IP address, the user agent and browser and
  device characteristics, which it uses to tell people from automated
  software, and the visitor's answer to the challenge.
* When a protected form renders, Moodle asks CaptchaLa for a single-use
  server token for that form (sending the site's app key and secret and
  the form type). When the form is submitted, Moodle sends the one-time
  pass token to CaptchaLa to check it. No Moodle user name, email address,
  user ID or IP address is sent by Moodle.

This is declared to Moodle's privacy API in
`classes/privacy/provider.php` (external location `captchala`).

## Support

* Email: <supply@captcha.la>
* Issues: <https://github.com/Captcha-La/captchala-moodle/issues>
