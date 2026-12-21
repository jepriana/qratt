# Moodle Plugins Directory (Marketplace) Listing Kit — `mod_qratt`

Siap salin-tempel (*copy-paste*) untuk halaman submission di **https://moodle.org/plugins/**.

---

## 1. Plugin Metadata

| Field | Value |
| --- | --- |
| **Plugin Name** | QR Attendance |
| **Frankenstyle Name** | `mod_qratt` |
| **Plugin Type** | Activity module (`mod`) |
| **Supported Moodle Versions** | Moodle 4.5 LTS, 5.0, 5.1 (`[405, 501]`) |
| **License** | GNU GPL v3 or later |
| **Source Control URL** | `https://github.com/jepriana/qratt` |
| **Bug Tracker URL** | `https://github.com/jepriana/qratt/issues` |
| **Documentation URL** | `https://github.com/jepriana/qratt#readme` |
| **Tags / Keywords** | `attendance`, `qr code`, `qrcode`, `check-in`, `classroom`, `roll call`, `reports`, `gradebook` |

---

## 2. Short Description (untuk kolom *Short description*, maks. 250 karakter)

> Fast, secure classroom attendance tracking using locally generated, auto-rotating QR codes with seamless fullscreen AJAX display, anti-proxy subnet controls, Gradebook sync, Groups support, and printable A4 reports.

---

## 3. Full Description (siap tempel di Moodle Plugins Directory)

### Overview

**QR Attendance (`mod_qratt`)** is a lightweight, self-contained Moodle 4.5+ activity module that makes classroom attendance fast, reliable, and resistant to proxy check-ins. Lecturers display a dynamically rotating QR code generated **locally on the Moodle server** (no third-party QR APIs required), and students scan it with their mobile browser or camera app to record attendance in seconds.

### Key Features

#### Secure Local Rotating QR Codes
- **100% Local SVG Generation:** Uses Moodle core's built-in `core_qrcode` library — works completely offline or on campus intranets with zero external API calls.
- **HMAC-SHA256 Signed Tokens:** Cryptographically signed tokens with an auto-generated 256-bit site secret.
- **Configurable Rotation & Grace Period:** Admins can set the QR refresh interval (`10–300` seconds, default `30s`) plus a short rollover grace window (`0–30` seconds, default `5s`) so students scanning right at rotation are never falsely rejected.
- **Seamless Fullscreen AJAX Display:** QR codes rotate in place via Moodle's External Web Service (`mod_qratt_get_qr_code`) without exiting fullscreen mode, accompanied by a live scanned counter (`scanned / total`).

#### Complete Meeting & Attendance Management
- **Flexible Meeting Scheduling:** Create individual meetings or **bulk-generate recurring meetings** (daily, weekly, bi-weekly) for an entire semester in one step.
- **Automatic Present / Late Classification:** Configure an active duration per meeting; scans within the window are marked *Present* and subsequent scans are automatically marked *Late*.
- **Manual Override & Bulk Selection:** Lecturers can review, override, or clear individual or all students' statuses (*Present*, *Late*, *Excused*, *Absent*, or *Not Set*) on a single screen.
- **Auto-Close Scheduled Task:** Automatically ends forgotten active meetings after a configurable duration.

#### Anti-Proxy & Security Controls
- **Optional IP / CIDR Subnet Restriction:** Restrict QR scanning to campus Wi-Fi or classroom network ranges globally or per activity.
- **IP Audit Logging:** Records scan timestamps and client IP addresses (fully declared in the GDPR Privacy API).
- **Capability-Based Access Control:** Strictly enforces course enrollment and Moodle capabilities without relying on hardcoded role names.

#### Full Moodle Integration
- **Gradebook Integration:** Automatically calculates and syncs attendance grades using configurable status weights (`Present: 1.0`, `Late: 0.5`, `Absent/Excused: 0.0`).
- **Groups Support:** Filter manual attendance, web reports, exports, and printable reports by course group.
- **Backup & Restore:** Full Moodle 2 backup and restore support (`backup/moodle2`).
- **GDPR Privacy API:** Full metadata declaration, user data export, and per-user / context deletion.
- **Moodle Events & Course Reset:** Logs activity views, scans, and meeting state changes, and supports clean course reset between semesters.

#### Reports & Exports
- **Interactive Web Reports:** Overview, By Meeting, and By Student views with unified attendance percentage calculation.
- **Multi-Format Exports:** Native Moodle Dataformat export to **Excel (`.xlsx`), CSV, ODS, and JSON**.
- **Print-Ready A4 Academic Reports:** Dedicated **Student Attendance Report** and **Lecture Teaching Report** with customizable institution letterhead, logo, course metadata (semester, department, study program, subject, credits, room), and signature block.
- **Multilingual:** Includes full **English (`en`)** and **Indonesian (`id`)** language packs.

### Requirements

- Moodle 4.5 or higher
- PHP 8.1 or higher (8.2 / 8.3 recommended)
- PostgreSQL, MySQL, or MariaDB

### Privacy Statement

This plugin stores student attendance status, scan timestamp, optional client IP address, and assigned meeting teacher ID in Moodle's local database. It does not transmit any personal data or QR tokens to external third-party services. Full Moodle Privacy API (`core_privacy`) export and deletion are supported.

---

## 4. Screenshots & Captions (unggah ke tab *Screenshots* di Moodle.org)

| # | File | Recommended Caption |
| --- | --- | --- |
| 1 | `docs/screenshots/01-qr-display-live.png` | **Live Rotating QR Code Display** — Locally generated SVG QR code with AJAX auto-refresh, countdown timer, fullscreen mode, and real-time scanned student counter. |
| 2 | `docs/screenshots/02-meetings-management.png` | **Meetings Management** — Create single or bulk recurring meetings, activate/end sessions, manage manual attendance, and open printable A4 reports. |
| 3 | `docs/screenshots/03-student-scan-overview.png` | **Student Overview & Mobile Check-in** — Students view their attendance history and summary in Moodle and receive instant confirmation after scanning the QR code. |
| 4 | `docs/screenshots/04-reports-and-print.png` | **Reports, Multi-Format Export & A4 Print** — Overview/By-Meeting/By-Student reports with Groups filter, Excel/CSV export, and institutional A4 printable reports. |
