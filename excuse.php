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
 * Sick / Excused leave request submission (students) and approval queue (lecturers).
 *
 * @package    mod_qratt
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');
require_once($CFG->libdir . '/completionlib.php');

$id = required_param('id', PARAM_INT);
$action = optional_param('action', 'submit', PARAM_ALPHA);
$excuseid = optional_param('excuseid', 0, PARAM_INT);

$cm = get_coursemodule_from_id('qratt', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
$qratt = $DB->get_record('qratt', array('id' => $cm->instance), '*', MUST_EXIST);

require_login($course, true, $cm);

$context = context_module::instance($cm->id);
$canmanage = has_capability('mod/qratt:manageattendances', $context);

$PAGE->set_url('/mod/qratt/excuse.php', array('id' => $cm->id, 'action' => $action));
$PAGE->set_title(format_string($qratt->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

/**
 * Send Moodle notification to a student regarding their excuse request decision.
 *
 * @param stdClass $course Course object.
 * @param stdClass $cm Course module object.
 * @param stdClass $meeting Meeting record.
 * @param int $userid Student user ID.
 * @param bool $approved True if approved, false if rejected.
 */
function qratt_notify_excuse_decision(stdClass $course, stdClass $cm, stdClass $meeting, int $userid, bool $approved): void {
    global $DB, $USER;

    $recipient = $DB->get_record('user', array('id' => $userid));
    if (!$recipient) {
        return;
    }

    $decisionstr = $approved ? get_string('excuseapproved', 'mod_qratt') : get_string('excuserejected', 'mod_qratt');
    $a = (object)array(
        'meeting' => get_string('meeting', 'mod_qratt') . ' ' . (int)$meeting->meetingnumber . ': ' . format_string($meeting->topic),
        'decision' => $decisionstr,
        'course' => format_string($course->fullname),
    );

    $message = new \core\message\message();
    $message->component = 'mod_qratt';
    $message->name = 'excuse_decision';
    $message->userfrom = $USER;
    $message->userto = $recipient;
    $message->subject = get_string('excusedecisionsubject', 'mod_qratt', $a);
    $message->fullmessage = get_string('excusedecisionbody', 'mod_qratt', $a);
    $message->fullmessageformat = FORMAT_PLAIN;
    $message->fullmessagehtml = html_writer::tag('p', s($message->fullmessage));
    $message->smallmessage = $message->subject;
    $message->notification = 1;
    $message->contexturl = (new moodle_url('/mod/qratt/view.php', array('id' => $cm->id)))->out(false);
    $message->contexturlname = format_string($course->fullname);

    message_send($message);
}

// Lecturer Approve / Reject actions.
if (($action === 'approve' || $action === 'reject') && $excuseid) {
    require_capability('mod/qratt:manageattendances', $context);
    require_sesskey();

    $excuse = $DB->get_record('qratt_excuses', array('id' => $excuseid), '*', MUST_EXIST);
    $meeting = $DB->get_record('qratt_meetings', array('id' => $excuse->meetingid, 'qrattid' => $qratt->id), '*', MUST_EXIST);
    $now = time();

    $approved = ($action === 'approve');
    $excuse->approvalstatus = $approved ? QRATT_EXCUSE_APPROVED : QRATT_EXCUSE_REJECTED;
    $excuse->reviewerid = $USER->id;
    $excuse->timemodified = $now;
    $DB->update_record('qratt_excuses', $excuse);

    if ($approved) {
        $existing = $DB->get_record('qratt_attendance', array('meetingid' => $meeting->id, 'userid' => $excuse->userid));
        if ($existing) {
            $existing->status = (int)$excuse->requestedstatus;
            $existing->timemodified = $now;
            $DB->update_record('qratt_attendance', $existing);
        } else {
            $att = new stdClass();
            $att->meetingid = $meeting->id;
            $att->userid = $excuse->userid;
            $att->status = (int)$excuse->requestedstatus;
            $att->scantime = null;
            $att->timecreated = $now;
            $att->timemodified = $now;
            $DB->insert_record('qratt_attendance', $att);
        }

        qratt_update_grades($qratt, (int)$excuse->userid);

        $completion = new completion_info($course);
        if ($completion->is_enabled($cm) && !empty($qratt->completionattendance)) {
            $completion->update_state($cm, COMPLETION_UNKNOWN, (int)$excuse->userid);
        }
    }

    qratt_notify_excuse_decision($course, $cm, $meeting, (int)$excuse->userid, $approved);

    redirect(
        new moodle_url('/mod/qratt/excuse.php', array('id' => $cm->id, 'action' => 'manage')),
        $approved ? get_string('excuseapprovedmsg', 'mod_qratt') : get_string('excuserejectedmsg', 'mod_qratt'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

// Lecturer Review Queue view.
if ($action === 'manage' || $canmanage) {
    require_capability('mod/qratt:manageattendances', $context);

    $namefields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
    $sql = "SELECT e.*, m.meetingnumber, m.topic, m.meetingdate, {$namefields}, u.email
              FROM {qratt_excuses} e
              JOIN {qratt_meetings} m ON m.id = e.meetingid
              JOIN {user} u ON u.id = e.userid
             WHERE m.qrattid = :qrattid
          ORDER BY e.approvalstatus ASC, e.timecreated DESC";
    $requests = $DB->get_records_sql($sql, array('qrattid' => $qratt->id));
    $fs = get_file_storage();

    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('excuserequests', 'mod_qratt'), 2);

    if (empty($requests)) {
        echo $OUTPUT->notification(get_string('noexcuserequests', 'mod_qratt'), 'notifymessage');
    } else {
        $table = new html_table();
        $table->attributes['class'] = 'table table-hover align-middle generaltable';
        $table->head = array(
            get_string('student', 'mod_qratt'),
            get_string('meeting', 'mod_qratt'),
            get_string('excuserequesttype', 'mod_qratt'),
            get_string('excusereason', 'mod_qratt'),
            get_string('excuseattachment', 'mod_qratt'),
            get_string('status', 'mod_qratt'),
            get_string('actions', 'mod_qratt'),
        );

        foreach ($requests as $req) {
            $typebadge = ((int)$req->requestedstatus === QRATT_STATUS_SICK)
                ? html_writer::span(get_string('sick', 'mod_qratt'), 'badge text-bg-primary')
                : html_writer::span(get_string('excused', 'mod_qratt'), 'badge text-bg-info');

            $files = $fs->get_area_files($context->id, 'mod_qratt', 'excuseattachment', $req->id, 'id DESC', false);
            $attachmenthtml = '-';
            if (!empty($files)) {
                $file = reset($files);
                $fileurl = moodle_url::make_pluginfile_url(
                    $file->get_contextid(),
                    $file->get_component(),
                    $file->get_filearea(),
                    $file->get_itemid(),
                    $file->get_filepath(),
                    $file->get_filename()
                );
                $attachmenthtml = html_writer::link($fileurl, s($file->get_filename()), array('target' => '_blank'));
            }

            $statusbadge = html_writer::span(get_string('excusepending', 'mod_qratt'), 'badge text-bg-warning');
            if ((int)$req->approvalstatus === QRATT_EXCUSE_APPROVED) {
                $statusbadge = html_writer::span(get_string('excuseapproved', 'mod_qratt'), 'badge text-bg-success');
            } else if ((int)$req->approvalstatus === QRATT_EXCUSE_REJECTED) {
                $statusbadge = html_writer::span(get_string('excuserejected', 'mod_qratt'), 'badge text-bg-danger');
            }

            $actions = array();
            if ((int)$req->approvalstatus === QRATT_EXCUSE_PENDING) {
                $actions[] = html_writer::link(
                    new moodle_url('/mod/qratt/excuse.php', array(
                        'id' => $cm->id,
                        'action' => 'approve',
                        'excuseid' => $req->id,
                        'sesskey' => sesskey(),
                    )),
                    get_string('approve', 'mod_qratt'),
                    array('class' => 'btn btn-success btn-sm')
                );
                $actions[] = html_writer::link(
                    new moodle_url('/mod/qratt/excuse.php', array(
                        'id' => $cm->id,
                        'action' => 'reject',
                        'excuseid' => $req->id,
                        'sesskey' => sesskey(),
                    )),
                    get_string('reject', 'mod_qratt'),
                    array('class' => 'btn btn-danger btn-sm')
                );
            }

            $table->data[] = array(
                s(fullname($req)),
                get_string('meeting', 'mod_qratt') . ' ' . (int)$req->meetingnumber . ': ' . format_string($req->topic),
                $typebadge,
                s($req->reason),
                $attachmenthtml,
                $statusbadge,
                html_writer::div(implode(' ', $actions), 'd-flex gap-1'),
            );
        }

        echo html_writer::table($table);
    }

    echo html_writer::div(
        html_writer::link(
            new moodle_url('/mod/qratt/meetings.php', array('id' => $cm->id)),
            get_string('back', 'mod_qratt'),
            array('class' => 'btn btn-secondary mt-3')
        )
    );
    echo $OUTPUT->footer();
    exit;
}

// Student submission flow.
require_capability('mod/qratt:takeattendance', $context);

$meetings = $DB->get_records('qratt_meetings', array('qrattid' => $qratt->id), 'meetingnumber ASC');
$mform = new \mod_qratt\form\excuse_request_form(null, array('meetings' => $meetings));

if ($mform->is_cancelled()) {
    redirect(new moodle_url('/mod/qratt/view.php', array('id' => $cm->id)));
} else if ($data = $mform->get_data()) {
    $meeting = $DB->get_record('qratt_meetings', array('id' => $data->meetingid, 'qrattid' => $qratt->id), '*', MUST_EXIST);
    $reqstatus = ((int)$data->requestedstatus === QRATT_STATUS_SICK) ? QRATT_STATUS_SICK : QRATT_STATUS_EXCUSED;
    $now = time();

    $existing = $DB->get_record('qratt_excuses', array('meetingid' => $meeting->id, 'userid' => $USER->id));
    if ($existing) {
        $existing->requestedstatus = $reqstatus;
        $existing->reason = $data->reason;
        $existing->approvalstatus = QRATT_EXCUSE_PENDING;
        $existing->reviewerid = null;
        $existing->timemodified = $now;
        $DB->update_record('qratt_excuses', $existing);
        $itemid = $existing->id;
    } else {
        $record = new stdClass();
        $record->meetingid = $meeting->id;
        $record->userid = $USER->id;
        $record->requestedstatus = $reqstatus;
        $record->reason = $data->reason;
        $record->approvalstatus = QRATT_EXCUSE_PENDING;
        $record->timecreated = $now;
        $record->timemodified = $now;
        $itemid = $DB->insert_record('qratt_excuses', $record);
    }

    file_save_draft_area_files(
        $data->attachment,
        $context->id,
        'mod_qratt',
        'excuseattachment',
        $itemid,
        array('subdirs' => 0, 'maxfiles' => 1)
    );

    redirect(
        new moodle_url('/mod/qratt/view.php', array('id' => $cm->id)),
        get_string('excuserequestsubmitted', 'mod_qratt'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$mform->set_data(array('id' => $cm->id));

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('submitexcuserequest', 'mod_qratt'), 2);
if (empty($meetings)) {
    echo $OUTPUT->notification(get_string('nomeetings', 'mod_qratt'), 'notifymessage');
} else {
    $mform->display();
}
echo $OUTPUT->footer();
