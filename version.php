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
 * Plugin metadata for auth_captchala.
 *
 * Moodle reads this file at install / upgrade time to decide whether the
 * plugin is compatible with the host site and whether DB migrations or
 * cache rebuilds are due. We have no DB tables of our own, so the version
 * number only ever ticks when behaviour or settings change.
 *
 * @package    auth_captchala
 * @copyright  2026 CaptchaLa <supply@captcha.la>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->component = 'auth_captchala';
$plugin->version   = 2026120201;     // YYYYMMDDXX.
$plugin->requires  = 2024042200;     // Moodle 4.4.
$plugin->maturity  = MATURITY_STABLE;
$plugin->release   = '1.0.5';
$plugin->supported = [404, 503];     // 4.4 through 5.3.
