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
 * QR Code scanner interface for students (Mustache template).
 *
 * @package    mod_qratt
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(dirname(dirname(dirname(__FILE__))) . '/config.php');
require_once(dirname(__FILE__) . '/lib.php');

$id = required_param('id', PARAM_INT);

$cm = get_coursemodule_from_id('qratt', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
$qratt = $DB->get_record('qratt', array('id' => $cm->instance), '*', MUST_EXIST);

require_login($course, true, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/qratt:takeattendance', $context);

$PAGE->set_url('/mod/qratt/scanner.php', array('id' => $cm->id));
$PAGE->set_title(get_string('scanqr', 'qratt'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

$locallib = __DIR__ . '/js/html5-qrcode.min.js';
if (file_exists($locallib)) {
    $PAGE->requires->js(new moodle_url('/mod/qratt/js/html5-qrcode.min.js'));
}

$georequired = (!empty($qratt->georadius) && (int)$qratt->georadius > 0 && $qratt->geolat !== null && $qratt->geolng !== null);

$PAGE->requires->js_call_amd('mod_qratt/scanner', 'init', array(array(
    'invalidqrurl' => get_string('invalidqrurl', 'qratt'),
    'detectedmsg' => get_string('qrdetectedredirecting', 'qratt'),
    'invalidqr' => get_string('qrinvalid', 'qratt'),
    'camerarequired' => get_string('camerarequired', 'qratt'),
    'librarymissing' => get_string('scannerlibrarymissing', 'qratt'),
    'georequired' => $georequired,
    'geofetching' => get_string('geofetching', 'qratt'),
    'geodenied' => get_string('error:geodenied', 'qratt'),
    'torchon' => get_string('torchon', 'qratt'),
    'torchoff' => get_string('torchoff', 'qratt'),
)));

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('scanqr', 'qratt'), 2);

$activemeetings = $DB->get_records('qratt_meetings',
    array('qrattid' => $qratt->id, 'status' => QRATT_MEETING_ACTIVE));

if (empty($activemeetings)) {
    echo $OUTPUT->notification(get_string('noactivemeetings', 'qratt'), 'notifymessage');
    echo html_writer::div(
        $OUTPUT->continue_button(new moodle_url('/mod/qratt/view.php', array('id' => $cm->id))),
        'continue-button mt-3'
    );
} else {
    $actionurl = new moodle_url('/mod/qratt/scan.php', array('id' => $cm->id));
    echo $OUTPUT->render_from_template('mod_qratt/scanner', array(
        'actionurl' => $actionurl->out(false),
        'cmid' => (int)$cm->id,
    ));
}

echo $OUTPUT->footer();
