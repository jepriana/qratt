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
 * Bulk meetings generator form for mod_qratt.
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
 * Form to bulk-create multiple recurring meetings.
 */
class bulk_meetings_form extends \moodleform {

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $qratt = $this->_customdata['qratt'];
        $nextnumber = (int)($this->_customdata['nextnumber'] ?? 1);

        $mform->addElement('header', 'bulkheader', get_string('bulkaddmeetings', 'qratt'));

        $mform->addElement('text', 'startnumber', get_string('startmeetingnumber', 'qratt'), ['size' => 6]);
        $mform->setType('startnumber', PARAM_INT);
        $mform->setDefault('startnumber', $nextnumber);
        $mform->addRule('startnumber', null, 'required', null, 'client');
        $mform->addRule('startnumber', null, 'numeric', null, 'client');

        $mform->addElement('text', 'meetingcount', get_string('numberofmeetings', 'qratt'), ['size' => 6]);
        $mform->setType('meetingcount', PARAM_INT);
        $mform->setDefault('meetingcount', 16);
        $mform->addRule('meetingcount', null, 'required', null, 'client');
        $mform->addRule('meetingcount', null, 'numeric', null, 'client');

        $mform->addElement('text', 'topicprefix', get_string('topicprefix', 'qratt'), ['size' => 40]);
        $mform->setType('topicprefix', PARAM_TEXT);
        $mform->setDefault('topicprefix', get_string('meeting', 'qratt'));
        $mform->addRule('topicprefix', null, 'required', null, 'client');

        $mform->addElement('date_time_selector', 'startdate', get_string('firstmeetingdate', 'qratt'));

        $intervaloptions = [
            1 => get_string('intervaldaily', 'qratt'),
            7 => get_string('intervalweekly', 'qratt'),
            14 => get_string('intervalbiweekly', 'qratt'),
        ];
        $mform->addElement('select', 'intervaldays', get_string('meetinginterval', 'qratt'), $intervaloptions);
        $mform->setDefault('intervaldays', 7);

        $mform->addElement('text', 'location', get_string('location', 'qratt'), ['size' => 60]);
        $mform->setType('location', PARAM_TEXT);
        if (!empty($qratt->room)) {
            $mform->setDefault('location', $qratt->room);
        }

        $mform->addElement('duration', 'activeduration', get_string('activeduration', 'qratt'),
            ['defaultunit' => MINSECS, 'optional' => false]);
        $mform->setDefault('activeduration', 1800);

        $context = \context_course::instance($qratt->course);
        $namefields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
        $teachers = get_enrolled_users($context, 'mod/qratt:manage', 0, 'u.id, ' . $namefields, 'u.lastname, u.firstname');
        $teacheroptions = [0 => get_string('selectteacher', 'qratt')];
        foreach ($teachers as $teacher) {
            $teacheroptions[$teacher->id] = fullname($teacher);
        }
        $mform->addElement('select', 'teacherid', get_string('meetingteacher', 'qratt'), $teacheroptions);

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        $mform->addElement('hidden', 'action', 'bulkadd');
        $mform->setType('action', PARAM_ALPHA);

        $this->add_action_buttons(true, get_string('bulkaddmeetings', 'qratt'));
    }

    /**
     * Validate bulk meeting inputs.
     *
     * @param array $data Form data.
     * @param array $files Uploaded files.
     * @return array Validation errors.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        if ((int)$data['startnumber'] < 1) {
            $errors['startnumber'] = get_string('error:invalidmeetingnumber', 'qratt');
        }
        if ((int)$data['meetingcount'] < 1 || (int)$data['meetingcount'] > 100) {
            $errors['meetingcount'] = get_string('error:invalidmeetingcount', 'qratt');
        }

        return $errors;
    }
}
