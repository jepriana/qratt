# QR Attendance (`mod_qratt`) for Moodle

[![Moodle Plugin CI](https://github.com/jepriana/qratt/actions/workflows/moodle-ci.yml/badge.svg)](https://github.com/jepriana/qratt/actions/workflows/moodle-ci.yml)
[![Release](https://img.shields.io/github/v/release/jepriana/qratt)](https://github.com/jepriana/qratt/releases)
[![License: GPL v3](https://img.shields.io/badge/License-GPLv3-blue.svg)](LICENSE)

A Moodle 4.5+ activity module that enables lecturers to record and manage student attendance using rotating, cryptographically signed QR codes generated locally on the Moodle server.

## Key Features

- **Local Rotating QR Codes (Zero External Dependencies):** Generates QR codes locally as inline SVG using Moodle's bundled `core_qrcode` library with HMAC-SHA256 tokens, configurable rotation interval (`10–300` seconds, default `30s`), and a rollover grace period (`5s`).
- **Seamless Fullscreen AJAX Display:** QR codes rotate automatically via Moodle External Web Service (`mod_qratt_get_qr_code`) without exiting fullscreen mode, displaying a live scanned student counter (`scanned / total`).
- **Flexible Meeting Management:** Create individual meetings or bulk-generate recurring sessions (daily, weekly, bi-weekly) with dynamic meeting numbering, per-meeting teacher assignment, active/late timing (`activeduration`), and scheduled auto-close for forgotten sessions.
- **Anti-Proxy & Security Controls:** Optional IP/CIDR subnet restriction, optional GPS geolocation radius (Haversine distance), IP audit logging, capability-based access control, and CSRF/XSS protection.
- **Sick / Excused Leave Requests & Notifications:** Students can submit Sick (`Sakit`) or Excused (`Izin`) requests with supporting documents for lecturer approval, backed by Moodle Messaging API alerts (`excuse_decision` and weekly `atrisk_alert`).
- **Full Moodle Integration:**
  - **Gradebook Sync** using status weights from `qratt_statuses` (`Present: 1.0`, `Late: 0.5`, `Absent/Excused: 0.0`).
  - **Groups Support** across manual attendance and all report views.
  - **Backup & Restore** (`backup/moodle2`).
  - **GDPR Privacy API** (`classes/privacy/provider.php`).
  - **Moodle Events & Course Reset** (`qratt_reset_userdata`).
- **Comprehensive Reporting & Exports:**
  - Web reports (Overview, By Meeting, By Student) with unified percentage calculation `(present + late) / (total - excused) * 100`.
  - Native Moodle Dataformat exports (**CSV, Excel `.xlsx`, ODS, JSON**).
  - Print-ready A4 **Student Attendance Report** and **Lecture Teaching Report** with configurable institution branding and logo.
- **Multi-language Support:** Full English (`en`) and Indonesian (`id`) language packs.

## Screenshots

### Live Rotating QR Code Display
![Live Rotating QR Code Display](docs/screenshots/01-qr-display-live.png)

### Meetings Management
![Meetings Management](docs/screenshots/02-meetings-management.png)

### Student Overview & Mobile Check-in
![Student Overview & Mobile Check-in](docs/screenshots/03-student-scan-overview.png)

### Reports, Multi-Format Export & Printable A4 Reports
![Reports, Multi-Format Export & Printable A4 Reports](docs/screenshots/04-reports-and-print.png)

## Requirements

- **Moodle:** 4.5 LTS, 5.0, or 5.1 (`2024100700`+)
- **PHP:** 8.2 – 8.4 (with `sodium` extension for Moodle 5.0+)
- **Database:** PostgreSQL, MySQL, or MariaDB

## Installation

### From Release ZIP (Recommended)
1. Download the latest `mod_qratt_vX.Y.Z.zip` from [GitHub Releases](https://github.com/jepriana/qratt/releases) or the Moodle Plugins Directory.
2. In Moodle, go to **Site administration > Plugins > Install plugins** and upload the ZIP file.
3. Follow the on-screen upgrade prompts.

### Manual Installation
1. Clone or extract into `<moodle_root>/mod/qratt`:
   ```bash
   git clone https://github.com/jepriana/qratt.git /path/to/moodle/mod/qratt
   ```
2. Visit **Site administration > Notifications** (or run `php admin/cli/upgrade.php`).

### Optional: Offline Camera Scanner Library
The in-browser camera scanner (`scanner.php`) works with a locally bundled copy of `html5-qrcode` (v2.3.8). To enable it offline, place `html5-qrcode.min.js` at `mod/qratt/js/html5-qrcode.min.js`. Without it, students can scan directly with their phone's native camera app or use the manual URL fallback.

## Configuration

Navigate to **Site administration > Plugins > Activity modules > QR Attendance**:

| Setting | Default | Description |
| --- | --- | --- |
| QR Code Encryption Key | Auto-generated 64-hex secret | HMAC-SHA256 secret key for signing tokens. |
| QR Code Refresh Interval | `30` seconds | Rotation interval (`10–300` seconds). |
| QR Rollover Grace Period | `5` seconds | Grace window accepting the immediately previous token (`0–30` seconds). |
| Auto-close Active Meetings | `180` minutes | Automatically closes forgotten active sessions (`0` to disable). |
| Default Allowed Subnet | Empty | Optional global IP/CIDR allowlist (e.g., `192.168.1.0/24`). |
| Institution Details & Logo | Empty | Branding header/footer options for printable A4 reports. |

## Development & Testing

### Running PHPUnit Tests
```bash
cd /path/to/moodle
php vendor/bin/phpunit mod/qratt/tests/
```

### Building a Moodle-Compliant Release ZIP Locally
```bash
./scripts/build-release-zip.sh
# Output: dist/mod_qratt_v2.0.0.zip (extracts to qratt/)
```

## CI/CD & Publishing to Moodle Marketplace (Moodle Plugins Directory)

This repository includes two GitHub Actions workflows:

1. **`.github/workflows/moodle-ci.yml`** — Runs PHP syntax lint, XML validation, EN/ID language string parity checks, and `moodle-plugin-ci` (`phplint`, `validate`, `savepoints`, `phpunit`, `codechecker`) on every push and pull request.
2. **`.github/workflows/release-and-deploy.yml`** — Triggered when pushing a version tag matching `v*.*.*` (e.g., `v2.0.0`) or via manual `workflow_dispatch`:
   - Verifies the Git tag matches `$plugin->release` in `version.php`.
   - Builds `dist/mod_qratt_vX.Y.Z.zip` (with `qratt/` root directory) and SHA256 checksum.
   - Extracts release notes from `CHANGELOG.md` and creates a GitHub Release with attached assets.
   - Publishes the new version automatically to the **Moodle Plugins Directory** via `https://moodle.org/webservice/rest/server.php` (`local_plugins_add_version`).

### Setup Required for Auto-Deploy to Moodle.org
1. Register `mod_qratt` once in the [Moodle Plugins Directory](https://moodle.org/plugins/).
2. On `moodle.org`, open **Plugins > API access** and copy your personal Web Service token.
3. In your GitHub repository, go to **Settings > Secrets and variables > Actions** and add a repository secret:
   - Name: `MOODLE_ORG_TOKEN`
   - Value: `<your moodle.org API token>`
4. Update `version.php` (`$plugin->version`, `$plugin->release`) and `CHANGELOG.md`, then tag and push:
   ```bash
   git tag v2.0.0
   git push origin v2.0.0
   ```

## License

This plugin is licensed under the [GNU GPL v3 or later](LICENSE).

## Credits

Developed by the QR Attendance Team (**I Wayan Jepriana**).
