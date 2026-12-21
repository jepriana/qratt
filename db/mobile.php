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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Moodle Mobile App handler definitions for mod_qratt.
 *
 * @package    mod_qratt
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$addons = [
    'mod_qratt' => [
        'handlers' => [
            'courseqratt' => [
                'displaydata' => [
                    'icon' => $CFG->wwwroot . '/mod/qratt/pix/monologo.svg',
                    'class' => '',
                ],
                'delegate' => 'CoreCourseModuleDelegate',
                'method' => 'mobile_course_view',
                'offlinefunctions' => [],
            ],
        ],
        'lang' => [
            ['pluginname', 'mod_qratt'],
            ['overview', 'mod_qratt'],
            ['scanqrcode', 'mod_qratt'],
            ['openwebscanner', 'mod_qratt'],
            ['activemeetingfound', 'mod_qratt'],
            ['noactivemeetings', 'mod_qratt'],
            ['attendancepercentage', 'mod_qratt'],
            ['present', 'mod_qratt'],
            ['late', 'mod_qratt'],
            ['excused', 'mod_qratt'],
            ['sick', 'mod_qratt'],
            ['absent', 'mod_qratt'],
        ],
    ],
];
