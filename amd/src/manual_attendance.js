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
 * Interactive manual attendance controller: search, bulk pill selection, and unsaved counter.
 *
 * @module     mod_qratt/manual_attendance
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([], function() {
    var init = function(config) {
        var searchInput = document.getElementById('student-search-input');
        var rows = document.querySelectorAll('.student-attendance-row');
        var bulkButtons = document.querySelectorAll('.bulk-set-btn');
        var radios = document.querySelectorAll('.attendance-radio');
        var unsavedBadge = document.getElementById('unsaved-changes-badge');
        var initialState = {};

        radios.forEach(function(r) {
            if (r.checked) {
                initialState[r.name] = r.value;
            }
        });

        var updateUnsavedCount = function() {
            if (!unsavedBadge) {
                return;
            }
            var changed = 0;
            Object.keys(initialState).forEach(function(name) {
                var checked = document.querySelector('input[name="' + name + '"]:checked');
                if (checked && checked.value !== initialState[name]) {
                    changed++;
                }
            });
            if (changed > 0) {
                var label = (config && config.unsavedlabel) ? config.unsavedlabel : 'Unsaved changes';
                unsavedBadge.textContent = label + ': ' + changed;
                unsavedBadge.classList.remove('d-none');
            } else {
                unsavedBadge.classList.add('d-none');
            }
        };

        if (searchInput) {
            searchInput.addEventListener('input', function() {
                var q = this.value.trim().toLowerCase();
                rows.forEach(function(row) {
                    var hay = (row.getAttribute('data-search') || '').toLowerCase();
                    row.classList.toggle('d-none', q !== '' && hay.indexOf(q) === -1);
                });
            });
        }

        bulkButtons.forEach(function(btn) {
            btn.addEventListener('click', function() {
                var targetStatus = this.getAttribute('data-status');
                rows.forEach(function(row) {
                    if (row.classList.contains('d-none')) {
                        return;
                    }
                    var input = row.querySelector('input.attendance-radio[value="' + targetStatus + '"]');
                    if (input) {
                        input.checked = true;
                    }
                });
                updateUnsavedCount();
            });
        });

        radios.forEach(function(r) {
            r.addEventListener('change', updateUnsavedCount);
        });
    };

    return {
        init: init
    };
});
