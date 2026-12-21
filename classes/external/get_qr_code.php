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
 * External web service to refresh a meeting's QR code, live attendance count, and recent check-ins via AJAX.
 *
 * @package    mod_qratt
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_qratt\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use mod_qratt\local\attendance_service;
use mod_qratt\local\qr_service;

require_once($CFG->dirroot . '/mod/qratt/lib.php');

/**
 * External function mod_qratt_get_qr_code.
 */
class get_qr_code extends external_api {

    /**
     * Describe parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module ID'),
            'meetingid' => new external_value(PARAM_INT, 'Meeting ID'),
            'force' => new external_value(PARAM_BOOL, 'Force regenerate QR token', VALUE_DEFAULT, false),
        ]);
    }

    /**
     * Return fresh QR code data URI, expiry, server time, live attendance counters, and recent check-ins.
     *
     * @param int $cmid Course module ID.
     * @param int $meetingid Meeting ID.
     * @param bool $force Force token regeneration.
     * @return array
     */
    public static function execute(int $cmid, int $meetingid, bool $force = false): array {
        global $DB;

        $params = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
            'meetingid' => $meetingid,
            'force' => $force,
        ]);

        $cm = get_coursemodule_from_id('qratt', $params['cmid'], 0, false, MUST_EXIST);
        $qratt = $DB->get_record('qratt', ['id' => $cm->instance], '*', MUST_EXIST);
        $meeting = $DB->get_record('qratt_meetings', ['id' => $params['meetingid'], 'qrattid' => $qratt->id], '*', MUST_EXIST);

        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/qratt:manage', $context);

        if ((int)$meeting->status !== QRATT_MEETING_ACTIVE) {
            throw new \moodle_exception('error:meetingnotactive', 'mod_qratt');
        }

        $now = time();
        $meeting = qr_service::refresh_meeting_qr($meeting, (bool)$params['force'], $now);
        $datauri = qr_service::render_qr_data_uri($meeting->qrcode);

        // Live attendance counts & latest 5 check-ins.
        $students = attendance_service::get_students($context, 0, 'u.id, u.firstname, u.lastname');
        $studentids = array_keys($students);
        $totalstudents = count($studentids);
        $scannedcount = 0;
        $recentcheckins = [];

        if (!empty($studentids)) {
            list($insql, $inparams) = $DB->get_in_or_equal($studentids, SQL_PARAMS_NAMED, 'u');
            $inparams['meetingid'] = $meeting->id;
            $inparams['present'] = QRATT_STATUS_PRESENT;
            $inparams['late'] = QRATT_STATUS_LATE;
            $scannedcount = (int)$DB->count_records_select(
                'qratt_attendance',
                "meetingid = :meetingid AND userid {$insql} AND status IN (:present, :late)",
                $inparams
            );

            $recent = $DB->get_records_select(
                'qratt_attendance',
                "meetingid = :meetingid AND userid {$insql} AND status IN (:present, :late)",
                $inparams,
                'scantime DESC, id DESC',
                'id, userid, status, scantime',
                0,
                5
            );
            foreach ($recent as $rec) {
                if (isset($students[$rec->userid])) {
                    $recentcheckins[] = [
                        'fullname' => fullname($students[$rec->userid]),
                        'status' => ((int)$rec->status === QRATT_STATUS_LATE)
                            ? get_string('late', 'mod_qratt')
                            : get_string('present', 'mod_qratt'),
                        'islate' => ((int)$rec->status === QRATT_STATUS_LATE),
                        'time' => $rec->scantime ? userdate($rec->scantime, get_string('strftimetime')) : '-',
                    ];
                }
            }
        }

        $percentage = $totalstudents > 0 ? round(($scannedcount / $totalstudents) * 100, 1) : 0.0;

        return [
            'qrcodedatauri' => $datauri,
            'qrexpiry' => (int)$meeting->qrexpiry,
            'servertime' => $now,
            'refreshinterval' => qr_service::get_refresh_interval(),
            'scannedcount' => $scannedcount,
            'totalstudents' => $totalstudents,
            'percentage' => $percentage,
            'recentcheckins' => $recentcheckins,
            'active' => true,
        ];
    }

    /**
     * Describe return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'qrcodedatauri' => new external_value(PARAM_RAW, 'Base64 SVG data URI for the QR code'),
            'qrexpiry' => new external_value(PARAM_INT, 'Unix timestamp when QR expires'),
            'servertime' => new external_value(PARAM_INT, 'Current server Unix timestamp'),
            'refreshinterval' => new external_value(PARAM_INT, 'Configured refresh interval in seconds'),
            'scannedcount' => new external_value(PARAM_INT, 'Number of students who have scanned present/late'),
            'totalstudents' => new external_value(PARAM_INT, 'Total enrolled students in this activity'),
            'percentage' => new external_value(PARAM_FLOAT, 'Percentage of students scanned'),
            'recentcheckins' => new external_multiple_structure(
                new external_single_structure([
                    'fullname' => new external_value(PARAM_TEXT, 'Student full name'),
                    'status' => new external_value(PARAM_TEXT, 'Attendance status label'),
                    'islate' => new external_value(PARAM_BOOL, 'True if marked Late'),
                    'time' => new external_value(PARAM_TEXT, 'Formatted scan time'),
                ]),
                'Most recent 5 student check-ins',
                VALUE_DEFAULT,
                []
            ),
            'active' => new external_value(PARAM_BOOL, 'Whether the meeting is still active'),
        ]);
    }
}
