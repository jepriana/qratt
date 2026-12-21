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
 * PHPUnit tests for geolocation proximity, dynamic statuses, and Sick/Excused workflow.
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

/**
 * Tests for v3.0.0 geolocation, dynamic statuses, and excuse requests.
 */
class excuse_and_geo_test extends \advanced_testcase {

    /**
     * Test Haversine geolocation distance and radius enforcement.
     */
    public function test_geolocation_proximity_check() {
        // Same point -> 0 meters.
        $this->assertEquals(0.0, attendance_service::haversine_distance(-7.7956, 110.3695, -7.7956, 110.3695));

        $qratt = (object)[
            'geolat' => -7.7956000,
            'geolng' => 110.3695000,
            'georadius' => 100,
        ];

        // ~11 meters away -> allowed.
        $this->assertTrue(attendance_service::is_location_allowed($qratt, -7.7957000, 110.3695000));

        // ~1.1 km away -> denied.
        $this->assertFalse(attendance_service::is_location_allowed($qratt, -7.8056000, 110.3695000));

        // Missing coordinates when georadius > 0 -> denied.
        $this->assertFalse(attendance_service::is_location_allowed($qratt, null, null));

        // Disabled geolocation (georadius = 0) -> always allowed.
        $qrattdisabled = (object)['geolat' => null, 'geolng' => null, 'georadius' => 0];
        $this->assertTrue(attendance_service::is_location_allowed($qrattdisabled, null, null));
    }

    /**
     * Test dynamic statuses loading from qratt_statuses master table.
     */
    public function test_dynamic_statuses_from_master_table() {
        global $DB;
        $this->resetAfterTest(true);

        $DB->set_field('qratt_statuses', 'description', 'Medical Leave', ['statusvalue' => QRATT_STATUS_SICK]);
        $statuses = attendance_service::get_statuses(true);

        $this->assertArrayHasKey(QRATT_STATUS_SICK, $statuses);
        $this->assertEquals('Medical Leave', $statuses[QRATT_STATUS_SICK]['label']);
    }

    /**
     * Test qratt_excuses persistence and cleanup on instance deletion.
     */
    public function test_excuse_request_lifecycle_and_cleanup() {
        global $DB;
        $this->resetAfterTest(true);

        $generator = $this->getDataGenerator()->get_plugin_generator('mod_qratt');
        $scenario = $generator->create_test_scenario(['num_students' => 1, 'num_meetings' => 1]);
        $meeting = $scenario->meetings[0];
        $student = $scenario->students[0];

        $excuseid = $DB->insert_record('qratt_excuses', (object)[
            'meetingid' => $meeting->id,
            'userid' => $student->id,
            'requestedstatus' => QRATT_STATUS_SICK,
            'reason' => 'Doctor appointment',
            'approvalstatus' => QRATT_EXCUSE_PENDING,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
        $this->assertTrue($DB->record_exists('qratt_excuses', ['id' => $excuseid]));

        qratt_delete_instance($scenario->qratt->id);
        $this->assertFalse($DB->record_exists('qratt_excuses', ['id' => $excuseid]));
    }
}
