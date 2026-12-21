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
 * Privacy API tests for mod_qratt.
 *
 * @package    mod_qratt
 * @category   test
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_qratt;

defined('MOODLE_INTERNAL') || die();

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;
use mod_qratt\privacy\provider;

/**
 * Privacy provider tests.
 */
class privacy_test extends provider_testcase {

    /**
     * Test context discovery, data export, and user data deletion.
     */
    public function test_privacy_export_and_delete() {
        global $DB;
        $this->resetAfterTest(true);

        $generator = $this->getDataGenerator()->get_plugin_generator('mod_qratt');
        $scenario = $generator->create_test_scenario(['num_students' => 2, 'num_meetings' => 1]);
        $cm = get_coursemodule_from_instance('qratt', $scenario->qratt->id, $scenario->course->id);
        $context = \context_module::instance($cm->id);

        $student1 = $scenario->students[0];
        $student2 = $scenario->students[1];
        $meeting = $scenario->meetings[0];

        $generator->create_attendance(['meetingid' => $meeting->id, 'userid' => $student1->id, 'status' => QRATT_STATUS_PRESENT]);
        $generator->create_attendance(['meetingid' => $meeting->id, 'userid' => $student2->id, 'status' => QRATT_STATUS_LATE]);

        // Context discovery.
        $contextlist = provider::get_contexts_for_userid($student1->id);
        $this->assertEquals([$context->id], $contextlist->get_contextids());

        // Export data for student1.
        $approved = new approved_contextlist($student1, 'mod_qratt', [$context->id]);
        provider::export_user_data($approved);
        $data = writer::with_context($context)->get_data([]);
        $this->assertNotEmpty($data->attendance);
        $this->assertCount(1, $data->attendance);

        // Delete data for student1 only.
        provider::delete_data_for_user($approved);
        $this->assertFalse($DB->record_exists('qratt_attendance', ['userid' => $student1->id]));
        $this->assertTrue($DB->record_exists('qratt_attendance', ['userid' => $student2->id]));
    }
}
