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
 * Library of interface functions and constants for module QR Attendance
 *
 * @package    mod_qratt
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Attendance status constants.
define('QRATT_STATUS_PRESENT', 1);
define('QRATT_STATUS_ABSENT', 2);
define('QRATT_STATUS_LATE', 3);
define('QRATT_STATUS_EXCUSED', 4);
define('QRATT_STATUS_SICK', 5);

// Meeting status constants.
define('QRATT_MEETING_INACTIVE', 0);
define('QRATT_MEETING_ACTIVE', 1);
define('QRATT_MEETING_ENDED', 2);

// Excuse / Sick leave approval constants.
define('QRATT_EXCUSE_PENDING', 0);
define('QRATT_EXCUSE_APPROVED', 1);
define('QRATT_EXCUSE_REJECTED', 2);

/**
 * Return if the plugin supports $feature.
 *
 * @param string $feature Constant representing the feature.
 * @return mixed True if the feature is supported, null otherwise.
 */
function qratt_supports($feature) {
    switch ($feature) {
        case FEATURE_MOD_INTRO:
            return true;
        case FEATURE_SHOW_DESCRIPTION:
            return true;
        case FEATURE_BACKUP_MOODLE2:
            return true;
        case FEATURE_COMPLETION_TRACKS_VIEWS:
            return false;
        case FEATURE_COMPLETION_HAS_RULES:
            return true;
        case FEATURE_GRADE_HAS_GRADE:
            return true;
        case FEATURE_GRADE_OUTCOMES:
            return false;
        case FEATURE_GROUPINGS:
            return false;
        case FEATURE_GROUPS:
            return true;
        default:
            return null;
    }
}

/**
 * Saves a new instance of the qratt into the database.
 *
 * @param stdClass $qratt Submitted data from the form.
 * @param mod_qratt_mod_form|null $mform The form instance.
 * @return int The id of the newly inserted qratt record.
 */
function qratt_add_instance(stdClass $qratt, ?mod_qratt_mod_form $mform = null) {
    global $DB;

    $qratt->timecreated = time();
    $qratt->timemodified = time();
    if (!isset($qratt->grade)) {
        $qratt->grade = 100;
    }
    if (!isset($qratt->completionattendance)) {
        $qratt->completionattendance = 0;
    }

    $qratt->id = $DB->insert_record('qratt', $qratt);

    qratt_grade_item_update($qratt);

    return $qratt->id;
}

/**
 * Updates an instance of the qratt in the database.
 *
 * @param stdClass $qratt An object from the form.
 * @param mod_qratt_mod_form|null $mform The form instance.
 * @return bool Success/Fail.
 */
function qratt_update_instance(stdClass $qratt, ?mod_qratt_mod_form $mform = null) {
    global $DB;

    $qratt->timemodified = time();
    $qratt->id = $qratt->instance;
    if (!isset($qratt->grade)) {
        $qratt->grade = 100;
    }
    if (!isset($qratt->completionattendance)) {
        $qratt->completionattendance = 0;
    }

    $result = $DB->update_record('qratt', $qratt);

    qratt_grade_item_update($qratt);

    return $result;
}

/**
 * Removes an instance of the qratt from the database.
 *
 * @param int $id Id of the module instance.
 * @return bool Success/Failure.
 */
function qratt_delete_instance($id) {
    global $DB;

    if (!$qratt = $DB->get_record('qratt', array('id' => $id))) {
        return false;
    }

    // Delete all related records.
    $meetings = $DB->get_records('qratt_meetings', array('qrattid' => $id), '', 'id');
    if (!empty($meetings)) {
        list($insql, $params) = $DB->get_in_or_equal(array_keys($meetings));
        $DB->delete_records_select('qratt_attendance', "meetingid $insql", $params);
        $DB->delete_records_select('qratt_excuses', "meetingid $insql", $params);
    }
    $DB->delete_records('qratt_meetings', array('qrattid' => $id));

    qratt_grade_item_delete($qratt);

    $DB->delete_records('qratt', array('id' => $id));

    return true;
}

/**
 * Create or update grade item for the given qratt instance.
 *
 * @param stdClass $qratt Instance object with extra cmidnumber and modname property.
 * @param mixed $grades Optional array/object of grade(s); 'reset' means reset grades in gradebook.
 * @return int 0 if ok, error code otherwise.
 */
function qratt_grade_item_update(stdClass $qratt, $grades = null) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');

    // Do not create/update grade items if no course module exists (e.g., standalone unit tests).
    if (!get_coursemodule_from_instance('qratt', $qratt->id, $qratt->course, false, IGNORE_MISSING)) {
        return GRADE_UPDATE_OK;
    }

    $item = array();
    $item['itemname'] = clean_param($qratt->name, PARAM_NOTAGS);

    $gradevalue = isset($qratt->grade) ? (int)$qratt->grade : 100;
    if ($gradevalue > 0) {
        $item['gradetype'] = GRADE_TYPE_VALUE;
        $item['grademax'] = $gradevalue;
        $item['grademin'] = 0;
    } else if ($gradevalue < 0) {
        $item['gradetype'] = GRADE_TYPE_SCALE;
        $item['scaleid'] = -$gradevalue;
    } else {
        $item['gradetype'] = GRADE_TYPE_NONE;
    }

    if ($grades === 'reset') {
        $item['reset'] = true;
        $grades = null;
    }

    return grade_update('mod/qratt', $qratt->course, 'mod', 'qratt', $qratt->id, 0, $grades, $item);
}

/**
 * Delete grade item for given qratt instance.
 *
 * @param stdClass $qratt Instance object.
 * @return int 0 if ok, error code otherwise.
 */
function qratt_grade_item_delete(stdClass $qratt) {
    global $CFG, $DB;
    require_once($CFG->libdir . '/gradelib.php');

    if (!$DB->record_exists('grade_items', array('itemtype' => 'mod', 'itemmodule' => 'qratt', 'iteminstance' => $qratt->id))) {
        return GRADE_UPDATE_OK;
    }

    return grade_update('mod/qratt', $qratt->course, 'mod', 'qratt', $qratt->id, 0, null, array('deleted' => 1));
}

/**
 * Update grades in the gradebook for a given qratt instance.
 *
 * @param stdClass $qratt Instance object.
 * @param int $userid Specific user only, 0 means all participants.
 * @param bool $nullifnone If a single user is specified and has no grade, insert a null grade.
 */
function qratt_update_grades(stdClass $qratt, $userid = 0, $nullifnone = true) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');

    $gradevalue = isset($qratt->grade) ? (int)$qratt->grade : 100;
    if ($gradevalue == 0) {
        qratt_grade_item_update($qratt);
        return;
    }

    $grades = \mod_qratt\local\attendance_service::compute_grades($qratt, (int)$userid);
    if (!empty($grades)) {
        qratt_grade_item_update($qratt, $grades);
    } else if ($userid && $nullifnone) {
        $grade = new stdClass();
        $grade->userid = $userid;
        $grade->rawgrade = null;
        qratt_grade_item_update($qratt, $grade);
    } else {
        qratt_grade_item_update($qratt);
    }
}

/**
 * Implementation of the function for printing the form elements that control
 * whether the course reset functionality affects the qratt module.
 *
 * @param MoodleQuickForm $mform Form passed by reference.
 */
function qratt_reset_course_form_definition(&$mform) {
    $mform->addElement('header', 'qratt_reset_header', get_string('modulenameplural', 'mod_qratt'));
    $mform->addElement('advcheckbox', 'reset_qratt_attendance', get_string('resetattendance', 'mod_qratt'));
    $mform->addElement('advcheckbox', 'reset_qratt_meetings', get_string('resetmeetings', 'mod_qratt'));
}

/**
 * Course reset form defaults.
 *
 * @param stdClass $course Course object.
 * @return array Default values.
 */
function qratt_reset_course_form_defaults($course) {
    return array(
        'reset_qratt_attendance' => 1,
        'reset_qratt_meetings' => 0,
    );
}

/**
 * Actual implementation of the reset course functionality.
 *
 * @param stdClass $data The data submitted from the reset course form.
 * @return array Status array.
 */
function qratt_reset_userdata($data) {
    global $DB;

    $componentstr = get_string('modulenameplural', 'mod_qratt');
    $status = array();

    $qratts = $DB->get_records('qratt', array('course' => $data->courseid));
    if (empty($qratts)) {
        return $status;
    }

    $qrattids = array_keys($qratts);
    list($qrattinsql, $qrattparams) = $DB->get_in_or_equal($qrattids, SQL_PARAMS_NAMED, 'q');
    $meetings = $DB->get_records_select('qratt_meetings', "qrattid $qrattinsql", $qrattparams, '', 'id');
    $meetingids = array_keys($meetings);

    if (!empty($data->reset_qratt_attendance) || !empty($data->reset_qratt_meetings)) {
        if (!empty($meetingids)) {
            list($meetinginsql, $meetingparams) = $DB->get_in_or_equal($meetingids);
            $DB->delete_records_select('qratt_attendance', "meetingid $meetinginsql", $meetingparams);
            $DB->delete_records_select('qratt_excuses', "meetingid $meetinginsql", $meetingparams);
        }

        // Reset gradebook entries for each instance.
        foreach ($qratts as $qratt) {
            qratt_grade_item_update($qratt, 'reset');
        }

        $status[] = array(
            'component' => $componentstr,
            'item' => get_string('resetattendance', 'mod_qratt'),
            'error' => false,
        );
    }

    if (!empty($data->reset_qratt_meetings)) {
        $DB->delete_records_select('qratt_meetings', "qrattid $qrattinsql", $qrattparams);
        $status[] = array(
            'component' => $componentstr,
            'item' => get_string('resetmeetings', 'mod_qratt'),
            'error' => false,
        );
    } else if (!empty($data->reset_qratt_attendance) && !empty($meetingids)) {
        // Reset meeting statuses back to inactive and clear QR tokens when attendance is cleared.
        $DB->execute(
            "UPDATE {qratt_meetings}
                SET status = :inactive, starttime = NULL, endtime = NULL, qrcode = NULL, qrexpiry = NULL, timemodified = :now
              WHERE qrattid $qrattinsql",
            array_merge(array('inactive' => QRATT_MEETING_INACTIVE, 'now' => time()), $qrattparams)
        );
    }

    return $status;
}

/**
 * Filter users to ensure only students (not managers/teachers) are included.
 *
 * @param array $users Array of user objects.
 * @param context $context Context to check capabilities in.
 * @return array Filtered array containing only students.
 */
function qratt_filter_students_only($users, $context) {
    return \mod_qratt\local\attendance_service::filter_students_only($users, $context);
}

/**
 * Returns a small object with summary information about what a user has done with a given instance.
 *
 * @param stdClass $course Course object.
 * @param stdClass $user User object.
 * @param cm_info $mod Course module info.
 * @param stdClass $qratt Activity instance record.
 * @return stdClass Outline summary object.
 */
function qratt_user_outline($course, $user, $mod, $qratt) {
    $stats = \mod_qratt\local\attendance_service::get_user_statistics((int)$qratt->id, (int)$user->id);

    $result = new stdClass();
    $result->info = get_string('attendancerecord', 'qratt',
        array('present' => $stats['present'], 'total' => $stats['total']));
    $result->time = time();

    return $result;
}

/**
 * Prints a detailed representation of what a user has done with a given instance.
 *
 * @param stdClass $course The current course record.
 * @param stdClass $user The record of the user we are generating report for.
 * @param cm_info $mod Course module info.
 * @param stdClass $qratt The module instance record.
 * @return void
 */
function qratt_user_complete($course, $user, $mod, $qratt) {
    global $DB;

    $meetings = $DB->get_records('qratt_meetings', array('qrattid' => $qratt->id), 'meetingdate ASC');

    if (!$meetings) {
        echo get_string('nomeetings', 'qratt');
        return;
    }

    $matrix = \mod_qratt\local\attendance_service::get_attendance_matrix(array_keys($meetings), array((int)$user->id));

    $table = new html_table();
    $table->head = array(
        get_string('meetingnumber', 'qratt'),
        get_string('topic', 'qratt'),
        get_string('date', 'qratt'),
        get_string('status', 'qratt'),
    );

    foreach ($meetings as $meeting) {
        $attendance = $matrix[(int)$meeting->id][(int)$user->id] ?? null;

        $status = get_string('absent', 'qratt');
        if ($attendance) {
            switch ((int)$attendance->status) {
                case QRATT_STATUS_PRESENT:
                    $status = get_string('present', 'qratt');
                    break;
                case QRATT_STATUS_LATE:
                    $status = get_string('late', 'qratt');
                    break;
                case QRATT_STATUS_EXCUSED:
                    $status = get_string('excused', 'qratt');
                    break;
                case QRATT_STATUS_SICK:
                    $status = get_string('sick', 'qratt');
                    break;
            }
        }

        $table->data[] = array(
            (int)$meeting->meetingnumber,
            format_string($meeting->topic),
            userdate($meeting->meetingdate),
            $status,
        );
    }

    echo html_writer::table($table);
}

/**
 * Given a course and a time, this module should find recent activity.
 *
 * @param stdClass $course The course record.
 * @param bool $viewfullnames Should we display full names.
 * @param int $timestart All activity since this time.
 * @return bool
 */
function qratt_print_recent_activity($course, $viewfullnames, $timestart) {
    return false;
}

/**
 * Prepares the recent activity data.
 */
function qratt_get_recent_mod_activity(&$activities, &$index, $timestart, $courseid, $cmid, $userid = 0, $groupid = 0) {
}

/**
 * Prints single activity item.
 */
function qratt_print_recent_mod_activity($activity, $courseid, $detail, $modnames, $viewfullnames) {
}

/**
 * Generate a secure QR code URL for a meeting.
 *
 * @param int $meetingid The meeting id.
 * @param int $expiry The expiry timestamp for this QR code.
 * @return string The QR code URL content.
 */
function qratt_generate_qr_code($meetingid, $expiry) {
    return \mod_qratt\local\qr_service::generate_qr_url((int)$meetingid, (int)$expiry);
}

/**
 * Get attendance statistics for a user.
 *
 * @param int $qrattid The qratt instance id.
 * @param int $userid The user id.
 * @return array Statistics array.
 */
function qratt_get_user_statistics($qrattid, $userid) {
    return \mod_qratt\local\attendance_service::get_user_statistics((int)$qrattid, (int)$userid);
}

/**
 * Get the encryption key for QR code generation.
 *
 * @return string The encryption key.
 */
function qratt_get_encryption_key() {
    return \mod_qratt\local\qr_service::get_encryption_key();
}

/**
 * Get institution information for reports.
 *
 * @return stdClass Institution information object.
 */
function qratt_get_institution_info() {
    $info = new stdClass();
    $info->name = (string)(get_config('mod_qratt', 'institutionname') ?: '');
    $info->address = (string)(get_config('mod_qratt', 'institutionaddress') ?: '');
    $info->phone = (string)(get_config('mod_qratt', 'institutionphone') ?: '');
    $info->fax = (string)(get_config('mod_qratt', 'institutionfax') ?: '');
    $info->city = (string)(get_config('mod_qratt', 'institutioncity') ?: '');
    $info->website = (string)(get_config('mod_qratt', 'institutionwebsite') ?: '');
    $info->email = (string)(get_config('mod_qratt', 'institutionemail') ?: '');

    $info->includelogo = (bool)get_config('mod_qratt', 'includelogoinreports');
    $info->includeaddress = (bool)get_config('mod_qratt', 'includeaddressinreports');
    $info->includewebsite = (bool)get_config('mod_qratt', 'includewebsiteinreports');
    $info->includeemail = (bool)get_config('mod_qratt', 'includeemailinreports');
    $info->includecity = (bool)get_config('mod_qratt', 'includecityinreports');
    $info->includephone = (bool)get_config('mod_qratt', 'includephoneinreports');
    $info->includefax = (bool)get_config('mod_qratt', 'includefaxinreports');

    $info->includeinreports = !empty($info->name) && (
        $info->includeaddress || $info->includephone || $info->includefax ||
        $info->includewebsite || $info->includeemail || $info->includecity || $info->includelogo
    );

    return $info;
}

/**
 * Get institution logo URL for reports.
 *
 * @return string|null Logo URL or null if no logo configured.
 */
function qratt_get_institution_logo_url() {
    $fs = get_file_storage();
    $context = context_system::instance();

    $files = $fs->get_area_files($context->id, 'mod_qratt', 'institutionlogo', 0, 'timemodified DESC', false);

    if (!empty($files)) {
        $file = reset($files);
        return moodle_url::make_pluginfile_url(
            $file->get_contextid(),
            $file->get_component(),
            $file->get_filearea(),
            $file->get_itemid(),
            $file->get_filepath(),
            $file->get_filename()
        )->out();
    }

    return null;
}

/**
 * Serves files from the QR Attendance file areas.
 *
 * @param stdClass $course The course object.
 * @param stdClass $cm The course module object.
 * @param context $context The qratt's context.
 * @param string $filearea The name of the file area.
 * @param array $args Extra arguments (itemid, path).
 * @param bool $forcedownload Whether or not force download.
 * @param array $options Additional options affecting the file serving.
 * @return bool False if the file not found, just send the file otherwise.
 */
function qratt_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = array()) {
    require_once(__DIR__ . '/pluginfile.php');
    return qratt_serve_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, $options);
}

/**
 * Add custom completion rule info to cached coursemodule info.
 *
 * @param stdClass $coursemodule Course module record.
 * @return cached_cm_info|null
 */
function qratt_get_coursemodule_info($coursemodule) {
    global $DB;

    $qratt = $DB->get_record('qratt', array('id' => $coursemodule->instance),
        'id, name, intro, introformat, completionattendance');
    if (!$qratt) {
        return null;
    }

    $result = new cached_cm_info();
    $result->name = $qratt->name;
    if ($coursemodule->showdescription) {
        $result->content = format_module_intro('qratt', $qratt, $coursemodule->id, false);
    }
    if ($coursemodule->completion == COMPLETION_TRACKING_AUTOMATIC && !empty($qratt->completionattendance)) {
        $result->customdata['customcompletionrules']['completionattendance'] = (int)$qratt->completionattendance;
    }

    return $result;
}

/**
 * Extend Moodle 4.x secondary navigation with Meetings, Reports, and Statuses links.
 *
 * @param settings_navigation $settingsnav Settings navigation tree.
 * @param navigation_node $qrattnode Module settings node.
 */
function qratt_extend_settings_navigation(settings_navigation $settingsnav, navigation_node $qrattnode) {
    $page = $settingsnav->get_page();
    if (!$page->cm) {
        return;
    }
    $context = $page->cm->context;

    if (has_capability('mod/qratt:manage', $context)) {
        $qrattnode->add(
            get_string('meetings', 'mod_qratt'),
            new moodle_url('/mod/qratt/meetings.php', array('id' => $page->cm->id)),
            navigation_node::TYPE_SETTING,
            null,
            'mod_qratt_meetings'
        );
    }

    if (has_capability('mod/qratt:manageattendances', $context)) {
        $qrattnode->add(
            get_string('excuserequests', 'mod_qratt'),
            new moodle_url('/mod/qratt/excuse.php', array('id' => $page->cm->id, 'action' => 'manage')),
            navigation_node::TYPE_SETTING,
            null,
            'mod_qratt_excuses'
        );
    }

    if (has_capability('mod/qratt:viewreports', $context)) {
        $qrattnode->add(
            get_string('reports', 'mod_qratt'),
            new moodle_url('/mod/qratt/reports.php', array('id' => $page->cm->id)),
            navigation_node::TYPE_SETTING,
            null,
            'mod_qratt_reports'
        );
    }

    if (has_capability('moodle/site:config', context_system::instance())) {
        $qrattnode->add(
            get_string('managestatuses', 'mod_qratt'),
            new moodle_url('/mod/qratt/statuses.php'),
            navigation_node::TYPE_SETTING,
            null,
            'mod_qratt_statuses'
        );
    }
}
