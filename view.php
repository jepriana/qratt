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
 * Prints a particular instance of qratt (Student Overview via Mustache template).
 *
 * @package    mod_qratt
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(dirname(dirname(dirname(__FILE__))) . '/config.php');
require_once(dirname(__FILE__) . '/lib.php');

$id = optional_param('id', 0, PARAM_INT);
$n  = optional_param('n', 0, PARAM_INT);

if ($id) {
    $cm     = get_coursemodule_from_id('qratt', $id, 0, false, MUST_EXIST);
    $course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
    $qratt  = $DB->get_record('qratt', array('id' => $cm->instance), '*', MUST_EXIST);
} else if ($n) {
    $qratt  = $DB->get_record('qratt', array('id' => $n), '*', MUST_EXIST);
    $course = $DB->get_record('course', array('id' => $qratt->course), '*', MUST_EXIST);
    $cm     = get_coursemodule_from_instance('qratt', $qratt->id, $course->id, false, MUST_EXIST);
} else {
    throw new \moodle_exception('missingidandcmid', 'moodle');
}

require_login($course, true, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/qratt:view', $context);

$event = \mod_qratt\event\course_module_viewed::create(array(
    'objectid' => $qratt->id,
    'context' => $context,
));
$event->add_record_snapshot('course', $course);
$event->add_record_snapshot('qratt', $qratt);
$event->trigger();

if (has_capability('mod/qratt:manage', $context)) {
    redirect(new moodle_url('/mod/qratt/meetings.php', array('id' => $cm->id)));
}

$PAGE->set_url('/mod/qratt/view.php', array('id' => $cm->id));
$PAGE->set_title(format_string($qratt->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

$meetings = $DB->get_records('qratt_meetings', array('qrattid' => $qratt->id), 'meetingdate DESC');
$matrix = \mod_qratt\local\attendance_service::get_attendance_matrix(array_keys($meetings), array((int)$USER->id));
$stats = qratt_get_user_statistics($qratt->id, $USER->id);

$hasactive = false;
$meetingrows = array();

foreach ($meetings as $meeting) {
    $mstatustext = get_string('inactive', 'qratt');
    $mbadge = 'text-bg-secondary';

    switch ((int)$meeting->status) {
        case QRATT_MEETING_ACTIVE:
            $mstatustext = get_string('active', 'qratt');
            $mbadge = 'text-bg-success';
            $hasactive = true;
            break;
        case QRATT_MEETING_ENDED:
            $mstatustext = get_string('ended', 'qratt');
            $mbadge = 'text-bg-dark';
            break;
    }

    $attendance = $matrix[(int)$meeting->id][(int)$USER->id] ?? null;
    $ustatustext = get_string('absent', 'qratt');
    $ubadge = 'text-bg-danger';

    if ($attendance) {
        switch ((int)$attendance->status) {
            case QRATT_STATUS_PRESENT:
                $ustatustext = get_string('present', 'qratt');
                $ubadge = 'text-bg-success';
                break;
            case QRATT_STATUS_LATE:
                $ustatustext = get_string('late', 'qratt');
                $ubadge = 'text-bg-warning';
                break;
            case QRATT_STATUS_EXCUSED:
                $ustatustext = get_string('excused', 'qratt');
                $ubadge = 'text-bg-info';
                break;
            case QRATT_STATUS_SICK:
                $ustatustext = get_string('sick', 'qratt');
                $ubadge = 'text-bg-primary';
                break;
        }
    }

    $meetingrows[] = array(
        'meetingnumber' => (int)$meeting->meetingnumber,
        'topic' => format_string($meeting->topic),
        'meetingdate' => userdate($meeting->meetingdate),
        'meetingstatustext' => $mstatustext,
        'meetingbadgeclass' => $mbadge,
        'userstatustext' => $ustatustext,
        'userbadgeclass' => $ubadge,
    );
}

$threshold = !empty($qratt->completionattendance) ? (int)$qratt->completionattendance : 75;
$isbelowthreshold = ($stats['total'] > 0 && $stats['percentage'] < $threshold);

$renderer = $PAGE->get_renderer('mod_qratt');
$page = new \mod_qratt\output\student_overview_page(array(
    'hasactive' => $hasactive,
    'scannerurl' => (new moodle_url('/mod/qratt/scanner.php', array('id' => $cm->id)))->out(false),
    'excuseurl' => (new moodle_url('/mod/qratt/excuse.php', array('id' => $cm->id)))->out(false),
    'stats' => $stats,
    'hasmeetings' => !empty($meetingrows),
    'meetings' => $meetingrows,
    'isbelowthreshold' => $isbelowthreshold,
    'belowthresholdmsg' => get_string('attendancebelowthreshold', 'qratt', array(
        'current' => $stats['percentage'],
        'required' => $threshold,
    )),
));

echo $OUTPUT->header();

if (!empty($qratt->intro)) {
    echo $OUTPUT->box(format_module_intro('qratt', $qratt, $cm->id), 'generalbox mod_introbox', 'qrattintro');
}

echo $OUTPUT->heading(get_string('overview', 'qratt'), 2);
echo $renderer->render($page);
echo $OUTPUT->footer();
