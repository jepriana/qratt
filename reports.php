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
 * Reports page for QR Attendance (Bootstrap 5, Chart.js, Groups, At-Risk Filter & Dataformat Export).
 *
 * @package    mod_qratt
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(dirname(dirname(dirname(__FILE__))) . '/config.php');
require_once(dirname(__FILE__) . '/lib.php');

$id = required_param('id', PARAM_INT);
$action = optional_param('action', 'overview', PARAM_ALPHA);
$download = optional_param('download', '', PARAM_ALPHA);
$atriskonly = optional_param('atrisk', 0, PARAM_BOOL);
$search = trim(optional_param('search', '', PARAM_TEXT));

$cm = get_coursemodule_from_id('qratt', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
$qratt = $DB->get_record('qratt', array('id' => $cm->instance), '*', MUST_EXIST);

require_login($course, true, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/qratt:viewreports', $context);

$currentgroup = groups_get_activity_group($cm, true);
$threshold = !empty($qratt->completionattendance) ? (int)$qratt->completionattendance : 75;

$PAGE->set_url('/mod/qratt/reports.php', array('id' => $cm->id, 'action' => $action));
$PAGE->set_title(format_string($qratt->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

$meetings = $DB->get_records('qratt_meetings', array('qrattid' => $qratt->id), 'meetingnumber ASC');
$students = \mod_qratt\local\attendance_service::get_students($context, (int)$currentgroup);
$matrix = \mod_qratt\local\attendance_service::get_attendance_matrix(array_keys($meetings), array_keys($students));

// Handle native Moodle dataformat downloads (CSV, Excel XLSX, ODS, JSON).
if (!empty($download)) {
    $filename = clean_filename($qratt->name . '_attendance_' . date('Y-m-d'));

    $columns = array(
        'firstname' => get_string('firstname'),
        'lastname' => get_string('lastname'),
        'email' => get_string('email'),
    );
    foreach ($meetings as $meeting) {
        $columns['meeting_' . (int)$meeting->meetingnumber] = get_string('meeting', 'qratt') . ' ' . (int)$meeting->meetingnumber;
    }
    $columns['totalpresent'] = get_string('totalpresent', 'qratt');
    $columns['totalabsent'] = get_string('totalabsent', 'qratt');
    $columns['percentage'] = get_string('percentage', 'qratt');

    $rows = array();
    $totalmeetings = count($meetings);
    foreach ($students as $user) {
        $row = array(
            'firstname' => $user->firstname,
            'lastname' => $user->lastname,
            'email' => $user->email,
        );

        $present = $late = $excused = $sick = 0;
        foreach ($meetings as $meeting) {
            $rec = $matrix[(int)$meeting->id][(int)$user->id] ?? null;
            $key = 'meeting_' . (int)$meeting->meetingnumber;
            if ($rec) {
                switch ((int)$rec->status) {
                    case QRATT_STATUS_PRESENT:
                        $row[$key] = get_string('present', 'qratt');
                        $present++;
                        break;
                    case QRATT_STATUS_LATE:
                        $row[$key] = get_string('late', 'qratt');
                        $late++;
                        break;
                    case QRATT_STATUS_EXCUSED:
                        $row[$key] = get_string('excused', 'qratt');
                        $excused++;
                        break;
                    case QRATT_STATUS_SICK:
                        $row[$key] = get_string('sick', 'qratt');
                        $sick++;
                        break;
                    default:
                        $row[$key] = get_string('absent', 'qratt');
                }
            } else {
                $row[$key] = get_string('absent', 'qratt');
            }
        }

        $totalpresent = $present + $late;
        $totalabsent = max(0, $totalmeetings - $totalpresent - $excused - $sick);
        $percentage = \mod_qratt\local\attendance_service::calculate_percentage($present, $late, $excused, $totalmeetings, $sick);

        $row['totalpresent'] = $totalpresent;
        $row['totalabsent'] = $totalabsent;
        $row['percentage'] = $percentage . '%';
        $rows[] = $row;
    }

    \core\dataformat::download_data($filename, $download, $columns, $rows);
    exit;
}

echo $OUTPUT->header();

// Sub-navigation pills for report views.
$subnav = html_writer::start_tag('ul', array('class' => 'nav nav-pills mb-3'));
foreach (array('overview' => 'overview', 'bymeeting' => 'bymeeting', 'bystudent' => 'bystudent') as $key => $strkey) {
    $active = ($action === $key) ? ' active' : '';
    $subnav .= html_writer::tag('li',
        html_writer::link(
            new moodle_url('/mod/qratt/reports.php', array('id' => $cm->id, 'action' => $key)),
            get_string($strkey, 'qratt'),
            array('class' => 'nav-link' . $active)
        ),
        array('class' => 'nav-item')
    );
}
$subnav .= html_writer::end_tag('ul');
echo $subnav;

groups_print_activity_menu($cm, new moodle_url('/mod/qratt/reports.php', array('id' => $cm->id, 'action' => $action)));

switch ($action) {
    case 'bymeeting':
        echo $OUTPUT->heading(get_string('reportbymeeting', 'qratt'), 2);

        if (!$meetings) {
            echo $OUTPUT->notification(get_string('nomeetings', 'qratt'), 'notifymessage');
            break;
        }

        foreach ($meetings as $meeting) {
            echo $OUTPUT->heading(
                get_string('meeting', 'qratt') . ' ' . (int)$meeting->meetingnumber . ': ' . format_string($meeting->topic),
                3
            );

            $table = new html_table();
            $table->attributes['class'] = 'table table-hover align-middle generaltable';
            $table->head = array(
                get_string('student', 'qratt'),
                get_string('email'),
                get_string('status', 'qratt'),
                get_string('scantime', 'qratt'),
            );

            $present = $late = $excused = $sick = $absent = 0;

            foreach ($students as $student) {
                $attendance = $matrix[(int)$meeting->id][(int)$student->id] ?? null;
                $statustext = get_string('absent', 'qratt');
                $badgeclass = 'text-bg-danger';
                $scantime = '-';

                if ($attendance) {
                    switch ((int)$attendance->status) {
                        case QRATT_STATUS_PRESENT:
                            $statustext = get_string('present', 'qratt');
                            $badgeclass = 'text-bg-success';
                            $present++;
                            break;
                        case QRATT_STATUS_LATE:
                            $statustext = get_string('late', 'qratt');
                            $badgeclass = 'text-bg-warning';
                            $late++;
                            break;
                        case QRATT_STATUS_EXCUSED:
                            $statustext = get_string('excused', 'qratt');
                            $badgeclass = 'text-bg-info';
                            $excused++;
                            break;
                        case QRATT_STATUS_SICK:
                            $statustext = get_string('sick', 'qratt');
                            $badgeclass = 'text-bg-primary';
                            $sick++;
                            break;
                        default:
                            $absent++;
                    }
                    if (!empty($attendance->scantime)) {
                        $scantime = userdate($attendance->scantime, get_string('strftimedatetimeshort'));
                    }
                } else {
                    $absent++;
                }

                $table->data[] = array(
                    s(fullname($student)),
                    s($student->email),
                    html_writer::span($statustext, 'badge ' . $badgeclass),
                    $scantime,
                );
            }

            echo html_writer::table($table);

            echo html_writer::div(
                html_writer::tag('strong', get_string('summary', 'qratt') . ': ') .
                get_string('present', 'qratt') . ': ' . $present . ' | ' .
                get_string('late', 'qratt') . ': ' . $late . ' | ' .
                get_string('excused', 'qratt') . ': ' . $excused . ' | ' .
                get_string('sick', 'qratt') . ': ' . $sick . ' | ' .
                get_string('absent', 'qratt') . ': ' . $absent . ' | ' .
                get_string('total') . ': ' . count($students),
                'meeting-summary mb-4 p-2 bg-light rounded border'
            );
        }
        break;

    case 'bystudent':
        echo $OUTPUT->heading(get_string('reportbystudent', 'qratt'), 2);

        if (!$students) {
            echo $OUTPUT->notification(get_string('nousers', 'qratt'), 'notifymessage');
            break;
        }
        if (!$meetings) {
            echo $OUTPUT->notification(get_string('nomeetings', 'qratt'), 'notifymessage');
            break;
        }

        // Search & At-Risk filter bar.
        echo html_writer::start_tag('form', array('method' => 'get', 'action' => new moodle_url('/mod/qratt/reports.php'), 'class' => 'card card-body mb-3 shadow-sm'));
        echo html_writer::empty_tag('input', array('type' => 'hidden', 'name' => 'id', 'value' => $cm->id));
        echo html_writer::empty_tag('input', array('type' => 'hidden', 'name' => 'action', 'value' => 'bystudent'));
        echo html_writer::start_div('d-flex flex-wrap align-items-center gap-3');
        echo html_writer::empty_tag('input', array(
            'type' => 'search',
            'name' => 'search',
            'value' => $search,
            'class' => 'form-control',
            'style' => 'max-width: 280px;',
            'placeholder' => get_string('searchstudents', 'qratt'),
        ));
        $atriskattrs = array('type' => 'checkbox', 'name' => 'atrisk', 'value' => '1', 'id' => 'atrisk-filter', 'class' => 'form-check-input');
        if ($atriskonly) {
            $atriskattrs['checked'] = 'checked';
        }
        echo html_writer::div(
            html_writer::empty_tag('input', $atriskattrs) .
            html_writer::tag('label', get_string('filteratrisk', 'qratt', $threshold), array('for' => 'atrisk-filter', 'class' => 'form-check-label')),
            'form-check'
        );
        echo html_writer::tag('button', get_string('applyfilter', 'qratt'), array('type' => 'submit', 'class' => 'btn btn-primary btn-sm'));
        echo html_writer::end_div();
        echo html_writer::end_tag('form');

        $table = new html_table();
        $table->attributes['class'] = 'table table-hover align-middle generaltable';
        $table->head = array(
            get_string('student', 'qratt'),
            get_string('email'),
        );
        foreach ($meetings as $meeting) {
            $table->head[] = 'M' . (int)$meeting->meetingnumber;
        }
        $table->head[] = get_string('totalpresent', 'qratt');
        $table->head[] = get_string('percentage', 'qratt');

        $totalmeetings = count($meetings);
        $searchlower = core_text::strtolower($search);

        foreach ($students as $user) {
            $fullname = fullname($user);
            if ($searchlower !== '' &&
                strpos(core_text::strtolower($fullname . ' ' . $user->email), $searchlower) === false) {
                continue;
            }

            $present = $late = $excused = $sick = 0;
            $meetingcells = array();

            foreach ($meetings as $meeting) {
                $attendance = $matrix[(int)$meeting->id][(int)$user->id] ?? null;
                if ($attendance) {
                    switch ((int)$attendance->status) {
                        case QRATT_STATUS_PRESENT:
                            $meetingcells[] = html_writer::span(get_string('present', 'qratt'), 'badge text-bg-success');
                            $present++;
                            break;
                        case QRATT_STATUS_LATE:
                            $meetingcells[] = html_writer::span(get_string('late', 'qratt'), 'badge text-bg-warning');
                            $late++;
                            break;
                        case QRATT_STATUS_EXCUSED:
                            $meetingcells[] = html_writer::span(get_string('excused', 'qratt'), 'badge text-bg-info');
                            $excused++;
                            break;
                        case QRATT_STATUS_SICK:
                            $meetingcells[] = html_writer::span(get_string('sick', 'qratt'), 'badge text-bg-primary');
                            $sick++;
                            break;
                        default:
                            $meetingcells[] = html_writer::span(get_string('absent', 'qratt'), 'badge text-bg-danger');
                    }
                } else {
                    $meetingcells[] = html_writer::span(get_string('absent', 'qratt'), 'badge text-bg-danger');
                }
            }

            $attendable = $totalmeetings - $excused - $sick;
            $percentage = \mod_qratt\local\attendance_service::calculate_percentage($present, $late, $excused, $totalmeetings, $sick);

            if ($atriskonly && $percentage >= $threshold) {
                continue;
            }

            $pctbadge = ($percentage < $threshold) ? 'text-bg-danger' : 'text-bg-success';
            $row = array_merge(
                array(s($fullname), s($user->email)),
                $meetingcells,
                array(($present + $late) . '/' . $attendable, html_writer::span($percentage . '%', 'badge ' . $pctbadge))
            );
            $table->data[] = $row;
        }

        if (empty($table->data)) {
            echo $OUTPUT->notification(get_string('nodata', 'qratt'), 'notifymessage');
        } else {
            echo html_writer::table($table);
        }
        break;

    default:
        echo $OUTPUT->heading(get_string('attendanceoverview', 'qratt'), 2);

        $totalstudents = count($students);
        $totalmeetings = count($meetings);

        if ($totalmeetings === 0 || $totalstudents === 0) {
            echo $OUTPUT->notification(get_string('nodata', 'qratt'), 'notifymessage');
            break;
        }

        $present = $late = $excused = $sick = 0;
        $meetingsummaryrows = array();
        $chartlabels = array();
        $chartrates = array();

        foreach ($meetings as $meeting) {
            $mpresent = $mlate = $mexcused = $msick = 0;
            $meetingrecords = $matrix[(int)$meeting->id] ?? array();

            foreach ($meetingrecords as $record) {
                switch ((int)$record->status) {
                    case QRATT_STATUS_PRESENT:
                        $mpresent++;
                        break;
                    case QRATT_STATUS_LATE:
                        $mlate++;
                        break;
                    case QRATT_STATUS_EXCUSED:
                        $mexcused++;
                        break;
                    case QRATT_STATUS_SICK:
                        $msick++;
                        break;
                }
            }

            $present += $mpresent;
            $late += $mlate;
            $excused += $mexcused;
            $sick += $msick;

            $mabsent = max(0, $totalstudents - ($mpresent + $mlate + $mexcused + $msick));
            $mpercentage = \mod_qratt\local\attendance_service::calculate_percentage($mpresent, $mlate, $mexcused, $totalstudents, $msick);

            $chartlabels[] = get_string('meeting', 'qratt') . ' ' . (int)$meeting->meetingnumber;
            $chartrates[] = $mpercentage;

            $meetingsummaryrows[] = array(
                (int)$meeting->meetingnumber,
                format_string($meeting->topic),
                userdate($meeting->meetingdate, get_string('strftimedaydate')),
                $mpresent,
                $mlate,
                $mexcused,
                $msick,
                $mabsent,
                $mpercentage . '%',
            );
        }

        $totalexpected = $totalmeetings * $totalstudents;
        $totalabsent = max(0, $totalexpected - ($present + $late + $excused + $sick));
        $overallpercentage = \mod_qratt\local\attendance_service::calculate_percentage($present, $late, $excused, $totalexpected, $sick);

        // Modern Bootstrap 5 KPI Cards.
        echo html_writer::div(
            html_writer::div(
                html_writer::div(
                    html_writer::div(get_string('overallattendance', 'qratt'), 'small text-muted') .
                    html_writer::div($overallpercentage . '%', 'fs-3 fw-bold text-primary'),
                    'card-body'
                ),
                'col-6 col-md-3'
            ) .
            html_writer::div(
                html_writer::div(
                    html_writer::div(get_string('totalmeetings', 'qratt'), 'small text-muted') .
                    html_writer::div((string)$totalmeetings, 'fs-3 fw-bold'),
                    'card-body'
                ),
                'col-6 col-md-3'
            ) .
            html_writer::div(
                html_writer::div(
                    html_writer::div(get_string('totalstudents', 'qratt'), 'small text-muted') .
                    html_writer::div((string)$totalstudents, 'fs-3 fw-bold'),
                    'card-body'
                ),
                'col-6 col-md-3'
            ) .
            html_writer::div(
                html_writer::div(
                    html_writer::div(get_string('attendancebreakdown', 'qratt'), 'small text-muted mb-1') .
                    html_writer::span(get_string('present', 'qratt') . ': ' . $present, 'badge text-bg-success me-1') .
                    html_writer::span(get_string('late', 'qratt') . ': ' . $late, 'badge text-bg-warning me-1') .
                    html_writer::span(get_string('excused', 'qratt') . ': ' . $excused, 'badge text-bg-info me-1') .
                    html_writer::span(get_string('sick', 'qratt') . ': ' . $sick, 'badge text-bg-primary me-1') .
                    html_writer::span(get_string('absent', 'qratt') . ': ' . $totalabsent, 'badge text-bg-danger'),
                    'card-body'
                ),
                'col-6 col-md-3'
            ),
            'row g-3 mb-4 statistics-overview'
        );

        // Moodle Core Chart.js visualizations.
        $barchart = new \core\chart_bar();
        $barchart->set_title(get_string('attendancetrendchart', 'qratt'));
        $barchart->add_series(new \core\chart_series(get_string('percentage', 'qratt'), $chartrates));
        $barchart->set_labels($chartlabels);

        $piechart = new \core\chart_pie();
        $piechart->set_title(get_string('attendancebreakdown', 'qratt'));
        $piechart->set_doughnut(true);
        $piechart->add_series(new \core\chart_series(get_string('attendancebreakdown', 'qratt'), array($present, $late, $excused, $sick, $totalabsent)));
        $piechart->set_labels(array(
            get_string('present', 'qratt'),
            get_string('late', 'qratt'),
            get_string('excused', 'qratt'),
            get_string('sick', 'qratt'),
            get_string('absent', 'qratt'),
        ));

        echo html_writer::div(
            html_writer::div(html_writer::div($OUTPUT->render_chart($barchart, false), 'card card-body shadow-sm h-100'), 'col-12 col-lg-8') .
            html_writer::div(html_writer::div($OUTPUT->render_chart($piechart, false), 'card card-body shadow-sm h-100'), 'col-12 col-lg-4'),
            'row g-3 mb-4'
        );

        echo $OUTPUT->heading(get_string('meetingwisesummary', 'qratt'), 3);

        $table = new html_table();
        $table->attributes['class'] = 'table table-hover align-middle generaltable';
        $table->head = array(
            get_string('meetingnumber', 'qratt'),
            get_string('topic', 'qratt'),
            get_string('date', 'qratt'),
            get_string('present', 'qratt'),
            get_string('late', 'qratt'),
            get_string('excused', 'qratt'),
            get_string('sick', 'qratt'),
            get_string('absent', 'qratt'),
            get_string('percentage', 'qratt'),
        );
        $table->data = $meetingsummaryrows;

        echo html_writer::table($table);
        break;
}

echo html_writer::div(
    $OUTPUT->download_dataformat_selector(
        get_string('downloadreportas', 'qratt'),
        new moodle_url('/mod/qratt/reports.php'),
        'download',
        array('id' => $cm->id, 'action' => $action, 'group' => $currentgroup)
    ),
    'download-section mt-4'
);

echo $OUTPUT->footer();
