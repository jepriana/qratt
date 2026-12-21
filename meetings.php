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
 * Meeting management and manual attendance for QR Attendance.
 *
 * @package    mod_qratt
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(dirname(dirname(dirname(__FILE__))) . '/config.php');
require_once(dirname(__FILE__) . '/lib.php');
require_once($CFG->libdir . '/formslib.php');
require_once($CFG->libdir . '/completionlib.php');

$id = required_param('id', PARAM_INT);
$action = optional_param('action', 'list', PARAM_ALPHA);
$meetingid = optional_param('meetingid', 0, PARAM_INT);

$cm = get_coursemodule_from_id('qratt', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
$qratt = $DB->get_record('qratt', array('id' => $cm->instance), '*', MUST_EXIST);

require_login($course, true, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/qratt:manage', $context);

$PAGE->set_url('/mod/qratt/meetings.php', array('id' => $cm->id));
$PAGE->set_title(format_string($qratt->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

// Handle activate action.
if ($action === 'activate' && $meetingid) {
    require_sesskey();
    $meeting = $DB->get_record('qratt_meetings', array('id' => $meetingid, 'qrattid' => $qratt->id), '*', MUST_EXIST);

    if ((int)$meeting->status === QRATT_MEETING_INACTIVE) {
        $now = time();
        $DB->set_field('qratt_meetings', 'status', QRATT_MEETING_ENDED,
            array('qrattid' => $qratt->id, 'status' => QRATT_MEETING_ACTIVE));

        $meeting->status = QRATT_MEETING_ACTIVE;
        $meeting->starttime = $now;
        $meeting = \mod_qratt\local\qr_service::refresh_meeting_qr($meeting, true, $now);

        $event = \mod_qratt\event\meeting_status_changed::create(array(
            'objectid' => $meeting->id,
            'context' => $context,
            'other' => array('status' => QRATT_MEETING_ACTIVE),
        ));
        $event->trigger();

        redirect($PAGE->url, get_string('meetingactivated', 'qratt'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

// Handle end action.
if ($action === 'end' && $meetingid) {
    require_sesskey();
    $meeting = $DB->get_record('qratt_meetings', array('id' => $meetingid, 'qrattid' => $qratt->id), '*', MUST_EXIST);

    if ((int)$meeting->status === QRATT_MEETING_ACTIVE) {
        $meeting->status = QRATT_MEETING_ENDED;
        $meeting->endtime = time();
        $meeting->timemodified = time();
        $DB->update_record('qratt_meetings', $meeting);

        $event = \mod_qratt\event\meeting_status_changed::create(array(
            'objectid' => $meeting->id,
            'context' => $context,
            'other' => array('status' => QRATT_MEETING_ENDED),
        ));
        $event->trigger();

        redirect($PAGE->url, get_string('meetingended', 'qratt'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

// Handle delete action.
if ($action === 'delete' && $meetingid) {
    require_sesskey();
    $meeting = $DB->get_record('qratt_meetings', array('id' => $meetingid, 'qrattid' => $qratt->id), '*', MUST_EXIST);

    $DB->delete_records('qratt_attendance', array('meetingid' => $meeting->id));
    $DB->delete_records('qratt_meetings', array('id' => $meeting->id));
    qratt_update_grades($qratt);

    redirect($PAGE->url, get_string('meetingdeleted', 'qratt'), null, \core\output\notification::NOTIFY_SUCCESS);
}

// Handle manual attendance save.
if ($action === 'saveattendance' && $meetingid && data_submitted() && confirm_sesskey()) {
    require_capability('mod/qratt:manageattendances', $context);
    $meeting = $DB->get_record('qratt_meetings', array('id' => $meetingid, 'qrattid' => $qratt->id), '*', MUST_EXIST);

    $attendancedata = optional_param_array('attendance', array(), PARAM_INT);
    $saved = 0;
    $updated = 0;
    $now = time();
    $affectedusers = array();

    foreach ($attendancedata as $userid => $statusid) {
        $userid = (int)$userid;
        $statusid = (int)$statusid;

        $existing = $DB->get_record('qratt_attendance', array('meetingid' => $meetingid, 'userid' => $userid));

        if ($statusid === 0) {
            if ($existing) {
                $DB->delete_records('qratt_attendance', array('id' => $existing->id));
                $updated++;
                $affectedusers[] = $userid;
            }
            continue;
        }

        if ($existing) {
            if ((int)$existing->status !== $statusid) {
                $existing->status = $statusid;
                $existing->timemodified = $now;
                $existing->scantime = ($statusid === QRATT_STATUS_PRESENT || $statusid === QRATT_STATUS_LATE)
                    ? ($existing->scantime ?: $now) : null;
                $DB->update_record('qratt_attendance', $existing);
                $updated++;
                $affectedusers[] = $userid;
            }
        } else {
            $newrecord = new stdClass();
            $newrecord->meetingid = $meetingid;
            $newrecord->userid = $userid;
            $newrecord->status = $statusid;
            $newrecord->scantime = ($statusid === QRATT_STATUS_PRESENT || $statusid === QRATT_STATUS_LATE) ? $now : null;
            $newrecord->timecreated = $now;
            $newrecord->timemodified = $now;
            $DB->insert_record('qratt_attendance', $newrecord);
            $saved++;
            $affectedusers[] = $userid;
        }
    }

    qratt_update_grades($qratt);

    // Update custom completion state for affected students if enabled.
    $completion = new completion_info($course);
    if ($completion->is_enabled($cm) && !empty($qratt->completionattendance)) {
        foreach (array_unique($affectedusers) as $uid) {
            $completion->update_state($cm, COMPLETION_UNKNOWN, $uid);
        }
    }

    $message = get_string('attendanceupdated', 'qratt', array('saved' => $saved, 'updated' => $updated));
    redirect(
        new moodle_url('/mod/qratt/meetings.php', array('id' => $cm->id, 'action' => 'attendance', 'meetingid' => $meetingid)),
        $message,
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

/**
 * Single meeting form class.
 */
class meeting_form extends moodleform {

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $qratt = $this->_customdata['qratt'];
        $meeting = $this->_customdata['meeting'];
        $nextnumber = (int)($this->_customdata['nextnumber'] ?? 1);

        $mform->addElement('header', 'general', get_string('meetingform', 'qratt'));

        $mform->addElement('text', 'meetingnumber', get_string('meetingnumber', 'qratt'), array('size' => 6));
        $mform->setType('meetingnumber', PARAM_INT);
        $mform->setDefault('meetingnumber', $nextnumber);
        $mform->addRule('meetingnumber', null, 'required', null, 'client');
        $mform->addRule('meetingnumber', null, 'numeric', null, 'client');

        $mform->addElement('text', 'topic', get_string('meetingtopic', 'qratt'), array('size' => 60));
        $mform->setType('topic', PARAM_TEXT);
        $mform->addRule('topic', null, 'required', null, 'client');

        $mform->addElement('date_time_selector', 'meetingdate', get_string('meetingdate', 'qratt'));

        $mform->addElement('text', 'location', get_string('location', 'qratt'), array('size' => 60));
        $mform->setType('location', PARAM_TEXT);
        if (!$meeting && !empty($qratt->room)) {
            $mform->setDefault('location', $qratt->room);
        }

        $mform->addElement('duration', 'activeduration', get_string('activeduration', 'qratt'),
            array('defaultunit' => MINSECS, 'optional' => false));
        $mform->addHelpButton('activeduration', 'activeduration', 'qratt');
        $mform->setDefault('activeduration', 1800);

        $coursecontext = context_course::instance($qratt->course);
        $teachers = get_enrolled_users($coursecontext, 'mod/qratt:manage', 0, 'u.id, u.firstname, u.lastname', 'u.lastname, u.firstname');
        $teacheroptions = array(0 => get_string('selectteacher', 'qratt'));
        foreach ($teachers as $teacher) {
            $teacheroptions[$teacher->id] = fullname($teacher);
        }
        $mform->addElement('select', 'teacherid', get_string('meetingteacher', 'qratt'), $teacheroptions);
        $mform->addHelpButton('teacherid', 'meetingteacher', 'qratt');

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        $mform->addElement('hidden', 'action');
        $mform->setType('action', PARAM_ALPHA);

        if ($meeting) {
            $mform->addElement('hidden', 'meetingid');
            $mform->setType('meetingid', PARAM_INT);
        }

        $this->add_action_buttons(true, $meeting ? get_string('savechanges') : get_string('addmeeting', 'qratt'));
    }

    /**
     * Validate form data.
     */
    public function validation($data, $files) {
        global $DB;
        $errors = parent::validation($data, $files);

        $qratt = $this->_customdata['qratt'];
        $meeting = $this->_customdata['meeting'];

        if ((int)$data['meetingnumber'] < 1) {
            $errors['meetingnumber'] = get_string('error:invalidmeetingnumber', 'qratt');
            return $errors;
        }

        if ($meeting) {
            $sql = "SELECT id FROM {qratt_meetings} WHERE qrattid = ? AND meetingnumber = ? AND id != ?";
            $params = array($qratt->id, (int)$data['meetingnumber'], $meeting->id);
        } else {
            $sql = "SELECT id FROM {qratt_meetings} WHERE qrattid = ? AND meetingnumber = ?";
            $params = array($qratt->id, (int)$data['meetingnumber']);
        }

        if ($DB->record_exists_sql($sql, $params)) {
            $errors['meetingnumber'] = get_string('meetingnumberexists', 'qratt');
        }

        return $errors;
    }
}

$maxnum = $DB->get_field_sql('SELECT MAX(meetingnumber) FROM {qratt_meetings} WHERE qrattid = ?', array($qratt->id));
$nextmeetingnumber = $maxnum ? ((int)$maxnum + 1) : 1;

if ($action === 'bulkadd') {
    $mform = new \mod_qratt\form\bulk_meetings_form(null, array('qratt' => $qratt, 'nextnumber' => $nextmeetingnumber));

    if ($mform->is_cancelled()) {
        redirect(new moodle_url('/mod/qratt/meetings.php', array('id' => $cm->id)));
    } else if ($data = $mform->get_data()) {
        $created = 0;
        $skipped = 0;
        $now = time();
        $intervalsecs = max(1, (int)$data->intervaldays) * DAYSECS;

        for ($i = 0; $i < (int)$data->meetingcount; $i++) {
            $num = (int)$data->startnumber + $i;
            if ($DB->record_exists('qratt_meetings', array('qrattid' => $qratt->id, 'meetingnumber' => $num))) {
                $skipped++;
                continue;
            }
            $newmeeting = new stdClass();
            $newmeeting->qrattid = $qratt->id;
            $newmeeting->meetingnumber = $num;
            $newmeeting->topic = trim($data->topicprefix) . ' ' . $num;
            $newmeeting->meetingdate = (int)$data->startdate + ($i * $intervalsecs);
            $newmeeting->location = $data->location;
            $newmeeting->activeduration = (int)$data->activeduration;
            $newmeeting->teacherid = ((int)$data->teacherid > 0) ? (int)$data->teacherid : null;
            $newmeeting->status = QRATT_MEETING_INACTIVE;
            $newmeeting->timecreated = $now;
            $newmeeting->timemodified = $now;
            $DB->insert_record('qratt_meetings', $newmeeting);
            $created++;
        }

        redirect(
            new moodle_url('/mod/qratt/meetings.php', array('id' => $cm->id)),
            get_string('bulkmeetingscreated', 'qratt', array('created' => $created, 'skipped' => $skipped)),
            0,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }

    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('bulkaddmeetings', 'qratt'));
    $mform->set_data(array('id' => $cm->id, 'action' => 'bulkadd'));
    $mform->display();

} else if ($action === 'add' || $action === 'edit') {
    $meeting = null;
    if ($action === 'edit' && $meetingid) {
        $meeting = $DB->get_record('qratt_meetings', array('id' => $meetingid, 'qrattid' => $qratt->id), '*', MUST_EXIST);
    }

    $mform = new meeting_form(null, array('qratt' => $qratt, 'meeting' => $meeting, 'nextnumber' => $nextmeetingnumber));

    if ($mform->is_cancelled()) {
        redirect(new moodle_url('/mod/qratt/meetings.php', array('id' => $cm->id)));
    } else if ($data = $mform->get_data()) {
        if ($meeting) {
            $meeting->meetingnumber = (int)$data->meetingnumber;
            $meeting->topic = $data->topic;
            $meeting->meetingdate = $data->meetingdate;
            $meeting->location = $data->location;
            $meeting->activeduration = (int)$data->activeduration;
            $meeting->teacherid = ((int)$data->teacherid > 0) ? (int)$data->teacherid : null;
            $meeting->timemodified = time();
            $DB->update_record('qratt_meetings', $meeting);

            redirect(
                new moodle_url('/mod/qratt/meetings.php', array('id' => $cm->id)),
                get_string('meetingupdated', 'qratt'),
                0,
                \core\output\notification::NOTIFY_SUCCESS
            );
        } else {
            $newmeeting = new stdClass();
            $newmeeting->qrattid = $qratt->id;
            $newmeeting->meetingnumber = (int)$data->meetingnumber;
            $newmeeting->topic = $data->topic;
            $newmeeting->meetingdate = $data->meetingdate;
            $newmeeting->location = $data->location;
            $newmeeting->activeduration = (int)$data->activeduration;
            $newmeeting->teacherid = ((int)$data->teacherid > 0) ? (int)$data->teacherid : null;
            $newmeeting->status = QRATT_MEETING_INACTIVE;
            $newmeeting->timecreated = time();
            $newmeeting->timemodified = time();
            $DB->insert_record('qratt_meetings', $newmeeting);

            redirect(
                new moodle_url('/mod/qratt/meetings.php', array('id' => $cm->id)),
                get_string('meetingcreated', 'qratt'),
                0,
                \core\output\notification::NOTIFY_SUCCESS
            );
        }
    }

    echo $OUTPUT->header();
    echo $OUTPUT->heading($action === 'add' ? get_string('addmeeting', 'qratt') : get_string('editmeeting', 'qratt'));

    if ($meeting) {
        $mform->set_data(array(
            'id' => $cm->id,
            'action' => 'edit',
            'meetingid' => $meeting->id,
            'meetingnumber' => $meeting->meetingnumber,
            'topic' => $meeting->topic,
            'meetingdate' => $meeting->meetingdate,
            'location' => $meeting->location,
            'activeduration' => $meeting->activeduration,
            'teacherid' => $meeting->teacherid,
        ));
    } else {
        $mform->set_data(array('id' => $cm->id, 'action' => 'add'));
    }

    $mform->display();

} else if ($action === 'attendance' && $meetingid) {
    require_capability('mod/qratt:manageattendances', $context);
    $meeting = $DB->get_record('qratt_meetings', array('id' => $meetingid, 'qrattid' => $qratt->id), '*', MUST_EXIST);

    $PAGE->requires->js_call_amd('mod_qratt/manual_attendance', 'init', array(array(
        'unsavedlabel' => get_string('unsavedchanges', 'qratt'),
    )));

    $currentgroup = groups_get_activity_group($cm, true);

    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('manualattendancefor', 'qratt', format_string($meeting->topic)), 2);

    groups_print_activity_menu($cm, new moodle_url('/mod/qratt/meetings.php', array(
        'id' => $cm->id,
        'action' => 'attendance',
        'meetingid' => $meetingid,
    )));

    $students = \mod_qratt\local\attendance_service::get_students($context, (int)$currentgroup);

    if (!$students) {
        echo $OUTPUT->notification(get_string('nostudents', 'qratt'), 'notifymessage');
    } else {
        $matrix = \mod_qratt\local\attendance_service::get_attendance_matrix(array($meetingid), array_keys($students));
        $attendances = $matrix[$meetingid] ?? array();

        $statusoptions = array(
            array('value' => 0, 'label' => get_string('notset', 'qratt'), 'shortlabel' => '—', 'btnclass' => 'btn-outline-secondary', 'outlineclass' => 'btn-outline-secondary'),
            array('value' => QRATT_STATUS_PRESENT, 'label' => get_string('present', 'qratt'), 'shortlabel' => 'P', 'btnclass' => 'btn-outline-success', 'outlineclass' => 'btn-outline-success'),
            array('value' => QRATT_STATUS_LATE, 'label' => get_string('late', 'qratt'), 'shortlabel' => 'L', 'btnclass' => 'btn-outline-warning', 'outlineclass' => 'btn-outline-warning'),
            array('value' => QRATT_STATUS_EXCUSED, 'label' => get_string('excused', 'qratt'), 'shortlabel' => 'E', 'btnclass' => 'btn-outline-info', 'outlineclass' => 'btn-outline-info'),
            array('value' => QRATT_STATUS_SICK, 'label' => get_string('sick', 'qratt'), 'shortlabel' => 'S', 'btnclass' => 'btn-outline-primary', 'outlineclass' => 'btn-outline-primary'),
            array('value' => QRATT_STATUS_ABSENT, 'label' => get_string('absent', 'qratt'), 'shortlabel' => 'A', 'btnclass' => 'btn-outline-danger', 'outlineclass' => 'btn-outline-danger'),
        );

        $present = $late = $excused = $sick = $absent = 0;
        $studentrows = array();

        foreach ($students as $student) {
            $rec = $attendances[(int)$student->id] ?? null;
            $currentstatus = $rec ? (int)$rec->status : null;
            $scantime = ($rec && !empty($rec->scantime)) ? userdate($rec->scantime, get_string('strftimetime')) : '';

            $currentstatustext = get_string('notset', 'qratt');
            $currentbadgeclass = 'text-bg-secondary';

            if ($currentstatus !== null) {
                switch ($currentstatus) {
                    case QRATT_STATUS_PRESENT:
                        $currentstatustext = get_string('present', 'qratt');
                        $currentbadgeclass = 'text-bg-success';
                        $present++;
                        break;
                    case QRATT_STATUS_LATE:
                        $currentstatustext = get_string('late', 'qratt');
                        $currentbadgeclass = 'text-bg-warning';
                        $late++;
                        break;
                    case QRATT_STATUS_EXCUSED:
                        $currentstatustext = get_string('excused', 'qratt');
                        $currentbadgeclass = 'text-bg-info';
                        $excused++;
                        break;
                    case QRATT_STATUS_SICK:
                        $currentstatustext = get_string('sick', 'qratt');
                        $currentbadgeclass = 'text-bg-primary';
                        $sick++;
                        break;
                    case QRATT_STATUS_ABSENT:
                        $currentstatustext = get_string('absent', 'qratt');
                        $currentbadgeclass = 'text-bg-danger';
                        $absent++;
                        break;
                }
            }

            $radios = array();
            foreach ($statusoptions as $opt) {
                $val = $opt['value'];
                $radios[] = array(
                    'userid' => (int)$student->id,
                    'value' => $val,
                    'label' => $opt['label'],
                    'shortlabel' => $opt['shortlabel'],
                    'outlineclass' => $opt['outlineclass'],
                    'checked' => (($val === 0 && $currentstatus === null) || ($val !== 0 && $currentstatus === $val)),
                );
            }

            $fullname = fullname($student);
            $studentrows[] = array(
                'userid' => (int)$student->id,
                'fullname' => $fullname,
                'email' => $student->email,
                'searchtext' => core_text::strtolower($fullname . ' ' . $student->email),
                'currentstatustext' => $currentstatustext,
                'currentbadgeclass' => $currentbadgeclass,
                'scantime' => $scantime,
                'radios' => $radios,
            );
        }

        $notset = max(0, count($students) - ($present + $late + $excused + $sick + $absent));
        $renderer = $PAGE->get_renderer('mod_qratt');
        $page = new \mod_qratt\output\manual_attendance_page(array(
            'meetingnumber' => (int)$meeting->meetingnumber,
            'topic' => format_string($meeting->topic),
            'meetingdate' => userdate($meeting->meetingdate),
            'location' => !empty($meeting->location) ? s($meeting->location) : '',
            'formaction' => (new moodle_url('/mod/qratt/meetings.php'))->out(false),
            'sesskey' => sesskey(),
            'cmid' => (int)$cm->id,
            'meetingid' => (int)$meetingid,
            'statusoptions' => $statusoptions,
            'students' => $studentrows,
            'backurl' => (new moodle_url('/mod/qratt/meetings.php', array('id' => $cm->id)))->out(false),
            'summary' => array(
                'present' => $present,
                'late' => $late,
                'excused' => $excused,
                'sick' => $sick,
                'absent' => $absent,
                'notset' => $notset,
            ),
        ));
        echo $renderer->render($page);
    }

} else {
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('meetings', 'qratt'), 2);

    $meetings = $DB->get_records('qratt_meetings', array('qrattid' => $qratt->id), 'meetingnumber ASC');

    if (!$meetings) {
        echo $OUTPUT->notification(get_string('nomeetings', 'qratt'), 'notifymessage');
        echo html_writer::tag('p', get_string('nomeetingsinfo', 'qratt'));
        echo html_writer::div(
            html_writer::link(
                new moodle_url('/mod/qratt/meetings.php', array('id' => $cm->id, 'action' => 'add')),
                get_string('addmeeting', 'qratt'),
                array('class' => 'btn btn-primary me-2')
            ) .
            html_writer::link(
                new moodle_url('/mod/qratt/meetings.php', array('id' => $cm->id, 'action' => 'bulkadd')),
                get_string('bulkaddmeetings', 'qratt'),
                array('class' => 'btn btn-outline-primary')
            ),
            'action-buttons mt-3'
        );
    } else {
        $table = new html_table();
        $table->attributes['class'] = 'table table-hover align-middle generaltable';
        $table->head = array(
            get_string('meetingnumber', 'qratt'),
            get_string('topic', 'qratt'),
            get_string('date', 'qratt'),
            get_string('location', 'qratt'),
            get_string('status', 'qratt'),
            get_string('actions', 'qratt'),
        );

        foreach ($meetings as $meeting) {
            $statustext = get_string('inactive', 'qratt');
            $badgeclass = 'text-bg-secondary';

            switch ((int)$meeting->status) {
                case QRATT_MEETING_ACTIVE:
                    $statustext = get_string('active', 'qratt');
                    $badgeclass = 'text-bg-success';
                    break;
                case QRATT_MEETING_ENDED:
                    $statustext = get_string('ended', 'qratt');
                    $badgeclass = 'text-bg-dark';
                    break;
            }

            $actions = array();
            if ((int)$meeting->status === QRATT_MEETING_INACTIVE) {
                $actions[] = html_writer::link(
                    new moodle_url('/mod/qratt/meetings.php',
                        array('id' => $cm->id, 'action' => 'activate', 'meetingid' => $meeting->id, 'sesskey' => sesskey())),
                    get_string('activate', 'qratt'),
                    array('class' => 'btn btn-primary btn-sm')
                );
            } else if ((int)$meeting->status === QRATT_MEETING_ACTIVE) {
                $actions[] = html_writer::link(
                    new moodle_url('/mod/qratt/qrcode.php', array('id' => $cm->id, 'meetingid' => $meeting->id)),
                    get_string('showqr', 'qratt'),
                    array('class' => 'btn btn-success btn-sm', 'target' => '_blank')
                );
                $actions[] = html_writer::link(
                    new moodle_url('/mod/qratt/meetings.php',
                        array('id' => $cm->id, 'action' => 'end', 'meetingid' => $meeting->id, 'sesskey' => sesskey())),
                    get_string('endmeeting', 'qratt'),
                    array('class' => 'btn btn-warning btn-sm')
                );
            }

            if (has_capability('mod/qratt:manageattendances', $context)) {
                $actions[] = html_writer::link(
                    new moodle_url('/mod/qratt/meetings.php', array('id' => $cm->id, 'action' => 'attendance', 'meetingid' => $meeting->id)),
                    get_string('view'),
                    array('class' => 'btn btn-info btn-sm')
                );
            }

            $actions[] = html_writer::link(
                new moodle_url('/mod/qratt/meetings.php', array('id' => $cm->id, 'action' => 'edit', 'meetingid' => $meeting->id)),
                get_string('edit', 'moodle'),
                array('class' => 'btn btn-secondary btn-sm')
            );

            $actions[] = html_writer::link(
                new moodle_url('/mod/qratt/meetings.php',
                    array('id' => $cm->id, 'action' => 'delete', 'meetingid' => $meeting->id, 'sesskey' => sesskey())),
                get_string('delete', 'moodle'),
                array(
                    'class' => 'btn btn-danger btn-sm',
                    'data-confirmation' => 'modal',
                    'data-confirmation-title-str' => json_encode(array('deletemeeting', 'mod_qratt')),
                    'data-confirmation-content-str' => json_encode(array('confirmdeletion', 'mod_qratt')),
                    'data-confirmation-yes-button-str' => json_encode(array('delete', 'moodle')),
                )
            );

            $table->data[] = array(
                (int)$meeting->meetingnumber,
                format_string($meeting->topic),
                userdate($meeting->meetingdate),
                !empty($meeting->location) ? s($meeting->location) : '-',
                html_writer::span($statustext, 'badge ' . $badgeclass),
                html_writer::div(implode(' ', $actions), 'd-flex flex-wrap gap-1'),
            );
        }

        echo html_writer::table($table);

        echo html_writer::div(
            html_writer::div(
                html_writer::link(
                    new moodle_url('/mod/qratt/meetings.php', array('id' => $cm->id, 'action' => 'add')),
                    get_string('addmeeting', 'qratt'),
                    array('class' => 'btn btn-primary')
                ) .
                html_writer::link(
                    new moodle_url('/mod/qratt/meetings.php', array('id' => $cm->id, 'action' => 'bulkadd')),
                    get_string('bulkaddmeetings', 'qratt'),
                    array('class' => 'btn btn-outline-primary')
                ) .
                html_writer::link(
                    new moodle_url('/mod/qratt/student_report.php', array('id' => $cm->id)),
                    get_string('printstudentreport', 'qratt'),
                    array('class' => 'btn btn-secondary', 'target' => '_blank')
                ) .
                html_writer::link(
                    new moodle_url('/mod/qratt/teacher_report.php', array('id' => $cm->id)),
                    get_string('printteacherreport', 'qratt'),
                    array('class' => 'btn btn-secondary', 'target' => '_blank')
                ),
                'button-group d-flex flex-wrap align-items-center gap-2'
            ),
            'action-buttons mt-3'
        );
    }
}

echo $OUTPUT->footer();
