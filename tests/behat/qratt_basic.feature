@mod @mod_qratt
Feature: Manage QR Attendance meetings and view reports
  In order to track classroom attendance
  As a teacher
  I need to create meetings, record manual attendance, and view reports

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | One      | teacher1@example.com |
      | student1 | Student   | One      | student1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "activities" exist:
      | activity | name          | course | idnumber |
      | qratt    | Attendance Q1 | C1     | qratt1   |

  Scenario: Teacher adds a meeting and views attendance reports
    Given I am on the "Attendance Q1" "qratt activity" page logged in as teacher1
    When I follow "Add meeting"
    And I set the following fields to these values:
      | Meeting number | 1               |
      | Meeting topic  | Intro Session   |
      | Location       | Room 101        |
    And I press "Add meeting"
    Then I should see "Intro Session"
    And I should see "Room 101"
    And I should see "0 / 1"
