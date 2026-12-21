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
 * Classroom split-screen QR Code display for QR Attendance.
 *
 * @package    mod_qratt
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(dirname(dirname(dirname(__FILE__))) . '/config.php');
require_once(dirname(__FILE__) . '/lib.php');

$id = required_param('id', PARAM_INT);
$meetingid = required_param('meetingid', PARAM_INT);

$cm = get_coursemodule_from_id('qratt', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
$qratt = $DB->get_record('qratt', array('id' => $cm->instance), '*', MUST_EXIST);
$meeting = $DB->get_record('qratt_meetings', array('id' => $meetingid, 'qrattid' => $qratt->id), '*', MUST_EXIST);

require_login($course, true, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/qratt:manage', $context);

if ((int)$meeting->status !== QRATT_MEETING_ACTIVE) {
    redirect(
        new moodle_url('/mod/qratt/meetings.php', array('id' => $cm->id)),
        get_string('error:meetingnotactive', 'qratt'),
        null,
        \core\output\notification::NOTIFY_ERROR
    );
}

$PAGE->set_url('/mod/qratt/qrcode.php', array('id' => $cm->id, 'meetingid' => $meetingid));
$PAGE->set_title(get_string('qrcodefor', 'qratt', format_string($meeting->topic)));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_pagelayout('popup');

$now = time();
$meeting = \mod_qratt\local\qr_service::refresh_meeting_qr($meeting, false, $now);
$qrcodeimage = \mod_qratt\local\qr_service::render_qr_data_uri($meeting->qrcode);
$refreshinterval = \mod_qratt\local\qr_service::get_refresh_interval();

$students = \mod_qratt\local\attendance_service::get_students($context, 0, 'u.id, u.firstname, u.lastname');
$studentids = array_keys($students);
$totalstudents = count($studentids);
$scannedcount = 0;
$recentcheckins = array();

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
            $recentcheckins[] = array(
                'fullname' => fullname($students[$rec->userid]),
                'status' => ((int)$rec->status === QRATT_STATUS_LATE)
                    ? get_string('late', 'qratt')
                    : get_string('present', 'qratt'),
                'islate' => ((int)$rec->status === QRATT_STATUS_LATE),
                'time' => $rec->scantime ? userdate($rec->scantime, get_string('strftimetime')) : '-',
            );
        }
    }
}

$percentage = $totalstudents > 0 ? round(($scannedcount / $totalstudents) * 100, 1) : 0.0;

$PAGE->requires->js_call_amd('mod_qratt/qr_display', 'init', array(array(
    'cmid' => (int)$cm->id,
    'meetingid' => (int)$meeting->id,
    'qrexpiry' => (int)$meeting->qrexpiry,
    'servertime' => $now,
    'refreshinterval' => $refreshinterval,
    'fullscreenlabel' => get_string('fullscreen', 'qratt'),
    'exitfullscreenlabel' => get_string('exitfullscreen', 'qratt'),
    'pauselabel' => get_string('pauserotation', 'qratt'),
    'resumelabel' => get_string('resumerotation', 'qratt'),
    'nocheckinslabel' => get_string('nocheckinsyet', 'qratt'),
)));

$endmeetingurl = new moodle_url('/mod/qratt/meetings.php', array(
    'id' => $cm->id,
    'action' => 'end',
    'meetingid' => $meeting->id,
    'sesskey' => sesskey(),
));

$renderer = $PAGE->get_renderer('mod_qratt');
$page = new \mod_qratt\output\qr_display_page(array(
    'qrcodedatauri' => $qrcodeimage,
    'meetingnumber' => (int)$meeting->meetingnumber,
    'topic' => format_string($meeting->topic),
    'meetingdate' => userdate($meeting->meetingdate),
    'location' => !empty($meeting->location) ? s($meeting->location) : '',
    'refreshinfo' => get_string('qrrefreshintervalinfo', 'qratt', $refreshinterval),
    'scannedcount' => $scannedcount,
    'totalstudents' => $totalstudents,
    'percentage' => $percentage,
    'recentcheckins' => $recentcheckins,
    'hasrecent' => !empty($recentcheckins),
    'endmeetingurl' => $endmeetingurl->out(false),
));

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('qrcodefor', 'qratt', format_string($meeting->topic)), 2);
echo $renderer->render($page);
echo $OUTPUT->footer();
