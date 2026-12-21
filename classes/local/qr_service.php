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
 * QR code generation and token verification service for mod_qratt.
 *
 * @package    mod_qratt
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_qratt\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Service class handling secure QR token generation, verification, and local SVG rendering.
 */
class qr_service {

    /** @var int Default QR code refresh interval in seconds. */
    public const DEFAULT_REFRESH_INTERVAL = 30;

    /** @var int Minimum allowed QR refresh interval in seconds. */
    public const MIN_REFRESH_INTERVAL = 10;

    /** @var int Maximum allowed QR refresh interval in seconds. */
    public const MAX_REFRESH_INTERVAL = 300;

    /** @var int Default rollover grace period in seconds. */
    public const DEFAULT_GRACE_PERIOD = 5;

    /**
     * Get the configured QR refresh interval in seconds (clamped to safe bounds).
     *
     * @return int Refresh interval in seconds.
     */
    public static function get_refresh_interval(): int {
        $interval = (int)get_config('mod_qratt', 'qrrefreshinterval');
        if ($interval < self::MIN_REFRESH_INTERVAL || $interval > self::MAX_REFRESH_INTERVAL) {
            return self::DEFAULT_REFRESH_INTERVAL;
        }
        return $interval;
    }

    /**
     * Get the configured rollover grace period in seconds.
     *
     * @return int Grace period in seconds.
     */
    public static function get_grace_period(): int {
        $grace = get_config('mod_qratt', 'qrgraceperiod');
        if ($grace === false || $grace === null || $grace === '') {
            return self::DEFAULT_GRACE_PERIOD;
        }
        $grace = (int)$grace;
        return max(0, min(30, $grace));
    }

    /**
     * Retrieve the site-specific HMAC encryption key, auto-generating one if none is configured.
     *
     * @return string Non-empty secret key.
     */
    public static function get_encryption_key(): string {
        $configkey = get_config('mod_qratt', 'encryptionkey');
        if (!empty($configkey)) {
            return (string)$configkey;
        }

        // Auto-generate a cryptographically secure random key and persist it.
        $generated = bin2hex(random_bytes(32));
        set_config('encryptionkey', $generated, 'mod_qratt');
        return $generated;
    }

    /**
     * Compute an HMAC-SHA256 token for a meeting and expiry timestamp.
     *
     * @param int $meetingid The meeting ID.
     * @param int $expiry The expiry Unix timestamp.
     * @return string Hex-encoded HMAC-SHA256 token.
     */
    public static function generate_token(int $meetingid, int $expiry): string {
        $secret = self::get_encryption_key();
        $payload = $meetingid . ':' . $expiry;
        return hash_hmac('sha256', $payload, $secret);
    }

    /**
     * Build the full scan URL embedded in the QR code.
     *
     * @param int $meetingid The meeting ID.
     * @param int $expiry The expiry Unix timestamp.
     * @return string The absolute scan URL.
     */
    public static function generate_qr_url(int $meetingid, int $expiry): string {
        global $CFG;
        $token = self::generate_token($meetingid, $expiry);
        return $CFG->wwwroot . '/mod/qratt/scan.php?token=' . $token . '&meeting=' . $meetingid;
    }

    /**
     * Verify a scanned token against the meeting's current (or recently rotated) QR expiry.
     *
     * Accepts the current token within its active window plus a short grace window after expiry
     * so students scanning right at rollover are not falsely rejected.
     *
     * @param \stdClass $meeting Meeting record from qratt_meetings.
     * @param string $token Token submitted by the student.
     * @param int|null $now Current timestamp (defaults to time()).
     * @return array{valid: bool, reason: string} Validation result ('ok', 'expired', or 'invalid').
     */
    public static function verify_token(\stdClass $meeting, string $token, ?int $now = null): array {
        $now = $now ?? time();
        $expiry = (int)($meeting->qrexpiry ?? 0);
        if ($expiry <= 0 || empty($token)) {
            return ['valid' => false, 'reason' => 'invalid'];
        }

        $interval = self::get_refresh_interval();
        $grace = self::get_grace_period();

        // Check current expiry window (with grace period after expiry).
        $expected = self::generate_token((int)$meeting->id, $expiry);
        if (hash_equals($expected, $token)) {
            $windowstart = $expiry - max($interval, 60) - $grace;
            if ($now <= ($expiry + $grace) && $now >= $windowstart) {
                return ['valid' => true, 'reason' => 'ok'];
            }
            return ['valid' => false, 'reason' => 'expired'];
        }

        // Also check the immediately preceding rotated token during the grace period.
        if ($grace > 0) {
            $prevexpiry = $expiry - $interval;
            if ($prevexpiry > 0 && $now <= ($prevexpiry + $grace)) {
                $prevexpected = self::generate_token((int)$meeting->id, $prevexpiry);
                if (hash_equals($prevexpected, $token)) {
                    return ['valid' => true, 'reason' => 'ok'];
                }
            }
        }

        // If outside the time window, report expired rather than invalid when clearly past expiry.
        if ($now > ($expiry + $grace)) {
            return ['valid' => false, 'reason' => 'expired'];
        }

        return ['valid' => false, 'reason' => 'invalid'];
    }

    /**
     * Refresh a meeting's QR code if missing or expired, persisting the updated record.
     *
     * @param \stdClass $meeting Meeting record (updated in place).
     * @param bool $force Force regeneration even if not yet expired.
     * @param int|null $now Current timestamp (defaults to time()).
     * @return \stdClass The updated meeting record.
     */
    public static function refresh_meeting_qr(\stdClass $meeting, bool $force = false, ?int $now = null): \stdClass {
        global $DB;

        $now = $now ?? time();
        $interval = self::get_refresh_interval();

        if ($force || empty($meeting->qrcode) || empty($meeting->qrexpiry) || (int)$meeting->qrexpiry <= $now) {
            $meeting->qrexpiry = $now + $interval;
            $meeting->qrcode = self::generate_qr_url((int)$meeting->id, (int)$meeting->qrexpiry);
            $meeting->timemodified = $now;
            $DB->update_record('qratt_meetings', $meeting);
        }

        return $meeting;
    }

    /**
     * Render a QR code locally as an inline SVG data URI using Moodle's bundled core_qrcode.
     *
     * @param string $content The URL/text to encode.
     * @return string Data URI (`data:image/svg+xml;base64,...`).
     */
    public static function render_qr_data_uri(string $content): string {
        $svg = self::render_qr_svg($content);
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Render a QR code locally as raw SVG markup using Moodle's core_qrcode.
     *
     * @param string $content The URL/text to encode.
     * @return string SVG XML string.
     */
    public static function render_qr_svg(string $content): string {
        global $CFG;

        if (!class_exists('\core_qrcode') && file_exists($CFG->libdir . '/tcpdf/tcpdf_barcodes_2d.php')) {
            require_once($CFG->libdir . '/tcpdf/tcpdf_barcodes_2d.php');
        }

        if (class_exists('\core_qrcode')) {
            $qrcode = new \core_qrcode($content);
            return $qrcode->getBarcodeSVGcode(10, 10, 'black');
        }

        if (class_exists('\TCPDF2DBarcode')) {
            $barcode = new \TCPDF2DBarcode($content, 'QRCODE,M');
            return $barcode->getBarcodeSVGcode(10, 10, 'black');
        }

        throw new \moodle_exception('error:qrlibrarymissing', 'mod_qratt');
    }
}
