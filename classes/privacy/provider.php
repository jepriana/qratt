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
 * Privacy Subsystem implementation for mod_qratt.
 *
 * @package    mod_qratt
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_qratt\privacy;

defined('MOODLE_INTERNAL') || die();

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\helper;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy API provider for mod_qratt.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\core_userlist_provider {

    /**
     * Describe personal data stored by this plugin.
     *
     * @param collection $collection The metadata collection.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('qratt_attendance', [
            'userid' => 'privacy:metadata:qratt_attendance:userid',
            'status' => 'privacy:metadata:qratt_attendance:status',
            'scantime' => 'privacy:metadata:qratt_attendance:scantime',
            'ipaddress' => 'privacy:metadata:qratt_attendance:ipaddress',
            'timecreated' => 'privacy:metadata:qratt_attendance:timecreated',
            'timemodified' => 'privacy:metadata:qratt_attendance:timemodified',
        ], 'privacy:metadata:qratt_attendance');

        $collection->add_database_table('qratt_meetings', [
            'teacherid' => 'privacy:metadata:qratt_meetings:teacherid',
        ], 'privacy:metadata:qratt_meetings');

        $collection->add_database_table('qratt_excuses', [
            'userid' => 'privacy:metadata:qratt_excuses:userid',
            'requestedstatus' => 'privacy:metadata:qratt_excuses:requestedstatus',
            'reason' => 'privacy:metadata:qratt_excuses:reason',
            'approvalstatus' => 'privacy:metadata:qratt_excuses:approvalstatus',
            'reviewerid' => 'privacy:metadata:qratt_excuses:reviewerid',
            'timecreated' => 'privacy:metadata:qratt_excuses:timecreated',
        ], 'privacy:metadata:qratt_excuses');

        $collection->add_subsystem_link('core_files', [], 'privacy:metadata:core_files');

        return $collection;
    }

    /**
     * Get the list of contexts containing user information for the specified user.
     *
     * @param int $userid The user to search.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();

        $sql = "SELECT DISTINCT c.id
                  FROM {context} c
                  JOIN {course_modules} cm ON cm.id = c.instanceid AND c.contextlevel = :contextlevel
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {qratt} q ON q.id = cm.instance
                  JOIN {qratt_meetings} qm ON qm.qrattid = q.id
             LEFT JOIN {qratt_attendance} qa ON qa.meetingid = qm.id
             LEFT JOIN {qratt_excuses} qe ON qe.meetingid = qm.id
                 WHERE qa.userid = :userid1 OR qm.teacherid = :userid2 OR qe.userid = :userid3 OR qe.reviewerid = :userid4";

        $contextlist->add_from_sql($sql, [
            'contextlevel' => CONTEXT_MODULE,
            'modname' => 'qratt',
            'userid1' => $userid,
            'userid2' => $userid,
            'userid3' => $userid,
            'userid4' => $userid,
        ]);

        return $contextlist;
    }

    /**
     * Get the list of users who have data within a context.
     *
     * @param userlist $userlist The userlist to populate.
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }

        $sql = "SELECT qa.userid
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {qratt} q ON q.id = cm.instance
                  JOIN {qratt_meetings} qm ON qm.qrattid = q.id
                  JOIN {qratt_attendance} qa ON qa.meetingid = qm.id
                 WHERE cm.id = :cmid";
        $userlist->add_from_sql('userid', $sql, ['modname' => 'qratt', 'cmid' => $context->instanceid]);

        $sqlteachers = "SELECT qm.teacherid AS userid
                          FROM {course_modules} cm
                          JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                          JOIN {qratt} q ON q.id = cm.instance
                          JOIN {qratt_meetings} qm ON qm.qrattid = q.id
                         WHERE cm.id = :cmid AND qm.teacherid IS NOT NULL";
        $userlist->add_from_sql('userid', $sqlteachers, ['modname' => 'qratt', 'cmid' => $context->instanceid]);
    }

    /**
     * Export all user data for the specified user, in the specified contexts.
     *
     * @param approved_contextlist $contextlist Approved contexts to export.
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        if (empty($contextlist->count())) {
            return;
        }

        $user = $contextlist->get_user();
        list($contextsql, $contextparams) = $DB->get_in_or_equal($contextlist->get_contextids(), SQL_PARAMS_NAMED);

        $sql = "SELECT qa.id, c.id AS contextid, qm.meetingnumber, qm.topic, qm.meetingdate,
                       qa.status, qa.scantime, qa.ipaddress, qa.timecreated, qa.timemodified
                  FROM {context} c
                  JOIN {course_modules} cm ON cm.id = c.instanceid AND c.contextlevel = :contextlevel
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {qratt} q ON q.id = cm.instance
                  JOIN {qratt_meetings} qm ON qm.qrattid = q.id
                  JOIN {qratt_attendance} qa ON qa.meetingid = qm.id
                 WHERE c.id {$contextsql} AND qa.userid = :userid
              ORDER BY c.id, qm.meetingnumber";

        $params = array_merge($contextparams, [
            'contextlevel' => CONTEXT_MODULE,
            'modname' => 'qratt',
            'userid' => $user->id,
        ]);

        $records = $DB->get_records_sql($sql, $params);
        $grouped = [];
        foreach ($records as $rec) {
            $grouped[$rec->contextid][] = (object)[
                'meetingnumber' => (int)$rec->meetingnumber,
                'topic' => $rec->topic,
                'meetingdate' => transform::datetime($rec->meetingdate),
                'status' => (int)$rec->status,
                'scantime' => $rec->scantime ? transform::datetime($rec->scantime) : null,
                'ipaddress' => $rec->ipaddress,
                'timecreated' => transform::datetime($rec->timecreated),
                'timemodified' => transform::datetime($rec->timemodified),
            ];
        }

        foreach ($grouped as $contextid => $items) {
            $context = \context::instance_by_id($contextid);
            $contextdata = helper::get_context_data($context, $user);
            $contextdata->attendance = $items;
            writer::with_context($context)->export_data([], $contextdata);
        }
    }

    /**
     * Delete all data for all users in the specified context.
     *
     * @param \context $context Specific context to delete data for.
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;

        if (!$context instanceof \context_module) {
            return;
        }

        $cm = get_coursemodule_from_id('qratt', $context->instanceid);
        if (!$cm) {
            return;
        }

        $meetings = $DB->get_records('qratt_meetings', ['qrattid' => $cm->instance], '', 'id');
        if (!empty($meetings)) {
            list($insql, $params) = $DB->get_in_or_equal(array_keys($meetings));
            $DB->delete_records_select('qratt_attendance', "meetingid {$insql}", $params);
            $DB->delete_records_select('qratt_excuses', "meetingid {$insql}", $params);
        }
        $fs = get_file_storage();
        $fs->delete_area_files($context->id, 'mod_qratt', 'excuseattachment');
    }

    /**
     * Delete all user data for the specified user, in the specified contexts.
     *
     * @param approved_contextlist $contextlist Approved contexts and user info.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;

        if (empty($contextlist->count())) {
            return;
        }

        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_module) {
                continue;
            }
            $cm = get_coursemodule_from_id('qratt', $context->instanceid);
            if (!$cm) {
                continue;
            }
            $meetings = $DB->get_records('qratt_meetings', ['qrattid' => $cm->instance], '', 'id');
            if (!empty($meetings)) {
                list($insql, $params) = $DB->get_in_or_equal(array_keys($meetings), SQL_PARAMS_NAMED);
                $params['userid'] = $userid;
                $DB->delete_records_select('qratt_attendance', "meetingid {$insql} AND userid = :userid", $params);
                $excuses = $DB->get_records_select('qratt_excuses', "meetingid {$insql} AND userid = :userid", $params, '', 'id');
                if (!empty($excuses)) {
                    $fs = get_file_storage();
                    foreach ($excuses as $ex) {
                        $fs->delete_area_files($context->id, 'mod_qratt', 'excuseattachment', $ex->id);
                    }
                    $DB->delete_records_select('qratt_excuses', "meetingid {$insql} AND userid = :userid", $params);
                }
            }
            // Clear teacherid references for this user in meetings.
            $DB->set_field('qratt_meetings', 'teacherid', null, ['qrattid' => $cm->instance, 'teacherid' => $userid]);
        }
    }

    /**
     * Delete multiple users within a single context.
     *
     * @param approved_userlist $userlist Approved context and user IDs.
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;

        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }
        $cm = get_coursemodule_from_id('qratt', $context->instanceid);
        if (!$cm) {
            return;
        }
        $userids = $userlist->get_userids();
        if (empty($userids)) {
            return;
        }

        $meetings = $DB->get_records('qratt_meetings', ['qrattid' => $cm->instance], '', 'id');
        if (!empty($meetings)) {
            list($meetinginsql, $meetingparams) = $DB->get_in_or_equal(array_keys($meetings), SQL_PARAMS_NAMED, 'm');
            list($userinsql, $userparams) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'u');
            $DB->delete_records_select(
                'qratt_attendance',
                "meetingid {$meetinginsql} AND userid {$userinsql}",
                array_merge($meetingparams, $userparams)
            );
        }

        list($tinsql, $tparams) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 't');
        $tparams['qrattid'] = $cm->instance;
        $DB->execute("UPDATE {qratt_meetings} SET teacherid = NULL WHERE qrattid = :qrattid AND teacherid {$tinsql}", $tparams);
    }
}
