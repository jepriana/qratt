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
 * Moodle Mobile App output handler for mod_qratt.
 *
 * @package    mod_qratt
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_qratt\output;

defined('MOODLE_INTERNAL') || die();

use context_module;
use moodle_url;

require_once($CFG->dirroot . '/mod/qratt/lib.php');

/**
 * Provides Ionic templates and data for the official Moodle Mobile App.
 */
class mobile {

    /**
     * Render the activity view inside the Moodle Mobile App.
     *
     * @param array $args Arguments including cmid and courseid.
     * @return array Mobile app response structure.
     */
    public static function mobile_course_view(array $args): array {
        global $DB, $OUTPUT, $USER;

        $args = (object)$args;
        $cm = get_coursemodule_from_id('qratt', (int)$args->cmid, 0, false, MUST_EXIST);
        $course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
        $qratt = $DB->get_record('qratt', ['id' => $cm->instance], '*', MUST_EXIST);

        require_login($course, false, $cm, true, true);
        $context = context_module::instance($cm->id);
        require_capability('mod/qratt:view', $context);

        $stats = qratt_get_user_statistics($qratt->id, $USER->id);
        $activemeetings = $DB->get_records('qratt_meetings', ['qrattid' => $qratt->id, 'status' => QRATT_MEETING_ACTIVE]);
        $scannerurl = (new moodle_url('/mod/qratt/scanner.php', ['id' => $cm->id]))->out(false);

        $data = [
            'name' => format_string($qratt->name),
            'hasactive' => !empty($activemeetings),
            'scannerurl' => $scannerurl,
            'stats' => $stats,
        ];

        $js = '
            this.scanQrCode = async () => {
                if (this.CoreUtilsProvider && this.CoreUtilsProvider.scanQR) {
                    const text = await this.CoreUtilsProvider.scanQR();
                    if (text && text.indexOf("/mod/qratt/scan.php") !== -1) {
                        this.CoreUtilsProvider.openInBrowser(text);
                    }
                }
            };
        ';

        return [
            'templates' => [
                [
                    'id' => 'main',
                    'html' => $OUTPUT->render_from_template('mod_qratt/mobile_view_page', $data),
                ],
            ],
            'javascript' => $js,
            'otherdata' => '',
        ];
    }
}
