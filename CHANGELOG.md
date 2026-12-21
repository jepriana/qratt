# Changelog

All notable changes to the **QR Attendance (`mod_qratt`)** Moodle plugin will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [3.0.1] - 2026-12-22

### Fixed
- Fixed mixed positional/named SQL parameters in `qratt_reset_userdata()` (`lib.php`).
- Included all `\core_user\fields::for_name()` fields across student/teacher SQL queries to eliminate `fullname()` debugging notices in Moodle 4.5–5.1.
- Guarded `qratt_grade_item_update()` and `qratt_grade_item_delete()` when no `course_module` or `grade_items` record exists.
- Updated `tests/backup_restore_test.php` and `tests/integration_workflow_test.php` — all 50 PHPUnit tests pass cleanly on Moodle 4.5 LTS, 5.0, and 5.1 (PHP 8.2–8.4).

## [3.0.0] - 2026-12-22

### Added
- **Sick / Excused Leave Request Workflow (`excuse.php`, `qratt_excuses`):** Students can submit Sick or Excused requests with optional PDF/image supporting documents (`excuseattachment` filearea); lecturers review, approve, or reject requests from a dedicated queue with automatic attendance, Gradebook, Completion, and Moodle Messaging updates.
- **Moodle Messaging API (`db/messages.php`) & Weekly At-Risk Notifier:** Added `atrisk_alert` and `excuse_decision` message providers and scheduled task `\mod_qratt\task\notify_at_risk_students`.
- **Optional Geolocation Proximity Verification:** Added `geolat`, `geolng`, and `georadius` settings per activity with Haversine distance verification in `attendance_service::is_location_allowed()` and browser GPS capture in `scanner.js`.
- **Camera Switcher & Flashlight Toggle:** Upgraded `amd/src/scanner.js` and `templates/scanner.mustache` with multi-camera selection and torch control.
- **Per-Meeting Attendance Badges & Mustache Table:** Migrated meetings list to `templates/meetings_list.mustache` with live `present/total (%)` badges and pending excuse request counters.
- **Dynamic Status Engine & Gradebook Recalculation:** Wired `attendance_service::get_statuses()` across manual attendance and added a "Recalculate Gradebook for All Activities" action in `statuses.php`.
- **Native Moodle Mobile QR Scanner:** Added `CoreUtilsProvider.scanQR()` handler in `classes/output/mobile.php` and `templates/mobile_view_page.mustache`.
- **Behat & PHPUnit Tests:** Added `tests/behat/qratt_basic.feature` and `tests/excuse_and_geo_test.php`.

### Security
- Added server-side enrolled-student and status-code whitelist validation in `meetings.php` `saveattendance`.
- Extended `pluginfile.php`, Privacy API (`classes/privacy/provider.php`), Backup/Restore (`backup/moodle2/`), and Course Reset to fully cover `qratt_excuses` and `excuseattachment` files.

## [2.2.1] - 2026-12-22

### Added
- **Sick (`Sakit`) Attendance Status (`QRATT_STATUS_SICK = 5`):** Added across DB install/upgrade (`qratt_statuses`), manual attendance segmented toggles (`S`), student overview, web reports & Chart.js breakdown, Excel/CSV exports, A4 printable reports (`S`), Moodle Mobile view, and EN/ID language packs.

## [2.2.0] - 2026-12-22

### Added
- **Mustache Templates & Output Renderables:** Added `classes/output/renderer.php`, `qr_display_page`, `student_overview_page`, `manual_attendance_page`, and Bootstrap 5 Mustache templates (`templates/qr_display.mustache`, `student_overview.mustache`, `manual_attendance.mustache`, `scanner.mustache`, `mobile_view_page.mustache`).
- **Classroom Split-Screen QR Display:** Upgraded `qrcode.php` and `mod_qratt_get_qr_code` with linear countdown progress bar (green → amber → red), live attendance progress bar, real-time recent check-ins list, Pause/Resume rotation, and direct End Meeting confirmation modal.
- **Enhanced Manual Attendance UX:** Added live student search filter, compact segmented status toggle pills (`— | P | L | E | A`), bulk-set buttons, and sticky save bar with unsaved changes counter.
- **Student KPI Cards & Guided Scanner:** Upgraded `view.php` with attendance rate KPI cards and below-threshold warning banner, `scanner.php` with collapsible manual URL entry, and `scan.php` with color-coded status hero cards and one-tap "Scan Again".
- **Reports Charts, At-Risk Filter & Print Preview Toolbar:** Added Moodle Chart.js bar/doughnut visualizations, By-Student search and At-Risk (`< threshold%`) filter, and an interactive Print Preview toolbar (Portrait/Landscape & B&W Ink-Saver toggles) on A4 reports.
- **Custom Activity Completion:** Implemented `FEATURE_COMPLETION_HAS_RULES` (`completionattendance` column, `classes/completion/custom_completion.php`, `mod_form.php` rules, automatic state updates on scan/manual save).
- **Status Management Admin UI:** Added `statuses.php` linked from plugin settings and Secondary Navigation to customize status descriptions, Gradebook weights, sort order, and visibility.
- **Moodle Mobile App Support:** Added `db/mobile.php` and `classes/output/mobile.php` for official Moodle Mobile App integration.
- **Modern Activity Icon & Tests:** Added `pix/monologo.svg`, `tests/backup_restore_test.php`, and `tests/completion_test.php`.

### Changed
- Migrated all Bootstrap 4 classes (`mr-*`, `badge-*`, `font-weight-bold`, `border-left-*`) to Bootstrap 5 (`me-*`, `text-bg-*`, `fw-bold`, `border-start`) and integrated Moodle 4.x Secondary Navigation (`qratt_extend_settings_navigation`).
- Tightened `db/access.php`: removed `guest` from `mod/qratt:view` and restricted `mod/qratt:takeattendance` archetypes to `student`.
- Updated legacy PHPUnit tests (`unit_test.php`, `integration_workflow_test.php`, `performance_test.php`) to match HMAC-SHA256 tokens, auto-generated secret key, and unified attendance percentage formula.

## [2.0.0] - 2026-12-22

### Added
- **Local QR Code Generation:** Replaced external `api.qrserver.com` dependency with local SVG rendering via Moodle core's `core_qrcode` (`classes/local/qr_service.php`).
- **HMAC-SHA256 Token Security:** Replaced MD5/hardcoded salt with `hash_hmac('sha256', ...)`, auto-generated 256-bit random site secret, configurable QR rotation interval (`10–300s`), and rollover grace period (`0–30s`).
- **AJAX QR Refresh & Live Counter:** Added external web service `mod_qratt_get_qr_code` (`db/services.php`, `classes/external/get_qr_code.php`) and AMD modules (`amd/src/qr_display.js`, `amd/src/scanner.js`, `amd/src/manual_attendance.js`) so fullscreen QR mode never exits on refresh and displays real-time scanned student counts.
- **Full Moodle Activity API Compliance:**
  - `index.php` course activity listing.
  - GDPR Privacy API (`classes/privacy/provider.php`).
  - Moodle 2 Backup & Restore (`backup/moodle2/`).
  - Standard Moodle Events (`course_module_viewed`, `course_module_instance_list_viewed`, `attendance_taken`, `meeting_status_changed`).
  - Gradebook synchronization (`qratt_grade_item_update`, `qratt_grade_item_delete`, `qratt_update_grades`) using `qratt_statuses.grade` weights.
  - Course Reset support (`qratt_reset_userdata`) and Groups filtering across manual attendance and reports.
- **Bulk Meeting Scheduler:** Added `bulk_meetings_form` to generate recurring daily, weekly, or bi-weekly meetings in one step and removed the hardcoded 16-meeting limit.
- **Anti-Proxy & Scheduled Auto-Close:** Added optional IP/CIDR subnet restriction (`allowedsubnet` and global `defaultallowedsubnet`), IP address recording on `qratt_attendance`, and scheduled task `\mod_qratt\task\close_expired_meetings`.
- **Native Multi-Format Exports:** Upgraded `reports.php` to use `\core\dataformat` (CSV, Excel `.xlsx`, ODS, JSON).
- **CI/CD & Moodle Marketplace Publishing:** Added `.github/workflows/moodle-ci.yml`, `.github/workflows/release-and-deploy.yml`, `scripts/build-release-zip.sh`, `.distignore`, `LICENSE`, and `$plugin->supported` metadata.
- **New PHPUnit Tests:** Added `tests/qr_service_test.php`, `tests/privacy_test.php`, and `tests/external_test.php`.

### Changed
- Consolidated attendance queries into `classes/local/attendance_service.php`, eliminating N+1 queries across `reports.php`, `view.php`, `student_report.php`, and `teacher_report.php`.
- Unified attendance percentage formula across all views and exports: `(present + late) / (total - excused) * 100`.
- Switched student filtering from hardcoded role shortname `'student'` to Moodle's capability model (`mod/qratt:canbelisted` without `mod/qratt:manage`).
- Updated `pluginfile.php` to serve `institutionlogo` with caching without scanning every `qratt` instance on the site.
- Moved inline CSS/JS out of PHP pages into `styles.css` and AMD modules.
- Aligned `$plugin->requires` to Moodle 4.5 (`2024100700`).

### Fixed
- Removed `mtrace()` debug output before `header()` in `teacher_report.php` that broke printable reports under `DEBUG_DEVELOPER`.
- Fixed `teacher_report.php` absent count to include students who never scanned.
- Fixed `db/install.xml` default `activeduration` mismatch (`30` seconds → `1800` seconds).
- Fixed `settings.php` to use Moodle's injected `$settings` object and fixed `qratt_get_institution_info()` config keys.
- Fixed `scan.php` manual URL parameter parsing order and `$PAGE` initialization before `$OUTPUT->header()`.
- Fixed manual attendance form in `meetings.php` to allow resetting a student's status back to "Not Set" and removed malformed empty HTML attributes.
- Escaped all rendered strings (`s()`, `format_string()`, `fullname()`, `json_encode()`) and replaced deprecated `error()` / `print_error()` calls with `\moodle_exception`.
- Fixed `tests/generator/lib.php` calling `qratt_generate_qr_code()` with `qrattid` instead of `meetingid`.

### Removed
- Deleted exposed debug and legacy endpoints: `debug_meeting_teacher.php`, `attendance_old.php`, `meetings_old.php`, and `scan_new.php`.
- Removed external `unpkg.com` CDN dependency from `scanner.php` (added `thirdpartylibs.xml` for optional local bundling).

## [1.1.0] - 2025-12-02

### Added
- Per-meeting teacher assignment (`teacherid` field in `qratt_meetings`).
- Printable A4 Student Attendance Report and Lecture Teaching Report with institution header and logo.
- Comprehensive PHPUnit test suite (`unit_test`, `integration_workflow_test`, `security_test`, `performance_test`).

### Fixed
- Scanner redirect handling and add/delete meeting error handling.
- Teacher report table padding and report title formatting.

## [1.0.0] - 2025-06-30

### Added
- Initial release of QR Attendance (`mod_qratt`) for Moodle.
- Meeting management, dynamic QR code display, student QR scanner, manual attendance entry, CSV export, and English/Indonesian language packs.
