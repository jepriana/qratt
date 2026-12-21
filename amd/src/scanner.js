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
 * Student QR code camera scanner with camera switcher, torch toggle, and optional geolocation.
 *
 * @module     mod_qratt/scanner
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([], function() {

    var init = function(config) {
        var qrScanner = null;
        var hasRedirected = false;
        var torchOn = false;
        var resultEl = document.getElementById('scan-result');
        var readerEl = document.getElementById('qr-reader');
        var cameraSelect = document.getElementById('camera-select');
        var torchBtn = document.getElementById('torch-toggle-btn');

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
            return target;
        };

        var redirectWithOptionalGeo = function(targetUrl) {
            if (!config.georequired) {
                window.location.replace(targetUrl.href);
                return;
            }
            if (!navigator.geolocation) {
                setResult(config.geodenied, 'red');
                hasRedirected = false;
                return;
            }
            setResult(config.geofetching, '#0d6efd');
            navigator.geolocation.getCurrentPosition(
                function(pos) {
                    targetUrl.searchParams.set('lat', pos.coords.latitude.toFixed(7));
                    targetUrl.searchParams.set('lng', pos.coords.longitude.toFixed(7));
                    window.location.replace(targetUrl.href);
                },
                function() {
                    setResult(config.geodenied, 'red');
                    hasRedirected = false;
                },
                {enableHighAccuracy: true, timeout: 10000, maximumAge: 30000}
            );
        };

        var checkTorchSupport = function() {
            if (!qrScanner || !torchBtn || typeof qrScanner.getRunningTrackCapabilities !== 'function') {
                return;
            }
            try {
                var caps = qrScanner.getRunningTrackCapabilities();
                if (caps && caps.torch) {
                    torchBtn.classList.remove('d-none');
                } else {
                    torchBtn.classList.add('d-none');
                }
            } catch (e) {
                torchBtn.classList.add('d-none');
            }
        };

        var startCamera = function(cameraConfig) {
            if (!qrScanner) {
                return;
            }
            torchOn = false;
            qrScanner.start(
                cameraConfig,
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
                                redirectWithOptionalGeo(targetUrl);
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
            ).then(function() {
                checkTorchSupport();
            }).catch(function() {
                setResult(config.camerarequired, 'orange');
            });
        };

        if (readerEl) {
            if (typeof window.Html5Qrcode === 'undefined') {
                setResult(config.librarymissing, 'orange');
            } else {
                qrScanner = new window.Html5Qrcode('qr-reader');
                window.Html5Qrcode.getCameras().then(function(devices) {
                    if (devices && devices.length > 0) {
                        if (cameraSelect && devices.length > 1) {
                            cameraSelect.innerHTML = '';
                            devices.forEach(function(dev, idx) {
                                var opt = document.createElement('option');
                                opt.value = dev.id;
                                opt.textContent = dev.label || ('Camera ' + (idx + 1));
                                cameraSelect.appendChild(opt);
                            });
                            // Prefer rear/back camera by default.
                            var backIdx = devices.findIndex(function(d) {
                                return /back|rear|environment/i.test(d.label || '');
                            });
                            var initialId = backIdx >= 0 ? devices[backIdx].id : devices[0].id;
                            cameraSelect.value = initialId;
                            cameraSelect.classList.remove('d-none');
                            cameraSelect.addEventListener('change', function() {
                                var newId = this.value;
                                qrScanner.stop().catch(function() {}).finally(function() {
                                    startCamera({deviceId: {exact: newId}});
                                });
                            });
                            startCamera({deviceId: {exact: initialId}});
                        } else {
                            startCamera({facingMode: 'environment'});
                        }
                    } else {
                        startCamera({facingMode: 'environment'});
                    }
                }).catch(function() {
                    startCamera({facingMode: 'environment'});
                });
            }
        }

        if (torchBtn) {
            torchBtn.addEventListener('click', function() {
                if (!qrScanner || typeof qrScanner.applyVideoConstraints !== 'function') {
                    return;
                }
                torchOn = !torchOn;
                qrScanner.applyVideoConstraints({advanced: [{torch: torchOn}]}).then(function() {
                    torchBtn.textContent = torchOn ? config.torchoff : config.torchon;
                    torchBtn.classList.toggle('btn-warning', torchOn);
                    torchBtn.classList.toggle('btn-outline-secondary', !torchOn);
                }).catch(function() {
                    torchOn = false;
                });
            });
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
                        redirectWithOptionalGeo(targetUrl);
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
