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
 * Site administration page to manage QR Attendance status definitions and grade weights.
 *
 * @package    mod_qratt
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(dirname(dirname(dirname(__FILE__))) . '/config.php');
require_once(dirname(__FILE__) . '/lib.php');

require_login();
$systemcontext = context_system::instance();
require_capability('moodle/site:config', $systemcontext);

$PAGE->set_url('/mod/qratt/statuses.php');
$PAGE->set_context($systemcontext);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('managestatuses', 'mod_qratt'));
$PAGE->set_heading(get_string('managestatuses', 'mod_qratt'));

if (data_submitted() && confirm_sesskey()) {
    $recalc = optional_param('recalculate', 0, PARAM_BOOL);
    if ($recalc) {
        $qratts = $DB->get_records('qratt');
        foreach ($qratts as $qratt) {
            qratt_update_grades($qratt);
        }
        redirect(
            new moodle_url('/mod/qratt/statuses.php'),
            get_string('gradesrecalculated', 'mod_qratt', count($qratts)),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }

    $descriptions = optional_param_array('description', array(), PARAM_TEXT);
    $grades = optional_param_array('grade', array(), PARAM_FLOAT);
    $visibles = optional_param_array('visible', array(), PARAM_INT);
    $sortorders = optional_param_array('sortorder', array(), PARAM_INT);
    $now = time();

    $statuses = $DB->get_records('qratt_statuses');
    foreach ($statuses as $status) {
        $sid = (int)$status->id;
        if (isset($descriptions[$sid])) {
            $status->description = trim($descriptions[$sid]) ?: $status->description;
        }
        if (isset($grades[$sid])) {
            $status->grade = max(0.0, min(1.0, round((float)$grades[$sid], 2)));
        }
        $status->visible = !empty($visibles[$sid]) ? 1 : 0;
        if (isset($sortorders[$sid])) {
            $status->sortorder = (int)$sortorders[$sid];
        }
        $status->timemodified = $now;
        $DB->update_record('qratt_statuses', $status);
    }

    redirect(
        new moodle_url('/mod/qratt/statuses.php'),
        get_string('statusesupdated', 'mod_qratt'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$statuses = $DB->get_records('qratt_statuses', null, 'sortorder ASC, statusvalue ASC');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('managestatuses', 'mod_qratt'));
echo html_writer::tag('p', get_string('managestatuses_desc', 'mod_qratt'), array('class' => 'text-muted mb-4'));

echo html_writer::start_tag('form', array('method' => 'post', 'action' => new moodle_url('/mod/qratt/statuses.php')));
echo html_writer::empty_tag('input', array('type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()));

$table = new html_table();
$table->attributes['class'] = 'table table-hover align-middle generaltable';
$table->head = array(
    get_string('statusvalue', 'mod_qratt'),
    get_string('description'),
    get_string('gradeweight', 'mod_qratt'),
    get_string('sortorder', 'mod_qratt'),
    get_string('visible'),
);

foreach ($statuses as $status) {
    $sid = (int)$status->id;
    $visibleattrs = array(
        'type' => 'checkbox',
        'name' => "visible[{$sid}]",
        'value' => 1,
        'class' => 'form-check-input',
    );
    if (!empty($status->visible)) {
        $visibleattrs['checked'] = 'checked';
    }

    $table->data[] = array(
        (int)$status->statusvalue,
        html_writer::empty_tag('input', array(
            'type' => 'text',
            'name' => "description[{$sid}]",
            'value' => $status->description,
            'class' => 'form-control',
            'required' => 'required',
        )),
        html_writer::empty_tag('input', array(
            'type' => 'number',
            'name' => "grade[{$sid}]",
            'value' => number_format((float)$status->grade, 2, '.', ''),
            'step' => '0.05',
            'min' => '0',
            'max' => '1',
            'class' => 'form-control',
            'style' => 'max-width: 110px;',
        )),
        html_writer::empty_tag('input', array(
            'type' => 'number',
            'name' => "sortorder[{$sid}]",
            'value' => (int)$status->sortorder,
            'min' => '0',
            'class' => 'form-control',
            'style' => 'max-width: 90px;',
        )),
        html_writer::empty_tag('input', $visibleattrs),
    );
}

echo html_writer::table($table);
echo html_writer::div(
    html_writer::tag('button', get_string('savechanges'), array('type' => 'submit', 'class' => 'btn btn-primary me-2')) .
    html_writer::tag('button', get_string('recalculategrades', 'mod_qratt'), array(
        'type' => 'submit',
        'name' => 'recalculate',
        'value' => '1',
        'class' => 'btn btn-outline-secondary',
    )),
    'mt-3 d-flex flex-wrap gap-2'
);
echo html_writer::end_tag('form');

echo $OUTPUT->footer();
