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
 * Custom activity completion tests for mod_qratt.
 *
 * @package    mod_qratt
 * @category   test
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_qratt;

defined('MOODLE_INTERNAL') || die();

use mod_qratt\completion\custom_completion;

/**
 * Tests for mod_qratt\completion\custom_completion.
 */
class completion_test extends \advanced_testcase {

    /**
     * Test minimum attendance percentage completion rule.
     */
    public function test_custom_completion_attendance_threshold() {
        $this->resetAfterTest(true);

        $generator = $this->getDataGenerator()->get_plugin_generator('mod_qratt');
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');

        $qratt = $generator->create_instance([
            'course' => $course->id,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionattendance' => 75,
        ]);

        $m1 = $generator->create_meeting(['qrattid' => $qratt->id, 'meetingnumber' => 1]);
        $m2 = $generator->create_meeting(['qrattid' => $qratt->id, 'meetingnumber' => 2]);
        $m3 = $generator->create_meeting(['qrattid' => $qratt->id, 'meetingnumber' => 3]);
        $m4 = $generator->create_meeting(['qrattid' => $qratt->id, 'meetingnumber' => 4]);

        $cm = \cm_info::create(get_coursemodule_from_instance('qratt', $qratt->id, $course->id));
        $customcompletion = new custom_completion($cm, $student->id);

        // 2/4 = 50% -> incomplete.
        $generator->create_attendance(['meetingid' => $m1->id, 'userid' => $student->id, 'status' => QRATT_STATUS_PRESENT]);
        $generator->create_attendance(['meetingid' => $m2->id, 'userid' => $student->id, 'status' => QRATT_STATUS_PRESENT]);
        $this->assertEquals(COMPLETION_INCOMPLETE, $customcompletion->get_state('completionattendance'));

        // 3/4 = 75% -> complete.
        $generator->create_attendance(['meetingid' => $m3->id, 'userid' => $student->id, 'status' => QRATT_STATUS_LATE]);
        $this->assertEquals(COMPLETION_COMPLETE, $customcompletion->get_state('completionattendance'));
    }
}
