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
 * Scheduled task to automatically close forgotten active meetings.
 *
 * @package    mod_qratt
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_qratt\task;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/qratt/lib.php');

/**
 * Closes active meetings that have exceeded the configured autocloseminutes window.
 */
class close_expired_meetings extends \core\task\scheduled_task {

    /**
     * Get task name for admin UI.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('taskcloseexpiredmeetings', 'mod_qratt');
    }

    /**
     * Execute scheduled task.
     */
    public function execute() {
        global $DB;

        $autocloseminutes = (int)get_config('mod_qratt', 'autocloseminutes');
        if ($autocloseminutes <= 0) {
            return;
        }

        $now = time();
        $cutoff = $now - ($autocloseminutes * MINSECS);

        $sql = "SELECT id, starttime
                  FROM {qratt_meetings}
                 WHERE status = :active
                   AND starttime IS NOT NULL
                   AND starttime <= :cutoff";

        $expired = $DB->get_records_sql($sql, [
            'active' => QRATT_MEETING_ACTIVE,
            'cutoff' => $cutoff,
        ]);

        foreach ($expired as $meeting) {
            $update = new \stdClass();
            $update->id = $meeting->id;
            $update->status = QRATT_MEETING_ENDED;
            $update->endtime = $now;
            $update->timemodified = $now;
            $DB->update_record('qratt_meetings', $update);
        }
    }
}
