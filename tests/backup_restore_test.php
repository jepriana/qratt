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
 * Backup and restore round-trip tests for mod_qratt.
 *
 * @package    mod_qratt
 * @category   test
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_qratt;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

/**
 * Tests for Moodle 2 backup and restore of mod_qratt.
 */
class backup_restore_test extends \advanced_testcase {

    /**
     * Test full course backup and restore preserves meetings and attendance records.
     */
    public function test_backup_and_restore_course() {
        global $DB, $USER;

        $this->resetAfterTest(true);
        $this->setAdminUser();

        $generator = $this->getDataGenerator()->get_plugin_generator('mod_qratt');
        $scenario = $generator->create_test_scenario(['num_students' => 2, 'num_meetings' => 2]);

        foreach ($scenario->meetings as $m) {
            foreach ($scenario->students as $s) {
                $generator->create_attendance([
                    'meetingid' => $m->id,
                    'userid' => $s->id,
                    'status' => QRATT_STATUS_PRESENT,
                ]);
            }
        }

        // Perform backup and extract archive to temp restore directory.
        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $scenario->course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id
        );
        $bc->execute_plan();
        $results = $bc->get_results();
        $file = $results['backup_destination'];
        $bc->destroy();

        $restoreid = \restore_controller::get_tempdir_name($scenario->course->id, $USER->id);
        $path = make_backup_temp_directory($restoreid);
        $fp = get_file_packer('application/vnd.moodle.backup');
        $file->extract_to_pathname($fp, $path);

        // Restore into a new course.
        $newcourseid = \restore_dbops::create_new_course('Restored', 'RESTORED', $scenario->course->category);
        $rc = new \restore_controller(
            $restoreid,
            $newcourseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        if ($rc->get_status() == \backup::STATUS_REQUIRE_CONV) {
            $rc->convert();
        }
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();

        // Verify restored qratt instance, meetings, and attendance records.
        $restoredqratt = $DB->get_record('qratt', ['course' => $newcourseid]);
        $this->assertNotEmpty($restoredqratt);
        $restoredmeetings = $DB->get_records('qratt_meetings', ['qrattid' => $restoredqratt->id]);
        $this->assertCount(2, $restoredmeetings);

        $totalrestoredatt = 0;
        foreach ($restoredmeetings as $rm) {
            $totalrestoredatt += $DB->count_records('qratt_attendance', ['meetingid' => $rm->id]);
        }
        $this->assertEquals(4, $totalrestoredatt);
    }
}
