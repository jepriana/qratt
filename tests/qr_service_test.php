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
 * Unit tests for mod_qratt\local\qr_service, attendance_service, and course reset.
 *
 * @package    mod_qratt
 * @category   test
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_qratt;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/qratt/lib.php');

use mod_qratt\local\attendance_service;
use mod_qratt\local\qr_service;

/**
 * Tests for QR service, attendance service, and course reset.
 */
class qr_service_test extends \advanced_testcase {

    /**
     * Test HMAC-SHA256 token generation, verification, rollover grace period, and expiry rejection.
     */
    public function test_hmac_token_verification_and_grace_period() {
        $this->resetAfterTest(true);
        set_config('qrrefreshinterval', 30, 'mod_qratt');
        set_config('qrgraceperiod', 5, 'mod_qratt');

        $now = 1700000000;
        $expiry = $now + 30;
        $meeting = (object)[
            'id' => 42,
            'qrexpiry' => $expiry,
        ];

        $token = qr_service::generate_token(42, $expiry);
        $this->assertEquals(64, strlen($token), 'HMAC-SHA256 hex token should be 64 characters');

        // Valid within active window.
        $res = qr_service::verify_token($meeting, $token, $now + 10);
        $this->assertTrue($res['valid']);
        $this->assertEquals('ok', $res['reason']);

        // Still valid within 5-second grace window after expiry.
        $resgrace = qr_service::verify_token($meeting, $token, $expiry + 4);
        $this->assertTrue($resgrace['valid']);

        // Rejected after grace window expires.
        $resexpired = qr_service::verify_token($meeting, $token, $expiry + 10);
        $this->assertFalse($resexpired['valid']);
        $this->assertEquals('expired', $resexpired['reason']);

        // Tampered token rejected as invalid.
        $resinvalid = qr_service::verify_token($meeting, str_repeat('a', 64), $now + 10);
        $this->assertFalse($resinvalid['valid']);
        $this->assertEquals('invalid', $resinvalid['reason']);
    }

    /**
     * Test standardized attendance percentage formula: (present + late) / (total - excused) * 100.
     */
    public function test_calculate_percentage() {
        $this->assertEquals(100.0, attendance_service::calculate_percentage(8, 2, 2, 12));
        $this->assertEquals(75.0, attendance_service::calculate_percentage(5, 1, 2, 10));
        $this->assertEquals(80.0, attendance_service::calculate_percentage(3, 1, 1, 7, 1));
        $this->assertEquals(0.0, attendance_service::calculate_percentage(0, 0, 5, 5));
        $this->assertEquals(0.0, attendance_service::calculate_percentage(0, 0, 0, 0));
    }

    /**
     * Test IP subnet restriction helper.
     */
    public function test_subnet_restriction() {
        $this->resetAfterTest(true);

        $qratt = (object)['allowedsubnet' => '192.168.10.0/24'];
        $this->assertTrue(attendance_service::is_ip_allowed($qratt, '192.168.10.55'));
        $this->assertFalse(attendance_service::is_ip_allowed($qratt, '10.0.0.5'));

        $unrestricted = (object)['allowedsubnet' => ''];
        $this->assertTrue(attendance_service::is_ip_allowed($unrestricted, '203.0.113.10'));
    }

    /**
     * Test course reset clears attendance records cleanly.
     */
    public function test_course_reset_userdata() {
        global $DB;
        $this->resetAfterTest(true);

        $generator = $this->getDataGenerator()->get_plugin_generator('mod_qratt');
        $scenario = $generator->create_test_scenario(['num_students' => 2, 'num_meetings' => 2]);

        foreach ($scenario->meetings as $m) {
            foreach ($scenario->students as $s) {
                $generator->create_attendance(['meetingid' => $m->id, 'userid' => $s->id, 'status' => QRATT_STATUS_PRESENT]);
            }
        }
        $this->assertEquals(4, $DB->count_records('qratt_attendance'));

        $resetdata = (object)[
            'courseid' => $scenario->course->id,
            'reset_qratt_attendance' => 1,
            'reset_qratt_meetings' => 0,
        ];
        qratt_reset_userdata($resetdata);

        $this->assertEquals(0, $DB->count_records('qratt_attendance'));
        $this->assertEquals(2, $DB->count_records('qratt_meetings', ['qrattid' => $scenario->qratt->id]));
    }
}
