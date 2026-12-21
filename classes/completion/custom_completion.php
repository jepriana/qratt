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
 * Custom activity completion implementation for mod_qratt.
 *
 * @package    mod_qratt
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_qratt\completion;

defined('MOODLE_INTERNAL') || die();

use core_completion\activity_custom_completion;
use mod_qratt\local\attendance_service;

/**
 * Evaluates minimum attendance percentage completion rule for mod_qratt.
 */
class custom_completion extends activity_custom_completion {

    /**
     * Compute completion state for a custom rule.
     *
     * @param string $rule Rule name ('completionattendance').
     * @return int COMPLETION_COMPLETE or COMPLETION_INCOMPLETE.
     */
    public function get_state(string $rule): int {
        global $DB;

        $this->validate_rule($rule);

        $qratt = $DB->get_record('qratt', ['id' => $this->cm->instance], 'id, completionattendance', MUST_EXIST);
        $required = (int)$qratt->completionattendance;
        if ($required <= 0) {
            return COMPLETION_COMPLETE;
        }

        $stats = attendance_service::get_user_statistics((int)$qratt->id, (int)$this->userid);
        if ($stats['total'] === 0) {
            return COMPLETION_INCOMPLETE;
        }

        return ($stats['percentage'] >= $required) ? COMPLETION_COMPLETE : COMPLETION_INCOMPLETE;
    }

    /**
     * Fetch the list of custom completion rules defined by this module.
     *
     * @return array
     */
    public static function get_defined_custom_rules(): array {
        return ['completionattendance'];
    }

    /**
     * Return human-readable descriptions of custom completion rules.
     *
     * @return array
     */
    public function get_custom_rule_descriptions(): array {
        $required = (int)($this->cm->customdata['customcompletionrules']['completionattendance'] ?? 0);
        return [
            'completionattendance' => get_string('completiondetail:attendance', 'mod_qratt', $required),
        ];
    }

    /**
     * Return sort order of completion rules.
     *
     * @return array
     */
    public function get_sort_order(): array {
        return ['completionattendance'];
    }
}
