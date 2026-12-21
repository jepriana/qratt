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
 * English strings for qratt
 *
 * @package    mod_qratt
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['modulename'] = 'QR Attendance';
$string['modulenameplural'] = 'QR Attendances';
$string['modulename_help'] = 'Use the QR Attendance module to track student attendance using QR codes. Teachers can create meetings and generate QR codes that students scan to mark their attendance.';
$string['qratt:addinstance'] = 'Add a new QR Attendance';
$string['qratt:view'] = 'View QR Attendance';
$string['qratt:manage'] = 'Manage QR Attendance';
$string['qratt:takeattendance'] = 'Take attendance';
$string['qratt:viewreports'] = 'View attendance reports';
$string['qratt:manageattendances'] = 'Manage attendance records';
$string['qratt:canbelisted'] = 'Can be listed in attendance';
$string['qrattfieldset'] = 'Custom example fieldset';
$string['qrattname'] = 'QR Attendance name';
$string['qrattname_help'] = 'This is the content of the help tooltip associated with the qrattname field. Markdown syntax is supported.';
$string['qratt'] = 'qratt';
$string['pluginadministration'] = 'QR Attendance administration';
$string['pluginname'] = 'QR Attendance';

// Navigation
$string['overview'] = 'Overview';
$string['meetings'] = 'Meetings';
$string['reports'] = 'Reports';

// Meeting management
$string['addmeeting'] = 'Add meeting';
$string['editmeeting'] = 'Edit meeting';
$string['deleteemeeting'] = 'Delete meeting';
$string['meetingnumber'] = 'Meeting number';
$string['topic'] = 'Topic';
$string['date'] = 'Date';
$string['location'] = 'Location';
$string['status'] = 'Status';
$string['actions'] = 'Actions';
$string['yourstatus'] = 'Your status';
$string['activate'] = 'Activate';
$string['showqr'] = 'Show QR Code';
$string['endmeeting'] = 'End meeting';
$string['active'] = 'Active';
$string['inactive'] = 'Inactive';
$string['ended'] = 'Ended';

// Attendance statuses
$string['present'] = 'Present';
$string['absent'] = 'Absent';
$string['late'] = 'Late';
$string['excused'] = 'Excused';
$string['sick'] = 'Sick';

// Messages
$string['nomeetings'] = 'No meetings have been created yet.';
$string['nomeetingsinfo'] = 'To start taking attendance, you need to create meetings first.';
$string['attendancerecord'] = 'Attended {$a->present} out of {$a->total} meetings';
$string['attendancesummary'] = 'Attendance Summary';
$string['totalmeetings'] = 'Total meetings';
$string['attendancepercentage'] = 'Attendance percentage';

// QR Code
$string['qrcode'] = 'QR Code';
$string['qrcodefor'] = 'QR Code for {$a}';
$string['qrrefresh'] = 'QR code refreshes every 60 seconds';
$string['scanqr'] = 'Scan QR Code';
$string['qrexpired'] = 'QR code has expired';
$string['qrinvalid'] = 'Invalid QR code';
$string['attendancemarked'] = 'Attendance marked successfully';
$string['alreadymarked'] = 'Attendance already marked for this meeting';
$string['fullscreen'] = 'Full Screen';

// Forms
$string['meetingform'] = 'Meeting form';
$string['meetingdate'] = 'Meeting date';
$string['exitfullscreen'] = 'Exit Full Screen';
$string['meetingtopic'] = 'Meeting topic';
$string['duration'] = 'Duration (minutes)';
$string['activeduration'] = 'Active duration';
$string['activeduration_help'] = 'How long after the meeting start time students can still be marked as Present. After this duration, late scans will be marked as Late status.';

// Errors
$string['error:meetingnotfound'] = 'Meeting not found';
$string['error:cannotactivate'] = 'Cannot activate meeting';
$string['error:meetingnotactive'] = 'Meeting is not active';
$string['error:alreadyended'] = 'Meeting has already ended';
$string['error:rolenotfound'] = 'Student role not found in the system';
$string['cannotmarkattendance'] = 'Cannot mark attendance. Please try again.';
$string['onlystudentscanattend'] = 'Only students can mark attendance by scanning QR codes.';
$string['error:notenrolledincourse'] = 'You are not enrolled in the course "{$a}".';

// Additional strings
$string['timeremaining'] = 'Time remaining';
$string['refresh'] = 'Refresh';
$string['meetingactivated'] = 'Meeting activated successfully';
$string['meetingended'] = 'Meeting ended successfully';
$string['meetingdeleted'] = 'Meeting deleted successfully';
$string['meetingcreated'] = 'Meeting created successfully';
$string['meetingupdated'] = 'Meeting updated successfully';
$string['meetingnumberexists'] = 'This meeting number already exists';
$string['confirmdeletion'] = 'Are you sure you want to delete this meeting?';
$string['yourcurrentstatus'] = 'Your current status';
$string['meetingdetails'] = 'Meeting Details';
$string['scantime'] = 'Scan time';
$string['continueto'] = 'Continue to {$a}';
$string['student'] = 'Student';
$string['meeting'] = 'Meeting';
$string['bymeeting'] = 'By Meeting';
$string['bystudent'] = 'By Student';
$string['reportbymeeting'] = 'Report by Meeting';
$string['reportbystudent'] = 'Report by Student';
$string['summary'] = 'Summary';
$string['nousers'] = 'No users found';
$string['attendanceoverview'] = 'Attendance Overview';
$string['nodata'] = 'No data available';
$string['overallstatistics'] = 'Overall Statistics';
$string['totalstudents'] = 'Total students';
$string['overallattendance'] = 'Overall attendance';
$string['attendancebreakdown'] = 'Attendance Breakdown';
$string['meetingwisesummary'] = 'Meeting-wise Summary';
$string['totalpresent'] = 'Total present';
$string['totalabsent'] = 'Total absent';
$string['percentage'] = 'Percentage';
$string['downloadcsv'] = 'Download CSV';
$string['reportdate'] = 'Report Date';

// Scanner functionality
$string['scanqrcode'] = 'Scan QR Code';
$string['activemeetingfound'] = 'Active meeting found! You can scan the QR code now.';
$string['noactivemeetings'] = 'No active meetings at this time.';
$string['scannerinfo'] = 'Point your camera at the QR code displayed by your lecturer to mark your attendance.';
$string['scannerresult'] = 'Scan result will appear here...';
$string['manualentry'] = 'Manual Entry';
$string['manualentryinfo'] = 'If the camera scanner is not working, you can manually enter the QR code URL:';
$string['invalidqrurl'] = 'Invalid QR code URL. Please check the URL and try again.';

// Manual attendance
$string['manualattendance'] = 'Manual Attendance';
$string['selectmeeting'] = 'Select Meeting';
$string['selectmeetinginfo'] = 'Select a meeting to manage attendance manually.';
$string['manageattendance'] = 'Manage Attendance';
$string['manualattendancefor'] = 'Attendance for: {$a}';
$string['currentstatus'] = 'Current Status';
$string['setattendance'] = 'Set Attendance';
$string['saveattendance'] = 'Save Attendance';
$string['attendanceupdated'] = 'Attendance updated: {$a->saved} new records saved, {$a->updated} records updated.';
$string['notset'] = 'Not Set';
$string['nostudents'] = 'No students found in this course.';
$string['back'] = 'Back';
$string['managemeetings'] = 'Manage Meetings';
$string['meetingsoverview'] = 'Meetings Overview';
$string['bulkselection'] = 'Bulk Selection';
$string['bulkselectionhelp'] = 'Select an attendance status below to set all students to that status at once. You can then modify individual students as needed.';

// Admin Settings
$string['securitysettings'] = 'Security Settings';
$string['securitysettings_desc'] = 'Configure security settings for QR code generation and validation.';
$string['encryptionkey'] = 'QR Code Encryption Key';
$string['encryptionkey_desc'] = 'Encryption key used for QR code token generation and validation. Leave empty to use default system key. Changing this key will invalidate existing QR codes.';

$string['institutionsettings'] = 'Institution Information';
$string['institutionsettings_desc'] = 'Configure institution information to be included in attendance reports.';
$string['institutionname'] = 'Institution Name';
$string['institutionname_desc'] = 'Name of the educational institution';
$string['institutionaddress'] = 'Institution Address';
$string['institutionaddress_desc'] = 'Complete address of the institution';
$string['institutionphone'] = 'Institution Phone';
$string['institutionphone_desc'] = 'Phone number of the institution';
$string['institutionfax'] = 'Institution Fax';
$string['institutionfax_desc'] = 'Fax number of the institution';
$string['institutionlogo'] = 'Institution Logo';
$string['institutionlogo_desc'] = 'Upload institution logo to be used in reports. Supported formats: PNG, JPG, JPEG, GIF';

$string['reportsettings'] = 'Report Settings';
$string['reportsettings_desc'] = 'Configure what information to include in attendance reports.';
$string['includelogoinreports'] = 'Include Logo in Reports';
$string['includelogoinreports_desc'] = 'Include institution logo in generated reports';
$string['includeaddressinreports'] = 'Include Address in Reports';
$string['includeaddressinreports_desc'] = 'Include institution address in generated reports';
$string['includewebsiteinreports'] = 'Include Website in Reports';
$string['includewebsiteinreports_desc'] = 'Include institution website in generated reports';
$string['includeemailinreports'] = 'Include Email in Reports';
$string['includeemailinreports_desc'] = 'Include institution email in generated reports';
$string['includecityinreports'] = 'Include City in Reports';
$string['includecityinreports_desc'] = 'Include institution city in report footers';
$string['includephoneinreports'] = 'Include Phone in Reports';
$string['includephoneinreports_desc'] = 'Include institution phone number in generated reports';
$string['includefaxinreports'] = 'Include Fax in Reports';
$string['includefaxinreports_desc'] = 'Include institution fax number in generated reports';

// Institution fields
$string['institutioncity'] = 'Institution City';
$string['institutioncity_desc'] = 'City where the institution is located';
$string['institutionwebsite'] = 'Institution Website';
$string['institutionwebsite_desc'] = 'Website URL of the institution';
$string['institutionemail'] = 'Institution Email';
$string['institutionemail_desc'] = 'Official email address of the institution';

// Course information fields
$string['courseinformation'] = 'Course Information';
$string['semester'] = 'Semester';
$string['semester_help'] = 'Academic semester or term (e.g., Fall 2024, Spring 2024)';
$string['department'] = 'Department';
$string['department_help'] = 'Department or faculty offering this course';
$string['studyprogram'] = 'Study Program';
$string['studyprogram_help'] = 'Study program or major associated with this course';
$string['subject'] = 'Subject';
$string['subject_help'] = 'Subject or course name';
$string['credits'] = 'Credits (SKS)';
$string['credits_help'] = 'Number of credit hours for this course';
$string['classname'] = 'Class';
$string['classname_help'] = 'Class name or section (e.g., A, B, Morning, Evening)';
$string['lecturer'] = 'Lecturer';
$string['lecturer_help'] = 'Name of the instructor or lecturer';
$string['dayofweek'] = 'Day of Week';
$string['dayofweek_help'] = 'Day of the week when this class is scheduled';
$string['scheduletime'] = 'Schedule Time';
$string['scheduletime_help'] = 'Time when this class is scheduled (e.g., 08:00-10:00)';
$string['room'] = 'Room';
$string['room_help'] = 'Classroom or location where this class takes place';

// Days of the week
$string['selectday'] = 'Select day';
$string['monday'] = 'Monday';
$string['tuesday'] = 'Tuesday';
$string['wednesday'] = 'Wednesday';
$string['thursday'] = 'Thursday';
$string['friday'] = 'Friday';
$string['saturday'] = 'Saturday';
$string['sunday'] = 'Sunday';

// Meeting teacher
$string['meetingteacher'] = 'Meeting Teacher';
$string['meetingteacher_help'] = 'Select the teacher who will be conducting this meeting';
$string['selectteacher'] = 'Select teacher';

// Report strings
$string['studentreport'] = 'Student Attendance Report';
$string['teacherreport'] = 'Lecture Teaching Report';
$string['printstudentreport'] = 'Student Report';
$string['printteacherreport'] = 'Lecture Report';
$string['no'] = 'No.';
$string['nim'] = 'Student ID';
$string['fullname'] = 'Full Name';
$string['numberpresent'] = 'Number Present';
$string['numberabsent'] = 'Number Absent';
$string['print'] = 'Print';
$string['lecturer_in_charge'] = 'Lecturer in Charge';

// Events
$string['eventcoursemoduleviewed'] = 'QR Attendance module viewed';
$string['eventattendancetaken'] = 'Attendance recorded';
$string['eventmeetingstatuschanged'] = 'Meeting status changed';

// Privacy
$string['privacy:metadata'] = 'The QR Attendance plugin stores attendance data for users.';
$string['privacy:metadata:qratt_attendance'] = 'Information about user attendance in QR Attendance activities.';
$string['privacy:metadata:qratt_attendance:userid'] = 'The ID of the user whose attendance is being recorded.';
$string['privacy:metadata:qratt_attendance:status'] = 'The attendance status of the user for the meeting.';
$string['privacy:metadata:qratt_attendance:scantime'] = 'The time when the user scanned the QR code.';
$string['privacy:metadata:qratt_attendance:ipaddress'] = 'The IP address from which the user scanned the QR code.';
$string['privacy:metadata:qratt_attendance:timecreated'] = 'The time when the attendance record was created.';
$string['privacy:metadata:qratt_attendance:timemodified'] = 'The time when the attendance record was last modified.';
$string['privacy:metadata:qratt_meetings'] = 'Information about meetings and assigned teachers.';
$string['privacy:metadata:qratt_meetings:teacherid'] = 'The ID of the teacher assigned to conduct the meeting.';

// Version 2.0 additions
$string['deletemeeting'] = 'Delete meeting';
$string['intro'] = 'Description';
$string['qrrefreshinterval'] = 'QR code refresh interval (seconds)';
$string['qrrefreshinterval_desc'] = 'How often the QR code rotates automatically (10 to 300 seconds). Shorter intervals reduce QR sharing.';
$string['qrrefreshintervalinfo'] = 'QR code refreshes automatically every {$a} seconds';
$string['qrgraceperiod'] = 'QR rollover grace period (seconds)';
$string['qrgraceperiod_desc'] = 'Additional seconds after QR rotation during which the previous token is still accepted (0 to 30 seconds).';
$string['autocloseminutes'] = 'Auto-close active meetings (minutes)';
$string['autocloseminutes_desc'] = 'Automatically end active meetings after this many minutes (0 to disable).';
$string['defaultallowedsubnet'] = 'Default allowed network subnet';
$string['defaultallowedsubnet_desc'] = 'Optional comma-separated list of IP addresses or CIDR subnets allowed to scan QR codes globally (e.g., 192.168.1.0/24).';
$string['allowedsubnet'] = 'Allowed network subnet';
$string['allowedsubnet_help'] = 'Optional comma-separated list of IP addresses or CIDR subnets (e.g., 10.0.0.0/8, 192.168.1.0/24) allowed to scan QR codes for this activity. Leave empty to use site default.';
$string['error:subnetdenied'] = 'Attendance scanning is not permitted from your current network address.';
$string['error:qrlibrarymissing'] = 'Local QR code generator library is not available.';
$string['error:invalidmeetingnumber'] = 'Meeting number must be a positive integer.';
$string['error:invalidmeetingcount'] = 'Number of meetings must be between 1 and 100.';
$string['liveattendancecount'] = 'Students scanned';
$string['qrdetectedredirecting'] = 'QR Code detected! Redirecting...';
$string['camerarequired'] = 'Camera access required. Please allow camera permission and refresh the page.';
$string['scannerlibrarymissing'] = 'Camera scanner library is not bundled. Please use manual URL entry below or scan with your phone camera.';
$string['bulkaddmeetings'] = 'Bulk add meetings';
$string['startmeetingnumber'] = 'Starting meeting number';
$string['numberofmeetings'] = 'Number of meetings to create';
$string['topicprefix'] = 'Topic prefix';
$string['firstmeetingdate'] = 'First meeting date and time';
$string['meetinginterval'] = 'Repeat interval';
$string['intervaldaily'] = 'Daily (every 1 day)';
$string['intervalweekly'] = 'Weekly (every 7 days)';
$string['intervalbiweekly'] = 'Bi-weekly (every 14 days)';
$string['bulkmeetingscreated'] = 'Created {$a->created} meetings ({$a->skipped} skipped because meeting number already existed).';
$string['resetattendance'] = 'Delete all student attendance records';
$string['resetmeetings'] = 'Delete all meetings';
$string['taskcloseexpiredmeetings'] = 'Auto-close expired active QR attendance meetings';
$string['downloadreportas'] = 'Download report data as';

// Version 2.2 additions (UI/UX, Completion, Status Management)
$string['pauserotation'] = 'Pause Rotation';
$string['resumerotation'] = 'Resume Rotation';
$string['confirmendmeeting'] = 'Are you sure you want to end this active meeting? Students will no longer be able to scan.';
$string['recentcheckins'] = 'Recent Check-ins';
$string['nocheckinsyet'] = 'No students have scanned yet.';
$string['attendancebelowthreshold'] = 'Warning: Your current attendance ({$a->current}%) is below the required {$a->required}% threshold.';
$string['searchstudents'] = 'Search students by name or email...';
$string['unsavedchanges'] = 'Unsaved changes';
$string['manualentrytoggle'] = 'Camera not working? Enter QR URL manually';
$string['scanagain'] = 'Scan Again';
$string['filteratrisk'] = 'Show At-Risk students only (< {$a}%)';
$string['applyfilter'] = 'Apply';
$string['attendancetrendchart'] = 'Attendance Rate by Meeting (%)';
$string['switchlandscape'] = 'Switch to Landscape';
$string['switchportrait'] = 'Switch to Portrait';
$string['inksavermode'] = 'Toggle B&W Ink Saver';
$string['completionattendancegroup'] = 'Require attendance percentage';
$string['completionattendance'] = 'Student must achieve at least this attendance percentage (%)';
$string['completiondetail:attendance'] = 'Achieve at least {$a}% attendance';
$string['managestatuses'] = 'Manage Attendance Statuses';
$string['managestatuses_desc'] = 'Customize attendance status descriptions, Gradebook weights (0.00 to 1.00), sort order, and visibility.';
$string['managestatuses_link'] = 'Open Attendance Statuses Manager';
$string['statusesupdated'] = 'Attendance statuses updated successfully.';
$string['statusvalue'] = 'Status Code';
$string['gradeweight'] = 'Grade Weight (0.00–1.00)';
$string['sortorder'] = 'Sort Order';

// Version 3.0 additions (Statuses recalc, Camera/Torch, Geolocation, Excuse Requests, Notifications)
$string['recalculategrades'] = 'Recalculate Gradebook for All Activities';
$string['gradesrecalculated'] = 'Gradebook recalculated for {$a} QR Attendance activities.';
$string['selectcamera'] = 'Select camera';
$string['torchon'] = 'Flashlight On';
$string['torchoff'] = 'Flashlight Off';
$string['geolat'] = 'Classroom Latitude';
$string['geolat_help'] = 'Optional GPS latitude of the classroom (e.g., -7.7956000) for geolocation attendance verification.';
$string['geolng'] = 'Classroom Longitude';
$string['geolng_help'] = 'Optional GPS longitude of the classroom (e.g., 110.3695000) for geolocation attendance verification.';
$string['georadius'] = 'Allowed GPS Radius (meters)';
$string['georadius_help'] = 'Maximum allowed distance in meters from the classroom coordinates (0 to disable geolocation checks).';
$string['geofetching'] = 'Verifying your GPS location...';
$string['error:geodenied'] = 'Your location could not be verified or is outside the allowed classroom radius.';
$string['attendancecount'] = 'Attendance';
$string['excuserequests'] = 'Sick / Excused Requests';
$string['submitexcuserequest'] = 'Submit Sick / Excused Request';
$string['excuserequesttype'] = 'Request Type';
$string['excusereason'] = 'Reason';
$string['excuseattachment'] = 'Supporting Document (PDF / Image)';
$string['excuserequestsubmitted'] = 'Your Sick / Excused request has been submitted for lecturer review.';
$string['noexcuserequests'] = 'No Sick or Excused requests have been submitted yet.';
$string['excusepending'] = 'Pending';
$string['excuseapproved'] = 'Approved';
$string['excuserejected'] = 'Rejected';
$string['approve'] = 'Approve';
$string['reject'] = 'Reject';
$string['excuseapprovedmsg'] = 'Request approved and attendance record updated.';
$string['excuserejectedmsg'] = 'Request rejected.';
$string['excusedecisionsubject'] = 'Attendance request {$a->decision}: {$a->meeting}';
$string['excusedecisionbody'] = 'Your Sick/Excused request for {$a->meeting} in {$a->course} has been {$a->decision}.';
$string['messageprovider:atrisk_alert'] = 'Low attendance warning notifications';
$string['messageprovider:excuse_decision'] = 'Sick / Excused request review notifications';
$string['tasknotifyatrisk'] = 'Notify students with low attendance rate';
$string['atrisksubject'] = 'Low attendance alert in {$a->course}';
$string['atriskbody'] = 'Your current attendance in {$a->activity} ({$a->course}) is {$a->current}%, which is below the required {$a->required}% threshold.';
$string['openwebscanner'] = 'Open Web QR Scanner';
$string['privacy:metadata:qratt_excuses'] = 'Information about student Sick and Excused leave requests.';
$string['privacy:metadata:qratt_excuses:userid'] = 'The ID of the student who submitted the request.';
$string['privacy:metadata:qratt_excuses:requestedstatus'] = 'The requested attendance status (Sick or Excused).';
$string['privacy:metadata:qratt_excuses:reason'] = 'The reason provided by the student.';
$string['privacy:metadata:qratt_excuses:approvalstatus'] = 'Whether the request is pending, approved, or rejected.';
$string['privacy:metadata:qratt_excuses:reviewerid'] = 'The ID of the teacher who reviewed the request.';
$string['privacy:metadata:qratt_excuses:timecreated'] = 'The time when the request was submitted.';
$string['privacy:metadata:core_files'] = 'Supporting documents uploaded with Sick or Excused leave requests.';
