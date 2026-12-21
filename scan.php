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
 * QR Code scanning endpoint for QR Attendance
 *
 * @package    mod_qratt
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(dirname(dirname(dirname(__FILE__))) . '/config.php');
require_once(dirname(__FILE__) . '/lib.php');
require_once($CFG->libdir . '/completionlib.php');

$id = optional_param('id', 0, PARAM_INT);
$token = optional_param('token', '', PARAM_ALPHANUMEXT);
$meetingid = optional_param('meeting', 0, PARAM_INT);
$qrurl = optional_param('qr-url', '', PARAM_URL);
$latparam = optional_param('lat', '', PARAM_RAW);
$lngparam = optional_param('lng', '', PARAM_RAW);
$lat = is_numeric($latparam) ? (float)$latparam : null;
$lng = is_numeric($lngparam) ? (float)$lngparam : null;

if (!empty($qrurl)) {
    try {
        $urlparts = new moodle_url($qrurl);
        $parsedmeeting = (int)$urlparts->get_param('meeting');
        $parsedtoken = (string)$urlparts->get_param('token');
        if ($parsedmeeting > 0 && $parsedtoken !== '') {
            $meetingid = $parsedmeeting;
            $token = clean_param($parsedtoken, PARAM_ALPHANUMEXT);
        }
    } catch (Exception $e) {
        throw new \moodle_exception('invalidqrurl', 'mod_qratt');
    }
}

require_login();

$PAGE->set_url('/mod/qratt/scan.php', array('token' => $token, 'meeting' => $meetingid, 'id' => $id));
$PAGE->set_context(context_system::instance());

if (empty($meetingid) || empty($token)) {
    $PAGE->set_title(get_string('qrinvalid', 'qratt'));
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('qrinvalid', 'qratt'), 'notifyproblem');
    echo $OUTPUT->footer();
    exit;
}

$meeting = $DB->get_record('qratt_meetings', array('id' => $meetingid));
if (!$meeting) {
    $PAGE->set_title(get_string('error:meetingnotfound', 'qratt'));
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('error:meetingnotfound', 'qratt'), 'notifyproblem');
    echo $OUTPUT->footer();
    exit;
}

$qratt = $DB->get_record('qratt', array('id' => $meeting->qrattid), '*', MUST_EXIST);
$course = $DB->get_record('course', array('id' => $qratt->course), '*', MUST_EXIST);
$cm = get_coursemodule_from_instance('qratt', $qratt->id, $course->id, false, MUST_EXIST);

$coursecontext = context_course::instance($course->id);
$modulecontext = context_module::instance($cm->id);

$PAGE->set_url('/mod/qratt/scan.php', array('token' => $token, 'meeting' => $meetingid, 'id' => $cm->id));
$PAGE->set_context($modulecontext);
$PAGE->set_cm($cm, $course);
$PAGE->set_title(get_string('scanqr', 'qratt'));
$PAGE->set_heading(format_string($course->fullname));

if (!is_enrolled($coursecontext, $USER->id)) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('error:notenrolledincourse', 'qratt', format_string($course->fullname)), 'notifyproblem');
    echo $OUTPUT->footer();
    exit;
}

require_capability('mod/qratt:takeattendance', $modulecontext);

if (has_capability('mod/qratt:manage', $modulecontext) || !has_capability('mod/qratt:canbelisted', $modulecontext)) {
    throw new \moodle_exception('onlystudentscanattend', 'mod_qratt');
}

if (!\mod_qratt\local\attendance_service::is_ip_allowed($qratt)) {
    $PAGE->set_title(get_string('error:subnetdenied', 'qratt'));
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('error:subnetdenied', 'qratt'), 'notifyproblem');
    echo $OUTPUT->continue_button(new moodle_url('/mod/qratt/view.php', array('id' => $cm->id)));
    echo $OUTPUT->footer();
    exit;
}

if (!\mod_qratt\local\attendance_service::is_location_allowed($qratt, $lat, $lng)) {
    $PAGE->set_title(get_string('error:geodenied', 'qratt'));
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('error:geodenied', 'qratt'), 'notifyproblem');
    echo $OUTPUT->continue_button(new moodle_url('/mod/qratt/scanner.php', array('id' => $cm->id)));
    echo $OUTPUT->footer();
    exit;
}

$currenttime = time();

if ((int)$meeting->status !== QRATT_MEETING_ACTIVE) {
    $PAGE->set_title(get_string('error:meetingnotactive', 'qratt'));
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('error:meetingnotactive', 'qratt'), 'notifyproblem');
    echo $OUTPUT->continue_button(new moodle_url('/mod/qratt/view.php', array('id' => $cm->id)));
    echo $OUTPUT->footer();
    exit;
}

$verification = \mod_qratt\local\qr_service::verify_token($meeting, $token, $currenttime);
if (!$verification['valid']) {
    $errorstring = ($verification['reason'] === 'expired') ? 'qrexpired' : 'qrinvalid';
    $PAGE->set_title(get_string($errorstring, 'qratt'));
    echo $OUTPUT->header();
    echo html_writer::div(
        html_writer::tag('div',
            html_writer::tag('i', '', array('class' => 'fa fa-exclamation-triangle text-danger qratt-status-icon')) .
            html_writer::tag('h3', get_string($errorstring, 'qratt'), array('class' => 'mt-3')) .
            html_writer::div(
                html_writer::link(
                    new moodle_url('/mod/qratt/scanner.php', array('id' => $cm->id)),
                    get_string('scanagain', 'qratt'),
                    array('class' => 'btn btn-primary btn-lg mt-3')
                )
            ),
            array('class' => 'text-center')
        ),
        'card border-danger shadow-sm p-4 my-3'
    );
    echo $OUTPUT->footer();
    exit;
}

$existingattendance = $DB->get_record('qratt_attendance',
    array('meetingid' => $meetingid, 'userid' => $USER->id));

if ($existingattendance) {
    $PAGE->set_title(get_string('alreadymarked', 'qratt'));
    echo $OUTPUT->header();

    $statustext = get_string('present', 'qratt');
    $badgeclass = 'text-bg-success';
    switch ((int)$existingattendance->status) {
        case QRATT_STATUS_PRESENT:
            $statustext = get_string('present', 'qratt');
            $badgeclass = 'text-bg-success';
            break;
        case QRATT_STATUS_LATE:
            $statustext = get_string('late', 'qratt');
            $badgeclass = 'text-bg-warning';
            break;
        case QRATT_STATUS_EXCUSED:
            $statustext = get_string('excused', 'qratt');
            $badgeclass = 'text-bg-info';
            break;
        case QRATT_STATUS_SICK:
            $statustext = get_string('sick', 'qratt');
            $badgeclass = 'text-bg-primary';
            break;
        case QRATT_STATUS_ABSENT:
            $statustext = get_string('absent', 'qratt');
            $badgeclass = 'text-bg-danger';
            break;
    }

    echo html_writer::div(
        html_writer::tag('div',
            html_writer::tag('i', '', array('class' => 'fa fa-info-circle text-info qratt-status-icon')) .
            html_writer::tag('h3', get_string('alreadymarked', 'qratt'), array('class' => 'mt-3')) .
            html_writer::tag('p',
                get_string('yourcurrentstatus', 'qratt') . ': ' . html_writer::span($statustext, 'badge ' . $badgeclass),
                array('class' => 'lead mt-2')
            ),
            array('class' => 'text-center')
        ),
        'card border-info shadow-sm p-4 my-3'
    );
    echo html_writer::div(
        $OUTPUT->single_button(new moodle_url('/mod/qratt/view.php', array('id' => $cm->id)),
            get_string('continueto', 'qratt', format_string($qratt->name)), 'get'),
        'text-center mt-3'
    );
    echo $OUTPUT->footer();
    exit;
}

$attendancestatus = QRATT_STATUS_PRESENT;
$meetingstart = $meeting->starttime ? (int)$meeting->starttime : (int)$meeting->meetingdate;
$latethreshold = $meetingstart + (int)$meeting->activeduration;
if ($currenttime > $latethreshold) {
    $attendancestatus = QRATT_STATUS_LATE;
}

$attendancerecord = new stdClass();
$attendancerecord->meetingid = $meetingid;
$attendancerecord->userid = $USER->id;
$attendancerecord->status = $attendancestatus;
$attendancerecord->scantime = $currenttime;
$attendancerecord->ipaddress = getremoteaddr();
$attendancerecord->timecreated = $currenttime;
$attendancerecord->timemodified = $currenttime;

$attendanceid = $DB->insert_record('qratt_attendance', $attendancerecord);

$event = \mod_qratt\event\attendance_taken::create(array(
    'objectid' => $attendanceid,
    'context' => $modulecontext,
    'other' => array(
        'meetingid' => $meetingid,
        'status' => $attendancestatus,
    ),
));
$event->trigger();

qratt_update_grades($qratt, $USER->id);

// Update custom activity completion state if enabled.
$completion = new completion_info($course);
if ($completion->is_enabled($cm) && !empty($qratt->completionattendance)) {
    $completion->update_state($cm, COMPLETION_COMPLETE, $USER->id);
}

$PAGE->set_title(get_string('attendancemarked', 'qratt'));
echo $OUTPUT->header();

$islate = ($attendancestatus === QRATT_STATUS_LATE);
$statustext = $islate ? get_string('late', 'qratt') : get_string('present', 'qratt');
$cardborder = $islate ? 'border-warning' : 'border-success';
$iconclass = $islate ? 'fa fa-clock-o text-warning qratt-status-icon' : 'fa fa-check-circle text-success qratt-status-icon';
$badgeclass = $islate ? 'text-bg-warning' : 'text-bg-success';

echo html_writer::div(
    html_writer::tag('div',
        html_writer::tag('i', '', array('class' => $iconclass)) .
        html_writer::tag('h3', get_string('attendancemarked', 'qratt'), array('class' => 'mt-3')) .
        html_writer::tag('p',
            get_string('yourstatus', 'qratt') . ': ' . html_writer::span($statustext, 'badge ' . $badgeclass),
            array('class' => 'lead mt-2')
        ),
        array('class' => 'text-center')
    ),
    'card ' . $cardborder . ' shadow-sm p-4 my-3'
);

echo html_writer::div(
    html_writer::tag('h4', get_string('meetingdetails', 'qratt'), array('class' => 'h5 mb-3')) .
    html_writer::tag('p', html_writer::tag('strong', get_string('meetingnumber', 'qratt') . ': ') . (int)$meeting->meetingnumber, array('class' => 'mb-1')) .
    html_writer::tag('p', html_writer::tag('strong', get_string('topic', 'qratt') . ': ') . format_string($meeting->topic), array('class' => 'mb-1')) .
    html_writer::tag('p', html_writer::tag('strong', get_string('date', 'qratt') . ': ') . userdate($meeting->meetingdate), array('class' => 'mb-1')) .
    (!empty($meeting->location) ? html_writer::tag('p', html_writer::tag('strong', get_string('location', 'qratt') . ': ') . s($meeting->location), array('class' => 'mb-1')) : '') .
    html_writer::tag('p', html_writer::tag('strong', get_string('scantime', 'qratt') . ': ') . userdate($currenttime), array('class' => 'mb-0')),
    'card bg-light border-start border-4 border-primary p-3 mt-3'
);

echo html_writer::div(
    $OUTPUT->single_button(
        new moodle_url('/mod/qratt/view.php', array('id' => $cm->id)),
        get_string('continueto', 'qratt', format_string($qratt->name)),
        'get'
    ),
    'text-center mt-4'
);

echo $OUTPUT->footer();
