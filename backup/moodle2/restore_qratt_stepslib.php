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
 * Restore structure step for mod_qratt.
 *
 * @package    mod_qratt
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Structure step to restore one qratt activity.
 */
class restore_qratt_activity_structure_step extends restore_activity_structure_step {

    /**
     * Define the paths to be restored.
     *
     * @return array
     */
    protected function define_structure() {
        $paths = [];
        $userinfo = $this->get_setting_value('userinfo');

        $paths[] = new restore_path_element('qratt', '/activity/qratt');
        $paths[] = new restore_path_element('qratt_meeting', '/activity/qratt/meetings/meeting');
        if ($userinfo) {
            $paths[] = new restore_path_element('qratt_attendance', '/activity/qratt/meetings/meeting/attendances/attendance');
            $paths[] = new restore_path_element('qratt_excuse', '/activity/qratt/meetings/meeting/excuses/excuse');
        }

        return $this->prepare_activity_structure($paths);
    }

    /**
     * Process a qratt instance record.
     *
     * @param array $data Record data.
     */
    protected function process_qratt($data) {
        global $DB;

        $data = (object)$data;
        $data->course = $this->get_courseid();
        $data->timecreated = $this->apply_date_offset($data->timecreated ?? time());
        $data->timemodified = $this->apply_date_offset($data->timemodified ?? time());
        if (!isset($data->grade)) {
            $data->grade = 100;
        }

        $newitemid = $DB->insert_record('qratt', $data);
        $this->apply_activity_instance($newitemid);
    }

    /**
     * Process a qratt_meetings record.
     *
     * @param array $data Record data.
     */
    protected function process_qratt_meeting($data) {
        global $DB;

        $data = (object)$data;
        $oldid = $data->id;

        $data->qrattid = $this->get_new_parentid('qratt');
        $data->meetingdate = $this->apply_date_offset($data->meetingdate);
        $data->starttime = !empty($data->starttime) ? $this->apply_date_offset($data->starttime) : null;
        $data->endtime = !empty($data->endtime) ? $this->apply_date_offset($data->endtime) : null;
        $data->teacherid = !empty($data->teacherid) ? ($this->get_mappingid('user', $data->teacherid) ?: null) : null;
        // Never restore active QR codes/tokens from another course.
        $data->qrcode = null;
        $data->qrexpiry = null;
        if ((int)$data->status === QRATT_MEETING_ACTIVE) {
            $data->status = QRATT_MEETING_INACTIVE;
        }
        $data->timecreated = $this->apply_date_offset($data->timecreated ?? time());
        $data->timemodified = $this->apply_date_offset($data->timemodified ?? time());

        $newitemid = $DB->insert_record('qratt_meetings', $data);
        $this->set_mapping('qratt_meeting', $oldid, $newitemid);
    }

    /**
     * Process a qratt_attendance record.
     *
     * @param array $data Record data.
     */
    protected function process_qratt_attendance($data) {
        global $DB;

        $data = (object)$data;
        $data->meetingid = $this->get_new_parentid('qratt_meeting');
        $data->userid = $this->get_mappingid('user', $data->userid);
        if (empty($data->userid)) {
            return;
        }
        $data->scantime = !empty($data->scantime) ? $this->apply_date_offset($data->scantime) : null;
        $data->timecreated = $this->apply_date_offset($data->timecreated ?? time());
        $data->timemodified = $this->apply_date_offset($data->timemodified ?? time());

        $DB->insert_record('qratt_attendance', $data);
    }

    /**
     * Process a qratt_excuses record.
     *
     * @param array $data Record data.
     */
    protected function process_qratt_excuse($data) {
        global $DB;

        $data = (object)$data;
        $oldid = $data->id;
        $data->meetingid = $this->get_new_parentid('qratt_meeting');
        $data->userid = $this->get_mappingid('user', $data->userid);
        if (empty($data->userid)) {
            return;
        }
        $data->reviewerid = !empty($data->reviewerid) ? ($this->get_mappingid('user', $data->reviewerid) ?: null) : null;
        $data->timecreated = $this->apply_date_offset($data->timecreated ?? time());
        $data->timemodified = $this->apply_date_offset($data->timemodified ?? time());

        $newitemid = $DB->insert_record('qratt_excuses', $data);
        $this->set_mapping('qratt_excuse', $oldid, $newitemid, true);
    }

    /**
     * Execute after restore finishes.
     */
    protected function after_execute() {
        $this->add_related_files('mod_qratt', 'intro', null);
        $this->add_related_files('mod_qratt', 'excuseattachment', 'qratt_excuse');
    }
}
