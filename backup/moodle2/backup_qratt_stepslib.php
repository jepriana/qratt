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
 * Backup structure step for mod_qratt.
 *
 * @package    mod_qratt
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Defines the complete qratt structure for backup, with file and id annotations.
 */
class backup_qratt_activity_structure_step extends backup_activity_structure_step {

    /**
     * Define the structure of the backup file.
     *
     * @return backup_nested_element
     */
    protected function define_structure() {
        $userinfo = $this->get_setting_value('userinfo');

        $qratt = new backup_nested_element('qratt', ['id'], [
            'name', 'intro', 'introformat', 'grade', 'allowedsubnet',
            'geolat', 'geolng', 'georadius', 'completionattendance',
            'semester', 'department', 'studyprogram', 'subject', 'credits',
            'classname', 'lecturer', 'dayofweek', 'scheduletime', 'room',
            'timemodified', 'timecreated',
        ]);

        $meetings = new backup_nested_element('meetings');
        $meeting = new backup_nested_element('meeting', ['id'], [
            'meetingnumber', 'topic', 'meetingdate', 'starttime', 'endtime',
            'location', 'activeduration', 'teacherid', 'status',
            'timecreated', 'timemodified',
        ]);

        $attendances = new backup_nested_element('attendances');
        $attendance = new backup_nested_element('attendance', ['id'], [
            'userid', 'status', 'scantime', 'ipaddress', 'timecreated', 'timemodified',
        ]);

        $excuses = new backup_nested_element('excuses');
        $excuse = new backup_nested_element('excuse', ['id'], [
            'userid', 'requestedstatus', 'reason', 'approvalstatus',
            'reviewerid', 'reviewnotes', 'timecreated', 'timemodified',
        ]);

        $qratt->add_child($meetings);
        $meetings->add_child($meeting);
        $meeting->add_child($attendances);
        $attendances->add_child($attendance);
        $meeting->add_child($excuses);
        $excuses->add_child($excuse);

        $qratt->set_source_table('qratt', ['id' => backup::VAR_ACTIVITYID]);
        $meeting->set_source_table('qratt_meetings', ['qrattid' => backup::VAR_PARENTID]);

        if ($userinfo) {
            $attendance->set_source_table('qratt_attendance', ['meetingid' => backup::VAR_PARENTID]);
            $excuse->set_source_table('qratt_excuses', ['meetingid' => backup::VAR_PARENTID]);
        }

        // Annotate user IDs.
        $meeting->annotate_ids('user', 'teacherid');
        $attendance->annotate_ids('user', 'userid');
        $excuse->annotate_ids('user', 'userid');
        $excuse->annotate_ids('user', 'reviewerid');

        // Annotate files.
        $qratt->annotate_files('mod_qratt', 'intro', null);
        $excuse->annotate_files('mod_qratt', 'excuseattachment', 'id');

        return $this->prepare_activity_structure($qratt);
    }
}
