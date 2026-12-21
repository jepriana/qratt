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
 * Printable A4 Teacher report for QR Attendance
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

// Get institution info and logo.
$inst = qratt_get_institution_info();
$logourl = qratt_get_institution_logo_url();

// Get meetings.
$meetings = $DB->get_records('qratt_meetings', array('qrattid' => $qratt->id), 'meetingnumber ASC');

// Resolve teacher names in a single query.
$teachernames = array();
if (!empty($meetings)) {
    $teacherids = array_values(array_unique(array_filter(array_map(function($m) {
        return $m->teacherid;
    }, $meetings))));
    if (!empty($teacherids)) {
        list($insql, $params) = $DB->get_in_or_equal($teacherids);
        $namefields = \core_user\fields::for_name()->get_sql('', false, '', '', false)->selects;
        $teachers = $DB->get_records_sql("SELECT id, {$namefields} FROM {user} WHERE id {$insql}", $params);
        foreach ($teachers as $teacher) {
            $teachernames[(int)$teacher->id] = fullname($teacher);
        }
    }
}

// Get enrolled students (group-aware, capability-filtered) and bulk-load attendance in 1 query.
$students = \mod_qratt\local\attendance_service::get_students($context, (int)$currentgroup, 'u.id');
$totalstudents = count($students);
$matrix = \mod_qratt\local\attendance_service::get_attendance_matrix(array_keys($meetings), array_keys($students));

$meetingdata = array();
foreach ($meetings as $meeting) {
    $present = $late = $excused = $sick = 0;
    $meetingrecords = $matrix[(int)$meeting->id] ?? array();

    foreach ($meetingrecords as $rec) {
        switch ((int)$rec->status) {
            case QRATT_STATUS_PRESENT:
                $present++;
                break;
            case QRATT_STATUS_LATE:
                $late++;
                break;
            case QRATT_STATUS_EXCUSED:
                $excused++;
                break;
            case QRATT_STATUS_SICK:
                $sick++;
                break;
        }
    }

    $presenttotal = $present + $late;
    $absenttotal = max(0, $totalstudents - ($presenttotal + $excused + $sick));

    $teachername = '';
    if (!empty($meeting->teacherid) && isset($teachernames[(int)$meeting->teacherid])) {
        $teachername = $teachernames[(int)$meeting->teacherid];
    } else if (!empty($qratt->lecturer)) {
        $teachername = $qratt->lecturer;
    }

    $meetingdata[] = array(
        'number' => (int)$meeting->meetingnumber,
        'date' => (int)$meeting->meetingdate,
        'topic' => $meeting->topic,
        'lecturer' => $teachername,
        'present' => $presenttotal,
        'absent' => $absenttotal,
    );
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title><?php echo s(get_string('teacherreport', 'qratt')); ?></title>
    <style>
        @page { size: A4 portrait; margin: 1cm; }
        body { font-family: Arial, sans-serif; margin: 20px; font-size: 12px; }
        .report-header { position: relative; width: 100%; margin-bottom: 8px; text-align: center; }
        .logo-section { position: absolute; left: 0; top: 0; width: 120px; }
        .logo-section img { max-width: 100px; max-height: 100px; }
        .institution-info { margin: 0 auto; text-align: center; width: 100%; padding: 0; }
        .institution-name { font-size: 18px; font-weight: bold; margin-bottom: 5px; }
        .institution-details { font-size: 11px; line-height: 1.4; }
        .course-info { display: table; width: 100%; margin-bottom: 16px; }
        .course-info-left, .course-info-right { display: table-cell; width: 50%; padding: 10px; vertical-align: top; }
        .info-row { margin-bottom: 3px; }
        .info-label { font-weight: bold; display: inline-block; width: 120px; }
        .meetings-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .meetings-table th, .meetings-table td { border: 1px solid #000; padding: 4px; text-align: center; box-sizing: border-box; }
        .meetings-table th { background-color: #f0f0f0; font-weight: bold; }
        .meetings-table td.topic-column { text-align: left; }
        .meetings-table .col-meeting-num { width: 8%; }
        .meetings-table .col-date { width: 20%; }
        .meetings-table .col-lecturer { width: 20%; }
        .meetings-table .col-topic { width: 32%; }
        .meetings-table .col-present { width: 10%; }
        .meetings-table .col-absent { width: 10%; }
        .meetings-table .col-date-content,
        .meetings-table .col-lecturer-content { text-align: left; }
        .footer { margin-top: 16px; text-align: right; }
        .footer-signature { margin-top: 60px; }
        @media print { body { margin: 0; } .no-print { display: none !important; } }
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
    </style>
</head>
<body>
    <div class="no-print print-toolbar">
        <strong><?php echo s(get_string('teacherreport', 'qratt')); ?></strong>
        <div>
            <button type="button" onclick="toggleOrientation();" id="orient-btn"><?php echo s(get_string('switchlandscape', 'qratt')); ?></button>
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

    <hr style="border: 1px solid #000; margin: 16px 0;">

    <div style="text-align: center; margin: 16px 0; font-size: 16px; font-weight: bold; text-transform: uppercase; text-decoration: underline;">
        <?php echo s(get_string('teacherreport', 'qratt')); ?>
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

    <table class="meetings-table">
        <thead>
            <tr>
                <th class="col-meeting-num"><?php echo s(get_string('meetingnumber', 'qratt')); ?></th>
                <th class="col-date"><?php echo s(get_string('date', 'qratt')); ?></th>
                <th class="col-lecturer"><?php echo s(get_string('lecturer', 'qratt')); ?></th>
                <th class="col-topic"><?php echo s(get_string('topic', 'qratt')); ?></th>
                <th class="col-present"><?php echo s(get_string('numberpresent', 'qratt')); ?></th>
                <th class="col-absent"><?php echo s(get_string('numberabsent', 'qratt')); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($meetingdata)): ?>
                <?php foreach ($meetingdata as $data): ?>
                    <tr>
                        <td class="col-meeting-num"><?php echo $data['number']; ?></td>
                        <td class="col-date col-date-content"><?php echo userdate($data['date'], $dateformat); ?></td>
                        <td class="col-lecturer col-lecturer-content"><?php echo s($data['lecturer'] ?: '-'); ?></td>
                        <td class="col-topic topic-column"><?php echo format_string($data['topic']); ?></td>
                        <td class="col-present"><?php echo $data['present']; ?></td>
                        <td class="col-absent"><?php echo $data['absent']; ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6"><?php echo s(get_string('nomeetings', 'qratt')); ?></td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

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
    </script>
</body>
</html>
