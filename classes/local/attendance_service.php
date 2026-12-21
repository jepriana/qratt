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
 * Attendance query, statistics, grading, and access service for mod_qratt.
 *
 * @package    mod_qratt
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_qratt\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Service class providing bulk attendance queries, unified statistics, grade computation, and subnet checks.
 */
class attendance_service {

    /**
     * Get enrolled students for a module context, optionally filtered by group.
     *
     * Uses Moodle's capability model (canbelisted without manage) rather than hardcoded role shortnames.
     *
     * @param \context_module $context Module context.
     * @param int $groupid Group ID (0 for all participants).
     * @param string $fields SQL user fields to return.
     * @param string $sort SQL sort order.
     * @return array Array of user records keyed by user ID.
     */
    public static function get_students(
        \context_module $context,
        int $groupid = 0,
        string $fields = 'u.id, u.username, u.idnumber, u.firstname, u.lastname, u.email',
        string $sort = 'u.lastname, u.firstname'
    ): array {
        if (strpos($fields, 'firstname') !== false && strpos($fields, 'firstnamephonetic') === false) {
            $namefields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
            $fields = 'u.id, ' . $namefields . ', u.username, u.idnumber, u.email';
        }
        $users = get_enrolled_users($context, 'mod/qratt:canbelisted', $groupid, $fields, $sort);
        return self::filter_students_only($users, $context);
    }

    /**
     * Filter a list of users to include only students (users with canbelisted and without manage capability).
     *
     * @param array $users Array of user objects.
     * @param \context $context Module or course context.
     * @return array Filtered array keyed by user ID.
     */
    public static function filter_students_only(array $users, \context $context): array {
        $filtered = [];
        foreach ($users as $user) {
            if (
                has_capability('mod/qratt:canbelisted', $context, $user->id) &&
                !has_capability('mod/qratt:manage', $context, $user->id)
            ) {
                $filtered[$user->id] = $user;
            }
        }
        return $filtered;
    }

    /**
     * Bulk-load all attendance records for a set of meetings and students in a single SQL query.
     *
     * @param array $meetingids Array of meeting IDs.
     * @param array $studentids Array of student user IDs (empty = all users).
     * @return array Nested map: $matrix[$meetingid][$userid] = stdClass(id, meetingid, userid, status, scantime, ipaddress).
     */
    public static function get_attendance_matrix(array $meetingids, array $studentids = []): array {
        global $DB;

        if (empty($meetingids)) {
            return [];
        }

        list($meetinginsql, $params) = $DB->get_in_or_equal($meetingids, SQL_PARAMS_NAMED, 'm');
        $sql = "SELECT id, meetingid, userid, status, scantime, ipaddress
                  FROM {qratt_attendance}
                 WHERE meetingid {$meetinginsql}";

        if (!empty($studentids)) {
            list($studentinsql, $studentparams) = $DB->get_in_or_equal($studentids, SQL_PARAMS_NAMED, 'u');
            $sql .= " AND userid {$studentinsql}";
            $params = array_merge($params, $studentparams);
        }

        $records = $DB->get_records_sql($sql, $params);
        $matrix = [];
        foreach ($records as $record) {
            $matrix[(int)$record->meetingid][(int)$record->userid] = $record;
        }
        return $matrix;
    }

    /**
     * Calculate standardized attendance percentage: (present + late) / (total - excused - sick) * 100.
     *
     * @param int $present Present count.
     * @param int $late Late count.
     * @param int $excused Excused count.
     * @param int $total Total meetings count.
     * @param int $sick Sick count.
     * @return float Percentage rounded to 2 decimal places.
     */
    public static function calculate_percentage(int $present, int $late, int $excused, int $total, int $sick = 0): float {
        $attendable = $total - $excused - $sick;
        if ($attendable <= 0) {
            return 0.0;
        }
        return round((($present + $late) / $attendable) * 100, 2);
    }

    /**
     * Get attendance statistics for a single user across all meetings in a qratt activity (2 SQL queries).
     *
     * @param int $qrattid Activity instance ID.
     * @param int $userid User ID.
     * @return array Statistics array with total, present, late, excused, sick, absent, percentage.
     */
    public static function get_user_statistics(int $qrattid, int $userid): array {
        global $DB;

        $totalmeetings = (int)$DB->count_records('qratt_meetings', ['qrattid' => $qrattid]);
        if ($totalmeetings === 0) {
            return [
                'total' => 0,
                'present' => 0,
                'late' => 0,
                'excused' => 0,
                'sick' => 0,
                'absent' => 0,
                'percentage' => 0.0,
            ];
        }

        $sql = "SELECT a.status, COUNT(a.id) AS cnt
                  FROM {qratt_attendance} a
                  JOIN {qratt_meetings} m ON m.id = a.meetingid
                 WHERE m.qrattid = :qrattid AND a.userid = :userid
              GROUP BY a.status";
        $counts = $DB->get_records_sql($sql, ['qrattid' => $qrattid, 'userid' => $userid]);

        $present = isset($counts[QRATT_STATUS_PRESENT]) ? (int)$counts[QRATT_STATUS_PRESENT]->cnt : 0;
        $late = isset($counts[QRATT_STATUS_LATE]) ? (int)$counts[QRATT_STATUS_LATE]->cnt : 0;
        $excused = isset($counts[QRATT_STATUS_EXCUSED]) ? (int)$counts[QRATT_STATUS_EXCUSED]->cnt : 0;
        $sick = isset($counts[QRATT_STATUS_SICK]) ? (int)$counts[QRATT_STATUS_SICK]->cnt : 0;
        $absent = max(0, $totalmeetings - $present - $late - $excused - $sick);

        return [
            'total' => $totalmeetings,
            'present' => $present,
            'late' => $late,
            'excused' => $excused,
            'sick' => $sick,
            'absent' => $absent,
            'percentage' => self::calculate_percentage($present, $late, $excused, $totalmeetings, $sick),
        ];
    }

    /**
     * Get status grade weights from qratt_statuses master table.
     *
     * @return array Map of statusvalue => float weight (0.0 to 1.0).
     */
    public static function get_status_weights(): array {
        global $DB;

        $weights = [
            QRATT_STATUS_PRESENT => 1.0,
            QRATT_STATUS_ABSENT => 0.0,
            QRATT_STATUS_LATE => 0.5,
            QRATT_STATUS_EXCUSED => 0.0,
            QRATT_STATUS_SICK => 0.0,
        ];

        $records = $DB->get_records('qratt_statuses', null, '', 'statusvalue, grade');
        foreach ($records as $rec) {
            $weights[(int)$rec->statusvalue] = (float)$rec->grade;
        }
        return $weights;
    }

    /**
     * Compute raw grade values for Gradebook sync based on qratt_statuses weights.
     *
     * @param \stdClass $qratt Activity instance record.
     * @param int $userid Specific user ID, or 0 for all enrolled students.
     * @return array Array of stdClass(userid, rawgrade) keyed by userid.
     */
    public static function compute_grades(\stdClass $qratt, int $userid = 0): array {
        global $DB;

        $maxgrade = isset($qratt->grade) ? (int)$qratt->grade : 100;
        if ($maxgrade <= 0) {
            return [];
        }

        $meetings = $DB->get_records('qratt_meetings', ['qrattid' => $qratt->id], '', 'id');
        $totalmeetings = count($meetings);
        if ($totalmeetings === 0) {
            return [];
        }

        $cm = get_coursemodule_from_instance('qratt', $qratt->id, $qratt->course, false, IGNORE_MISSING);
        if (!$cm) {
            return [];
        }
        $context = \context_module::instance($cm->id);

        if ($userid > 0) {
            $studentids = [$userid];
        } else {
            $students = self::get_students($context, 0, 'u.id');
            $studentids = array_keys($students);
        }

        if (empty($studentids)) {
            return [];
        }

        $weights = self::get_status_weights();
        $matrix = self::get_attendance_matrix(array_keys($meetings), $studentids);

        $grades = [];
        foreach ($studentids as $sid) {
            $earned = 0.0;
            $excusedcount = 0;
            foreach ($meetings as $meeting) {
                $rec = $matrix[(int)$meeting->id][(int)$sid] ?? null;
                if ($rec) {
                    $status = (int)$rec->status;
                    $weight = $weights[$status] ?? 0.0;
                    if (($status === QRATT_STATUS_EXCUSED || $status === QRATT_STATUS_SICK) && $weight == 0.0) {
                        $excusedcount++;
                    }
                    $earned += $weight;
                }
            }
            $denominator = $totalmeetings - $excusedcount;
            $rawgrade = $denominator > 0 ? round(($earned / $denominator) * $maxgrade, 2) : 0.0;

            $grade = new \stdClass();
            $grade->userid = (int)$sid;
            $grade->rawgrade = min((float)$maxgrade, max(0.0, $rawgrade));
            $grades[(int)$sid] = $grade;
        }

        return $grades;
    }

    /**
     * Check whether the client IP address is permitted by the activity or global subnet restriction.
     *
     * @param \stdClass $qratt Activity instance record.
     * @param string|null $ip Client IP address (defaults to getremoteaddr()).
     * @return bool True if allowed, false if blocked.
     */
    public static function is_ip_allowed(\stdClass $qratt, ?string $ip = null): bool {
        $subnet = !empty($qratt->allowedsubnet) ? trim($qratt->allowedsubnet) : '';
        if ($subnet === '') {
            $subnet = trim((string)get_config('mod_qratt', 'defaultallowedsubnet'));
        }
        if ($subnet === '') {
            return true;
        }
        $ip = $ip ?? getremoteaddr();
        return address_in_subnet($ip, $subnet);
    }

    /**
     * Get ordered attendance status definitions from qratt_statuses master table.
     *
     * @param bool $visibleonly Return only statuses marked visible.
     * @return array List of status metadata arrays keyed by statusvalue.
     */
    public static function get_statuses(bool $visibleonly = true): array {
        global $DB;

        $defaults = [
            QRATT_STATUS_PRESENT => [
                'statusvalue' => QRATT_STATUS_PRESENT,
                'label' => get_string('present', 'mod_qratt'),
                'shortlabel' => 'P',
                'badgeclass' => 'text-bg-success',
                'outlineclass' => 'btn-outline-success',
                'grade' => 1.0,
                'visible' => 1,
                'sortorder' => 1,
            ],
            QRATT_STATUS_LATE => [
                'statusvalue' => QRATT_STATUS_LATE,
                'label' => get_string('late', 'mod_qratt'),
                'shortlabel' => 'L',
                'badgeclass' => 'text-bg-warning',
                'outlineclass' => 'btn-outline-warning',
                'grade' => 0.5,
                'visible' => 1,
                'sortorder' => 2,
            ],
            QRATT_STATUS_EXCUSED => [
                'statusvalue' => QRATT_STATUS_EXCUSED,
                'label' => get_string('excused', 'mod_qratt'),
                'shortlabel' => 'E',
                'badgeclass' => 'text-bg-info',
                'outlineclass' => 'btn-outline-info',
                'grade' => 0.0,
                'visible' => 1,
                'sortorder' => 3,
            ],
            QRATT_STATUS_SICK => [
                'statusvalue' => QRATT_STATUS_SICK,
                'label' => get_string('sick', 'mod_qratt'),
                'shortlabel' => 'S',
                'badgeclass' => 'text-bg-primary',
                'outlineclass' => 'btn-outline-primary',
                'grade' => 0.0,
                'visible' => 1,
                'sortorder' => 4,
            ],
            QRATT_STATUS_ABSENT => [
                'statusvalue' => QRATT_STATUS_ABSENT,
                'label' => get_string('absent', 'mod_qratt'),
                'shortlabel' => 'A',
                'badgeclass' => 'text-bg-danger',
                'outlineclass' => 'btn-outline-danger',
                'grade' => 0.0,
                'visible' => 1,
                'sortorder' => 5,
            ],
        ];

        $records = $DB->get_records('qratt_statuses', null, 'sortorder ASC, statusvalue ASC');
        if (empty($records)) {
            return $defaults;
        }

        $result = [];
        foreach ($records as $rec) {
            $val = (int)$rec->statusvalue;
            if ($visibleonly && empty($rec->visible)) {
                continue;
            }
            $base = $defaults[$val] ?? [
                'statusvalue' => $val,
                'label' => $rec->description,
                'shortlabel' => strtoupper(substr((string)$rec->description, 0, 1)),
                'badgeclass' => 'text-bg-secondary',
                'outlineclass' => 'btn-outline-secondary',
                'grade' => 0.0,
                'visible' => 1,
                'sortorder' => (int)$rec->sortorder,
            ];
            $base['label'] = !empty($rec->description) ? $rec->description : $base['label'];
            $base['grade'] = (float)$rec->grade;
            $base['visible'] = (int)$rec->visible;
            $base['sortorder'] = (int)$rec->sortorder;
            $result[$val] = $base;
        }

        return !empty($result) ? $result : $defaults;
    }

    /**
     * Calculate Haversine distance in meters between two GPS coordinates.
     *
     * @param float $lat1 Latitude 1 (degrees).
     * @param float $lng1 Longitude 1 (degrees).
     * @param float $lat2 Latitude 2 (degrees).
     * @param float $lng2 Longitude 2 (degrees).
     * @return float Distance in meters.
     */
    public static function haversine_distance(float $lat1, float $lng1, float $lat2, float $lng2): float {
        $earthradius = 6371000.0;
        $dlat = deg2rad($lat2 - $lat1);
        $dlng = deg2rad($lng2 - $lng1);
        $a = sin($dlat / 2) * sin($dlat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dlng / 2) * sin($dlng / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthradius * $c;
    }

    /**
     * Check whether the submitted GPS coordinates fall within the activity's allowed geolocation radius.
     *
     * @param \stdClass $qratt Activity instance record.
     * @param float|null $lat Student latitude.
     * @param float|null $lng Student longitude.
     * @return bool True if geolocation is disabled or coordinates are within radius.
     */
    public static function is_location_allowed(\stdClass $qratt, ?float $lat, ?float $lng): bool {
        $radius = isset($qratt->georadius) ? (int)$qratt->georadius : 0;
        if ($radius <= 0 || $qratt->geolat === null || $qratt->geolng === null || $qratt->geolat === '' || $qratt->geolng === '') {
            return true;
        }
        if ($lat === null || $lng === null) {
            return false;
        }
        $distance = self::haversine_distance((float)$qratt->geolat, (float)$qratt->geolng, $lat, $lng);
        return $distance <= $radius;
    }
}
