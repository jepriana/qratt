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
 * AJAX QR display controller with seamless fullscreen rotation, countdown bar, pause, and live check-ins.
 *
 * @module     mod_qratt/qr_display
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['core/ajax', 'core/notification'], function(Ajax, Notification) {

    var init = function(config) {
        var cmid = config.cmid;
        var meetingid = config.meetingid;
        var qrExpiry = config.qrexpiry;
        var refreshInterval = config.refreshinterval || 30;
        var clockOffset = Math.floor(Date.now() / 1000) - config.servertime;
        var isRefreshing = false;
        var isPaused = false;

        var imgEl = document.getElementById('main-qr-code');
        var timerEl = document.getElementById('countdown-timer');
        var progressEl = document.getElementById('countdown-progress');
        var countEl = document.getElementById('live-scanned-count');
        var countBarEl = document.getElementById('live-scanned-progress');
        var recentListEl = document.getElementById('recent-checkins-list');
        var fullscreenBtn = document.getElementById('fullscreen-btn');
        var pauseBtn = document.getElementById('pause-qr-btn');
        var refreshBtn = document.getElementById('refresh-qr-btn');

        var renderRecentCheckins = function(items) {
            if (!recentListEl || !Array.isArray(items)) {
                return;
            }
            recentListEl.innerHTML = '';
            if (items.length === 0) {
                var emptyLi = document.createElement('li');
                emptyLi.className = 'list-group-item text-muted text-center py-3';
                emptyLi.textContent = config.nocheckinslabel || 'No check-ins yet.';
                recentListEl.appendChild(emptyLi);
                return;
            }
            items.forEach(function(item) {
                var li = document.createElement('li');
                li.className = 'list-group-item d-flex justify-content-between align-items-center';

                var nameSpan = document.createElement('span');
                nameSpan.textContent = item.fullname;

                var rightSpan = document.createElement('span');
                var badge = document.createElement('span');
                badge.className = 'badge me-2 ' + (item.islate ? 'text-bg-warning' : 'text-bg-success');
                badge.textContent = item.status;

                var timeSmall = document.createElement('small');
                timeSmall.className = 'text-muted';
                timeSmall.textContent = item.time;

                rightSpan.appendChild(badge);
                rightSpan.appendChild(timeSmall);
                li.appendChild(nameSpan);
                li.appendChild(rightSpan);
                recentListEl.appendChild(li);
            });
        };

        var fetchFreshQr = function(force) {
            if (isRefreshing || (isPaused && !force)) {
                return;
            }
            isRefreshing = true;

            Ajax.call([{
                methodname: 'mod_qratt_get_qr_code',
                args: {
                    cmid: cmid,
                    meetingid: meetingid,
                    force: !!force
                }
            }])[0].then(function(response) {
                if (imgEl && response.qrcodedatauri) {
                    imgEl.src = response.qrcodedatauri;
                }
                qrExpiry = response.qrexpiry;
                refreshInterval = response.refreshinterval || refreshInterval;
                clockOffset = Math.floor(Date.now() / 1000) - response.servertime;

                if (countEl) {
                    countEl.textContent = response.scannedcount + ' / ' + response.totalstudents + ' (' + response.percentage + '%)';
                }
                if (countBarEl) {
                    countBarEl.style.width = response.percentage + '%';
                }
                if (response.recentcheckins) {
                    renderRecentCheckins(response.recentcheckins);
                }
                isRefreshing = false;
                updateCountdown();
                return response;
            }).catch(function(err) {
                isRefreshing = false;
                Notification.exception(err);
            });
        };

        var updateCountdown = function() {
            if (isPaused) {
                return;
            }
            var nowServer = Math.floor(Date.now() / 1000) - clockOffset;
            var remaining = qrExpiry - nowServer;

            if (remaining <= 0) {
                if (timerEl) {
                    timerEl.textContent = '00:00';
                }
                if (progressEl) {
                    progressEl.style.width = '0%';
                }
                fetchFreshQr(false);
                return;
            }

            var minutes = Math.floor(remaining / 60);
            var seconds = remaining % 60;
            if (timerEl) {
                timerEl.textContent = String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');
            }
            if (progressEl) {
                var pct = Math.max(0, Math.min(100, (remaining / refreshInterval) * 100));
                progressEl.style.width = pct + '%';
                progressEl.classList.remove('bg-success', 'bg-warning', 'bg-danger');
                if (remaining <= 5) {
                    progressEl.classList.add('bg-danger');
                } else if (remaining <= 10) {
                    progressEl.classList.add('bg-warning');
                } else {
                    progressEl.classList.add('bg-success');
                }
            }
        };

        var updateFullscreenButton = function() {
            var isFull = !!(document.fullscreenElement || document.webkitFullscreenElement ||
                document.mozFullScreenElement || document.msFullscreenElement);
            if (!fullscreenBtn) {
                return;
            }
            if (isFull) {
                document.body.classList.add('qr-fullscreen');
                fullscreenBtn.textContent = config.exitfullscreenlabel;
                fullscreenBtn.classList.remove('btn-success');
                fullscreenBtn.classList.add('btn-warning');
            } else {
                document.body.classList.remove('qr-fullscreen');
                fullscreenBtn.textContent = config.fullscreenlabel;
                fullscreenBtn.classList.remove('btn-warning');
                fullscreenBtn.classList.add('btn-success');
            }
        };

        var toggleFullscreen = function() {
            var elem = document.documentElement;
            if (!document.fullscreenElement) {
                if (elem.requestFullscreen) {
                    elem.requestFullscreen();
                }
            } else if (document.exitFullscreen) {
                document.exitFullscreen();
            }
        };

        if (fullscreenBtn) {
            fullscreenBtn.addEventListener('click', toggleFullscreen);
        }
        if (pauseBtn) {
            pauseBtn.addEventListener('click', function() {
                isPaused = !isPaused;
                pauseBtn.textContent = isPaused ? config.resumelabel : config.pauselabel;
                pauseBtn.classList.toggle('btn-outline-secondary', !isPaused);
                pauseBtn.classList.toggle('btn-info', isPaused);
                if (!isPaused) {
                    fetchFreshQr(false);
                }
            });
        }
        if (refreshBtn) {
            refreshBtn.addEventListener('click', function() {
                fetchFreshQr(true);
            });
        }

        document.addEventListener('fullscreenchange', updateFullscreenButton);
        document.addEventListener('webkitfullscreenchange', updateFullscreenButton);
        document.addEventListener('keydown', function(e) {
            if (e.key === 'f' || e.key === 'F') {
                e.preventDefault();
                toggleFullscreen();
            }
        });

        setInterval(updateCountdown, 1000);
        setInterval(function() {
            fetchFreshQr(false);
        }, 8000);
        updateCountdown();
    };

    return {
        init: init
    };
});
