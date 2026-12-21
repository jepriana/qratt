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
 * Printable A4 Student attendance report for QR Attendance
 *
 * @package    mod_qratt
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(dirname(dirname(dirname(__FILE__))) . '/config.php');
require_once(dirname(__FILE__) . '/lib.php');

$id = required_param('id', PARAM_INT);
$dateformat = '%d %B %Y';

$cm = get_coursemodule_from_id('qratt', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
$qratt = $DB->get_record('qratt', array('id' => $cm->instance), '*', MUST_EXIST);

require_login($course, true, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/qratt:viewreports', $context);

$currentgroup = groups_get_activity_group($cm, true);

// Get institution info and logo via centralized helpers.
$inst = qratt_get_institution_info();
$logourl = qratt_get_institution_logo_url();

// Get students (group-aware, capability-filtered).
$students = \mod_qratt\local\attendance_service::get_students(
    $context,
    (int)$currentgroup,
    'u.id, u.username, u.idnumber, u.firstname, u.lastname',
    'u.lastname, u.firstname'
);

// Get all meetings dynamically (at least 16 columns for standard academic form layout).
$meetings = $DB->get_records('qratt_meetings', array('qrattid' => $qratt->id), 'meetingnumber ASC', 'id, meetingnumber, topic, meetingdate');
$maxmeetingnum = 16;
$meetingbynum = array();
foreach ($meetings as $m) {
    $num = (int)$m->meetingnumber;
    $meetingbynum[$num] = $m;
    if ($num > $maxmeetingnum) {
        $maxmeetingnum = $num;
    }
}

// Bulk-load attendance matrix in 1 SQL query.
$matrix = \mod_qratt\local\attendance_service::get_attendance_matrix(array_keys($meetings), array_keys($students));

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title><?php echo s(get_string('studentreport', 'qratt')); ?></title>
    <style>
        @page { size: A4 portrait; margin: 1cm; }
        body { font-family: Arial, sans-serif; margin: 20px; font-size: 12px; }
        .report-header { position: relative; width: 100%; margin-bottom: 8px; text-align: center; }
        .logo-section { position: absolute; left: 0; top: 0; width: 120px; }
        .logo-section img { max-width: 100px; max-height: 100px; }
        .institution-info { margin: 0 auto; text-align: center; width: 100%; padding: 0; }
        .institution-name { font-size: 18px; font-weight: bold; margin-bottom: 5px; }
        .institution-details { font-size: 11px; line-height: 1.4; }
        .course-info { display: table; width: 100%; margin-bottom: 20px; }
        .course-info-left, .course-info-right { display: table-cell; width: 50%; padding: 10px; vertical-align: top; }
        .info-row { margin-bottom: 3px; }
        .info-label { font-weight: bold; display: inline-block; width: 120px; }
        .attendance-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .attendance-table th, .attendance-table td { border: 1px solid #000; padding: 4px; text-align: center; font-size: 10px; box-sizing: border-box; }
        .attendance-table th { background-color: #f0f0f0; font-weight: bold; }
        .nim-column { width: 80px; }
        .name-column { width: 150px; text-align: left; }
        .meeting-column { width: 24px; }
        .summary { margin-top: 20px; font-size: 11px; }
        .footer { margin-top: 16px; text-align: right; }
        .footer-signature { margin-top: 60px; }
        @media print { body { margin: 0; } .no-print { display: none !important; } }
        body.bw-mode .present, body.bw-mode .late, body.bw-mode .absent, body.bw-mode .excused, body.bw-mode .sick { background-color: transparent !important; }
        .print-toolbar {
            position: sticky; top: 0; z-index: 100; background: #1e293b; color: #fff;
            padding: 10px 16px; margin: -20px -20px 20px -20px;
            display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;
        }
        .print-toolbar button {
            padding: 7px 14px; border: 1px solid rgba(255,255,255,0.25); border-radius: 6px;
            background: rgba(255,255,255,0.12); color: #fff; cursor: pointer; font-size: 12px;
        }
        .print-toolbar button.btn-print { background: #2563eb; border-color: #2563eb; font-weight: bold; }
        .present { background-color: #d4edda; }
        .late { background-color: #fff3cd; }
        .absent { background-color: #f8d7da; }
        .excused { background-color: #cce7ff; }
        .sick { background-color: #e2d9f3; }
    </style>
</head>
<body>
    <div class="no-print print-toolbar">
        <strong><?php echo s(get_string('studentreport', 'qratt')); ?></strong>
        <div>
            <button type="button" onclick="toggleOrientation();" id="orient-btn"><?php echo s(get_string('switchlandscape', 'qratt')); ?></button>
            <button type="button" onclick="toggleBw();" id="bw-btn"><?php echo s(get_string('inksavermode', 'qratt')); ?></button>
            <button type="button" class="btn-print" onclick="window.print();"><?php echo s(get_string('print', 'qratt')); ?></button>
        </div>
    </div>
    <div class="report-header">
        <?php if ($inst->includelogo && !empty($logourl)): ?>
        <div class="logo-section">
            <img src="<?php echo s($logourl); ?>" alt="<?php echo s(get_string('institutionlogo', 'qratt')); ?>">
        </div>
        <?php endif; ?>
        <div class="institution-info">
            <?php if (!empty($inst->name)): ?>
            <div class="institution-name"><?php echo s($inst->name); ?></div>
            <?php endif; ?>
            <div class="institution-details">
                <?php if ($inst->includeaddress && !empty($inst->address)): ?>
                    <?php echo nl2br(s($inst->address)); ?><br>
                <?php endif; ?>
                <?php
                $phonefax = array();
                if ($inst->includephone && !empty($inst->phone)) {
                    $phonefax[] = 'Phone: ' . s($inst->phone);
                }
                if ($inst->includefax && !empty($inst->fax)) {
                    $phonefax[] = 'Fax: ' . s($inst->fax);
                }
                if (!empty($phonefax)): ?>
                    <?php echo implode(' | ', $phonefax); ?><br>
                <?php endif; ?>
                <?php
                $emailweb = array();
                if ($inst->includeemail && !empty($inst->email)) {
                    $emailweb[] = 'Email: ' . s($inst->email);
                }
                if ($inst->includewebsite && !empty($inst->website)) {
                    $emailweb[] = 'Website: ' . s($inst->website);
                }
                if (!empty($emailweb)): ?>
                    <?php echo implode(' | ', $emailweb); ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <hr style="border: 1px solid #000; margin: 20px 0;">

    <div style="text-align: center; margin: 20px 0; font-size: 16px; font-weight: bold; text-transform: uppercase; text-decoration: underline;">
        <?php echo s(get_string('studentreport', 'qratt')); ?>
    </div>

    <div class="course-info">
        <div class="course-info-left">
            <?php if (!empty($qratt->semester)): ?>
            <div class="info-row"><span class="info-label"><?php echo s(get_string('semester', 'qratt')); ?></span> <?php echo s($qratt->semester); ?></div>
            <?php endif; ?>
            <?php if (!empty($qratt->department)): ?>
            <div class="info-row"><span class="info-label"><?php echo s(get_string('department', 'qratt')); ?></span> <?php echo s($qratt->department); ?></div>
            <?php endif; ?>
            <?php if (!empty($qratt->studyprogram)): ?>
            <div class="info-row"><span class="info-label"><?php echo s(get_string('studyprogram', 'qratt')); ?></span> <?php echo s($qratt->studyprogram); ?></div>
            <?php endif; ?>
            <?php if (!empty($qratt->subject)): ?>
            <div class="info-row"><span class="info-label"><?php echo s(get_string('subject', 'qratt')); ?></span> <?php echo s($qratt->subject); ?></div>
            <?php endif; ?>
            <?php if (!empty($qratt->credits)): ?>
            <div class="info-row"><span class="info-label"><?php echo s(get_string('credits', 'qratt')); ?></span> <?php echo (int)$qratt->credits; ?></div>
            <?php endif; ?>
        </div>
        <div class="course-info-right">
            <?php if (!empty($qratt->classname)): ?>
            <div class="info-row"><span class="info-label"><?php echo s(get_string('classname', 'qratt')); ?></span> <?php echo s($qratt->classname); ?></div>
            <?php endif; ?>
            <?php if (!empty($qratt->lecturer)): ?>
            <div class="info-row"><span class="info-label"><?php echo s(get_string('lecturer', 'qratt')); ?></span> <?php echo s($qratt->lecturer); ?></div>
            <?php endif; ?>
            <?php if (!empty($qratt->dayofweek)): ?>
            <div class="info-row"><span class="info-label"><?php echo s(get_string('dayofweek', 'qratt')); ?></span> <?php echo s(get_string($qratt->dayofweek, 'qratt')); ?></div>
            <?php endif; ?>
            <?php if (!empty($qratt->scheduletime)): ?>
            <div class="info-row"><span class="info-label"><?php echo s(get_string('scheduletime', 'qratt')); ?></span> <?php echo s($qratt->scheduletime); ?></div>
            <?php endif; ?>
            <?php if (!empty($qratt->room)): ?>
            <div class="info-row"><span class="info-label"><?php echo s(get_string('room', 'qratt')); ?></span> <?php echo s($qratt->room); ?></div>
            <?php endif; ?>
        </div>
    </div>

    <table class="attendance-table">
        <thead>
            <tr>
                <th rowspan="2"><?php echo s(get_string('no', 'qratt')); ?></th>
                <th rowspan="2" class="nim-column"><?php echo s(get_string('nim', 'qratt')); ?></th>
                <th rowspan="2" class="name-column"><?php echo s(get_string('fullname', 'qratt')); ?></th>
                <th colspan="<?php echo $maxmeetingnum; ?>"><?php echo s(get_string('meetings', 'qratt')); ?></th>
            </tr>
            <tr>
                <?php for ($i = 1; $i <= $maxmeetingnum; $i++): ?>
                    <th class="meeting-column"><?php echo $i; ?></th>
                <?php endfor; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($students)): ?>
                <?php $no = 1; ?>
                <?php foreach ($students as $student): ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php
                            $nim = !empty($student->idnumber) ? $student->idnumber : $student->username;
                            if (strpos($nim, '@') !== false) {
                                $nim = substr($nim, 0, strpos($nim, '@'));
                            }
                            echo s($nim);
                        ?></td>
                        <td class="name-column"><?php echo s(fullname($student)); ?></td>
                        <?php for ($meetingnum = 1; $meetingnum <= $maxmeetingnum; $meetingnum++): ?>
                            <?php
                            $cellclass = '';
                            $symbol = '-';
                            if (isset($meetingbynum[$meetingnum])) {
                                $mid = (int)$meetingbynum[$meetingnum]->id;
                                $rec = $matrix[$mid][(int)$student->id] ?? null;
                                $status = $rec ? (int)$rec->status : null;
                                switch ($status) {
                                    case QRATT_STATUS_PRESENT:
                                        $symbol = '✓';
                                        $cellclass = 'present';
                                        break;
                                    case QRATT_STATUS_LATE:
                                        $symbol = 'L';
                                        $cellclass = 'late';
                                        break;
                                    case QRATT_STATUS_ABSENT:
                                        $symbol = '✗';
                                        $cellclass = 'absent';
                                        break;
                                    case QRATT_STATUS_EXCUSED:
                                        $symbol = 'E';
                                        $cellclass = 'excused';
                                        break;
                                    case QRATT_STATUS_SICK:
                                        $symbol = 'S';
                                        $cellclass = 'sick';
                                        break;
                                }
                            }
                            ?>
                            <td class="meeting-column <?php echo $cellclass; ?>"><?php echo $symbol; ?></td>
                        <?php endfor; ?>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="<?php echo (3 + $maxmeetingnum); ?>"><?php echo s(get_string('nostudents', 'qratt')); ?></td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if (!empty($students)): ?>
    <div class="summary">
        <strong><?php echo s(get_string('attendancesummary', 'qratt')); ?>:</strong><br>
        <?php echo s(get_string('totalstudents', 'qratt')); ?>: <?php echo count($students); ?>
    </div>
    <?php endif; ?>

    <div class="footer">
        <?php if ($inst->includecity && !empty($inst->city)): ?>
            <?php echo s($inst->city) . ', ' . userdate(time(), $dateformat); ?>
        <?php else: ?>
            <?php echo userdate(time(), $dateformat); ?>
        <?php endif; ?>
        <br>
        <?php echo s(get_string('lecturer_in_charge', 'qratt')); ?><br><br>
        <div class="footer-signature">
            <?php if (!empty($qratt->lecturer)): ?>
                <?php echo s($qratt->lecturer); ?>
            <?php else: ?>
                _______________________
            <?php endif; ?>
        </div>
    </div>

    <script>
        var isLandscape = false;
        function toggleOrientation() {
            isLandscape = !isLandscape;
            var style = document.getElementById('dynamic-page-style');
            if (!style) {
                style = document.createElement('style');
                style.id = 'dynamic-page-style';
                document.head.appendChild(style);
            }
            style.textContent = '@page { size: A4 ' + (isLandscape ? 'landscape' : 'portrait') + '; margin: 1cm; }';
            document.getElementById('orient-btn').textContent = isLandscape
                ? <?php echo json_encode(get_string('switchportrait', 'qratt')); ?>
                : <?php echo json_encode(get_string('switchlandscape', 'qratt')); ?>;
        }
        function toggleBw() {
            document.body.classList.toggle('bw-mode');
        }
    </script>
</body>
</html>
