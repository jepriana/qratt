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
 * Plugin file serving functions for QR Attendance
 *
 * @package    mod_qratt
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Serves files for QR Attendance plugin.
 *
 * @param stdClass $course Course object.
 * @param stdClass $cm Course module object.
 * @param context $context Context object.
 * @param string $filearea File area.
 * @param array $args Extra arguments (itemid, path).
 * @param bool $forcedownload Whether or not force download.
 * @param array $options Additional options affecting the file serving.
 * @return bool False if the file not found, sends the file otherwise.
 */
function qratt_serve_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = array()) {
    // Require authenticated user.
    require_login();

    // Handle institution logo files (system context, cached for 1 day).
    if ($filearea === 'institutionlogo') {
        $systemcontext = context_system::instance();

        $fs = get_file_storage();
        $filename = array_pop($args);
        $itemid = (int)array_shift($args);
        $filepath = empty($args) ? '/' : '/' . implode('/', $args) . '/';

        $file = $fs->get_file($systemcontext->id, 'mod_qratt', $filearea, $itemid, $filepath, $filename);
        if (!$file || $file->is_directory()) {
            return false;
        }

        send_stored_file($file, 86400, 0, $forcedownload, $options);
        return true;
    }

    return false;
}
