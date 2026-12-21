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
 * Student QR code camera scanner and manual URL validator.
 *
 * @module     mod_qratt/scanner
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([], function() {

    var init = function(config) {
        var qrScanner = null;
        var hasRedirected = false;
        var resultEl = document.getElementById('scan-result');
        var readerEl = document.getElementById('qr-reader');

        var setResult = function(text, color) {
            if (!resultEl) {
                return;
            }
            resultEl.textContent = text;
            resultEl.style.color = color || '';
        };

        var buildSafeScanUrl = function(rawUrl) {
            var url = new URL(rawUrl);
            var token = url.searchParams.get('token');
            var meeting = url.searchParams.get('meeting');
            if (!token || !meeting || url.pathname.indexOf('/mod/qratt/scan.php') === -1) {
                return null;
            }
            var target = new URL(window.location.origin + url.pathname);
            target.searchParams.set('token', token);
            target.searchParams.set('meeting', meeting);
            return target.href;
        };

        if (readerEl) {
            if (typeof window.Html5Qrcode === 'undefined') {
                setResult(config.librarymissing, 'orange');
            } else {
                qrScanner = new window.Html5Qrcode('qr-reader');
                qrScanner.start(
                    {facingMode: 'environment'},
                    {fps: 10, qrbox: {width: 250, height: 250}},
                    function(decodedText) {
                        if (hasRedirected) {
                            return;
                        }
                        try {
                            var targetUrl = buildSafeScanUrl(decodedText);
                            if (targetUrl) {
                                hasRedirected = true;
                                setResult(config.detectedmsg, 'green');
                                qrScanner.stop().catch(function() {}).finally(function() {
                                    window.location.replace(targetUrl);
                                });
                            } else {
                                setResult(config.invalidqr, 'red');
                            }
                        } catch (e) {
                            setResult(config.invalidqr, 'red');
                        }
                    },
                    function() {
                        // Ignore per-frame decode misses.
                    }
                ).catch(function() {
                    setResult(config.camerarequired, 'orange');
                });
            }
        }

        var manualForm = document.getElementById('manual-entry-form');
        if (manualForm) {
            manualForm.addEventListener('submit', function(e) {
                e.preventDefault();
                var input = document.getElementById('qr-url');
                var raw = input ? input.value.trim() : '';
                if (!raw) {
                    return;
                }
                try {
                    var targetUrl = buildSafeScanUrl(raw);
                    if (targetUrl) {
                        hasRedirected = true;
                        window.location.replace(targetUrl);
                    } else {
                        setResult(config.invalidqrurl, 'red');
                    }
                } catch (err) {
                    setResult(config.invalidqrurl, 'red');
                }
            });
        }
    };

    return {
        init: init
    };
});
