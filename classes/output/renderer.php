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
 * Plugin renderer for mod_qratt.
 *
 * @package    mod_qratt
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_qratt\output;

defined('MOODLE_INTERNAL') || die();

use plugin_renderer_base;

/**
 * Renderer class for QR Attendance Mustache templates.
 */
class renderer extends plugin_renderer_base {

    /**
     * Render the classroom QR code display page.
     *
     * @param qr_display_page $page Renderable page.
     * @return string Rendered HTML.
     */
    public function render_qr_display_page(qr_display_page $page): string {
        return $this->render_from_template('mod_qratt/qr_display', $page->export_for_template($this));
    }

    /**
     * Render the student overview page.
     *
     * @param student_overview_page $page Renderable page.
     * @return string Rendered HTML.
     */
    public function render_student_overview_page(student_overview_page $page): string {
        return $this->render_from_template('mod_qratt/student_overview', $page->export_for_template($this));
    }

    /**
     * Render the manual attendance page.
     *
     * @param manual_attendance_page $page Renderable page.
     * @return string Rendered HTML.
     */
    public function render_manual_attendance_page(manual_attendance_page $page): string {
        return $this->render_from_template('mod_qratt/manual_attendance', $page->export_for_template($this));
    }
}
