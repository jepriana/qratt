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
 * External API tests for mod_qratt.
 *
 * @package    mod_qratt
 * @category   test
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_qratt;

defined('MOODLE_INTERNAL') || die();

use mod_qratt\external\get_qr_code;

/**
 * Tests for mod_qratt_get_qr_code external function.
 */
class external_test extends \advanced_testcase {

    /**
     * Test teacher can fetch QR SVG data URI and live scanned count.
     */
    public function test_get_qr_code_as_teacher() {
        $this->resetAfterTest(true);

        $generator = $this->getDataGenerator()->get_plugin_generator('mod_qratt');
        $scenario = $generator->create_test_scenario(['num_students' => 3, 'num_meetings' => 0]);
        $cm = get_coursemodule_from_instance('qratt', $scenario->qratt->id, $scenario->course->id);

        $meeting = $generator->create_meeting([
            'qrattid' => $scenario->qratt->id,
            'status' => QRATT_MEETING_ACTIVE,
        ]);
        $generator->create_attendance([
            'meetingid' => $meeting->id,
            'userid' => $scenario->students[0]->id,
            'status' => QRATT_STATUS_PRESENT,
        ]);

        $this->setUser($scenario->teacher);
        $result = get_qr_code::execute($cm->id, $meeting->id, true);

        $this->assertStringStartsWith('data:image/svg+xml;base64,', $result['qrcodedatauri']);
        $this->assertEquals(1, $result['scannedcount']);
        $this->assertEquals(3, $result['totalstudents']);
        $this->assertTrue($result['active']);
    }

    /**
     * Test student is denied access to mod_qratt_get_qr_code.
     */
    public function test_get_qr_code_denied_for_student() {
        $this->resetAfterTest(true);

        $generator = $this->getDataGenerator()->get_plugin_generator('mod_qratt');
        $scenario = $generator->create_test_scenario(['num_students' => 1, 'num_meetings' => 0]);
        $cm = get_coursemodule_from_instance('qratt', $scenario->qratt->id, $scenario->course->id);
        $meeting = $generator->create_meeting([
            'qrattid' => $scenario->qratt->id,
            'status' => QRATT_MEETING_ACTIVE,
        ]);

        $this->setUser($scenario->students[0]);
        $this->expectException(\required_capability_exception::class);
        get_qr_code::execute($cm->id, $meeting->id, false);
    }
}
