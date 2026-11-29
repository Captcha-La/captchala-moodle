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
 * Web service descriptors for auth_captchala.
 *
 * The single function here backs the admin Settings page's
 * "Test connection" button. It is `ajax => true` so it is callable from
 * the admin-facing AMD module without manually wiring a token.
 *
 * @package    auth_captchala
 * @copyright  2026 CaptchaLa <supply@captcha.la>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'auth_captchala_test_connection' => [
        'classname'   => 'auth_captchala\\external\\test_connection',
        'description' => 'Probe CaptchaLa credentials by issuing a throwaway server token.',
        'type'        => 'read',
        'ajax'        => true,
        'capabilities' => 'moodle/site:config',
    ],
];
