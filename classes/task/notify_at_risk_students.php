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
 * Scheduled task to notify students whose attendance rate is below the required threshold.
 *
 * @package    mod_qratt
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_qratt\task;

defined('MOODLE_INTERNAL') || die();

use mod_qratt\local\attendance_service;

require_once($CFG->dirroot . '/mod/qratt/lib.php');

/**
 * Sends Moodle notifications to students below the activity's attendance threshold.
 */
class notify_at_risk_students extends \core\task\scheduled_task {

    /**
     * Get localized task name.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('tasknotifyatrisk', 'mod_qratt');
    }

    /**
     * Execute weekly at-risk notification check.
     */
    public function execute() {
        global $DB;

        $qratts = $DB->get_records('qratt');
        if (empty($qratts)) {
            return;
        }

        $noreply = \core_user::get_noreply_user();

        foreach ($qratts as $qratt) {
            $cm = get_coursemodule_from_instance('qratt', $qratt->id, $qratt->course, false, IGNORE_MISSING);
            if (!$cm || !$cm->visible) {
                continue;
            }
            $course = $DB->get_record('course', ['id' => $qratt->course]);
            if (!$course || !$course->visible) {
                continue;
            }

            $meetings = $DB->get_records('qratt_meetings', ['qrattid' => $qratt->id, 'status' => QRATT_MEETING_ENDED], '', 'id');
            $totalmeetings = count($meetings);
            if ($totalmeetings === 0) {
                continue;
            }

            $context = \context_module::instance($cm->id);
            $students = attendance_service::get_students($context, 0, 'u.id, u.firstname, u.lastname, u.email');
            if (empty($students)) {
                continue;
            }

            $threshold = !empty($qratt->completionattendance) ? (int)$qratt->completionattendance : 75;
            $matrix = attendance_service::get_attendance_matrix(array_keys($meetings), array_keys($students));

            foreach ($students as $student) {
                $present = $late = $excused = $sick = 0;
                foreach ($meetings as $m) {
                    $rec = $matrix[(int)$m->id][(int)$student->id] ?? null;
                    if ($rec) {
                        switch ((int)$rec->status) {
                            case QRATT_STATUS_PRESENT:
                                $present++;
                                break;
                            case QRATT_STATUS_LATE:
                                $late++;
                                break;
                            case QRATT_STATUS_EXCUSED:
                                $excused++;
                                break;
                            case QRATT_STATUS_SICK:
                                $sick++;
                                break;
                        }
                    }
                }

                $pct = attendance_service::calculate_percentage($present, $late, $excused, $totalmeetings, $sick);
                if ($pct < $threshold) {
                    $a = (object)[
                        'course' => format_string($course->fullname),
                        'activity' => format_string($qratt->name),
                        'current' => $pct,
                        'required' => $threshold,
                    ];

                    $message = new \core\message\message();
                    $message->component = 'mod_qratt';
                    $message->name = 'atrisk_alert';
                    $message->userfrom = $noreply;
                    $message->userto = $student;
                    $message->subject = get_string('atrisksubject', 'mod_qratt', $a);
                    $message->fullmessage = get_string('atriskbody', 'mod_qratt', $a);
                    $message->fullmessageformat = FORMAT_PLAIN;
                    $message->fullmessagehtml = \html_writer::tag('p', s($message->fullmessage));
                    $message->smallmessage = $message->subject;
                    $message->notification = 1;
                    $message->contexturl = (new \moodle_url('/mod/qratt/view.php', ['id' => $cm->id]))->out(false);
                    $message->contexturlname = format_string($qratt->name);

                    message_send($message);
                }
            }
        }
    }
}
