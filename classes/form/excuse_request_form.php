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
 * Student Sick / Excused leave request form for mod_qratt.
 *
 * @package    mod_qratt
 * @copyright  2025 QR Attendance Team (I Wayan Jepriana)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_qratt\form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * Form allowing a student to submit a Sick or Excused leave request with optional supporting attachment.
 */
class excuse_request_form extends \moodleform {

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $meetings = $this->_customdata['meetings'] ?? [];

        $mform->addElement('header', 'excuseheader', get_string('submitexcuserequest', 'mod_qratt'));

        $meetingoptions = [];
        foreach ($meetings as $meeting) {
            $meetingoptions[$meeting->id] = get_string('meeting', 'mod_qratt') . ' ' .
                (int)$meeting->meetingnumber . ': ' . format_string($meeting->topic) .
                ' (' . userdate($meeting->meetingdate, get_string('strftimedatefullshort')) . ')';
        }
        $mform->addElement('select', 'meetingid', get_string('selectmeeting', 'mod_qratt'), $meetingoptions);
        $mform->addRule('meetingid', null, 'required', null, 'client');

        $statusoptions = [
            QRATT_STATUS_SICK => get_string('sick', 'mod_qratt'),
            QRATT_STATUS_EXCUSED => get_string('excused', 'mod_qratt'),
        ];
        $mform->addElement('select', 'requestedstatus', get_string('excuserequesttype', 'mod_qratt'), $statusoptions);
        $mform->addRule('requestedstatus', null, 'required', null, 'client');

        $mform->addElement('textarea', 'reason', get_string('excusereason', 'mod_qratt'), ['rows' => 4, 'cols' => 60]);
        $mform->setType('reason', PARAM_TEXT);
        $mform->addRule('reason', null, 'required', null, 'client');

        $mform->addElement(
            'filemanager',
            'attachment',
            get_string('excuseattachment', 'mod_qratt'),
            null,
            [
                'subdirs' => 0,
                'maxfiles' => 1,
                'accepted_types' => ['.pdf', '.jpg', '.jpeg', '.png'],
            ]
        );

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        $this->add_action_buttons(true, get_string('submitexcuserequest', 'mod_qratt'));
    }
}
