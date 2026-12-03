@mod @mod_cdassessment360 @javascript
Feature: Close a teacher assessment against a versioned rubric
  Background:
    Given the following "courses" exist:
      | fullname | shortname | category |
      | Assessment course | assess | 0 |
    And the following "users" exist:
      | username | firstname | lastname |
      | instructor | Ana | Teacher |
      | learner | Alex | Student |
      | peer | Bea | Student |
    And the following "course enrolments" exist:
      | user | course | role |
      | instructor | assess | editingteacher |
      | learner | assess | student |
      | peer | assess | student |
    And the following "activities" exist:
      | activity | course | name |
      | cdassessment360 | assess | Oral presentation |

  Scenario: A teacher closes an assessment and a student sees the restricted landing page
    Given I am on the "Oral presentation" "cdassessment360 activity" page logged in as "instructor"
    When I click on "summary" "css_element"
    And I set the following fields to these values:
      | names[0] | Argument |
      | levels0[0] | Missing |
      | levels0[1] | Partial |
      | levels0[2] | Supported |
    And I press "Publish rubric version"
    Then I should see "Rubric version 1"
    When I set the field "Choose a student" to "Alex Student"
    And I press "Open assessment"
    And I set the field "Argument" to "Supported"
    And I press "Close teacher assessment"
    Then I should see "Assessments awaiting publication: 1"
    And I should see "Closed assessments"
    And I should see "Supported" in the "dl" "css_element"
    When I am on the "Oral presentation" "cdassessment360 activity" page logged in as "learner"
    Then I should see "Self-assessment"
    And I should not see "Closed assessments"
    And I should not see "Published teacher assessment"
    When I set the field "Argument" to "Partial"
    And I press "Save draft"
    Then I should see "Draft saved."
    And the field "Argument" matches value "Partial"
    When I press "Submit self-assessment"
    Then I should see "Self-assessment submitted"
    And I should not see "Published teacher assessment"
    When I am on the "Oral presentation" "cdassessment360 activity" page logged in as "instructor"
    And I set the field "Choose a student" to "Alex Student"
    And I press "Open assessment"
    And I follow "Compare perspectives"
    Then I should see "Gap of 1.00 levels. Discuss the descriptors" in the "table.generaltable" "css_element"
    When I follow "Back to the activity"
    And I press "Publish teacher assessment"
    When I am on the "Oral presentation" "cdassessment360 activity" page logged in as "learner"
    Then I should see "Published teacher assessment"
    And I should see "Self-assessment submitted"
    When I follow "Compare perspectives"
    Then I should see "Rubric version 1" in the "table caption" "css_element"
    And I should see "Argument" in the "th[scope='row']" "css_element"
    And I should see "Gap of 1.00 levels. Find an example" in the "table.generaltable" "css_element"
    And I should see "Pending" in the "table.generaltable" "css_element"
    When I set the focus on the "Back to the activity" "link"
    And I press the tab key
    Then the focused element is "table.generaltable summary" "css_element"
    When I press the enter key
    Then I should see "Missing" in the "table.generaltable details" "css_element"
    And I check the comparison with the configured screen reader

    When I am on the "Oral presentation" "cdassessment360 activity" page logged in as "instructor"
    And I set the field "Choose a student" to "Alex Student"
    And I press "Open assessment"
    Then I should see "Teacher grade: 100.00 / 100"
    And I should see "Gradebook column: Oral presentation"
    And I follow "Grades awaiting issue in this round: 1"
    Then I should see "Gradebook column: Oral presentation"
    And I capture the "grade-preview" pilot screen
    When I press "Send grade to the gradebook"
    Then I should see "Grade sent to the gradebook."
    When I press "Open next round"
    Then I should see "Rubric version 1 · Round 2"
    When I am on the "Oral presentation" "cdassessment360 activity" page logged in as "learner"
    Then I should see "Rubric version 1 · Round 1"
    And I should see "Rubric version 1 · Round 2"
    And I should see "Save draft"

  Scenario: Team members review an individual contribution and receive an anonymous published result
    Given the following "groups" exist:
      | name | course | idnumber |
      | Team A | assess | team-a |
    And the following "group members" exist:
      | user | group |
      | learner | team-a |
      | peer | team-a |
    And I am on the "Oral presentation" "cdassessment360 activity" page logged in as "instructor"
    When I click on "summary" "css_element"
    And I set the following fields to these values:
      | names[0] | Argument |
      | levels0[0] | Missing |
      | levels0[1] | Partial |
      | levels0[2] | Supported |
    And I press "Publish rubric version"
    And I follow "Peer allocations"
    And I set the field "Student reviewing" to "Alex Student"
    And I set the field "Student assessed" to "Bea Student"
    And I set the field "Peer assessment focus" to "Individual contribution to the team"
    And I set the field "Reviewed work excerpt" to "Both samples cooled by six degrees."
    And I press "Assign peer review"
    Then I should see "Peer review assigned."
    When I am on the "Oral presentation" "cdassessment360 activity" page logged in as "learner"
    And I follow "Peer allocations"
    Then I should see "Bea Student" in the ".peer-recipients" "css_element"
    When I am on the "Oral presentation" "cdassessment360 activity" page logged in as "peer"
    And I follow "Peer allocations"
    Then I should see "You have no peer allocations in this round."
    And I should not see "Both samples cooled by six degrees."
    And I should not see "Alex Student"
    When I am on the "Oral presentation" "cdassessment360 activity" page logged in as "learner"
    And I follow "Review the assigned work"
    Then I should see "Both samples cooled by six degrees."
    And I capture the "review-excerpt" pilot screen
    And I set the field "Argument" to "Partial"
    And I press "Submit peer assessment"
    Then I should see "Peer assessment submitted"
    When I am on the "Oral presentation" "cdassessment360 activity" page logged in as "peer"
    And I follow "Peer allocations"
    Then I should not see "Peer assessments received"
    When I am on the "Oral presentation" "cdassessment360 activity" page logged in as "instructor"
    And I follow "Peer allocations"
    And I follow "Review details"
    And I set the field "Moderation reason" to "Insufficient evidence for the selected levels"
    And I press "Return for revision"
    Then I should see "Peer assessment returned"
    When I am on the "Oral presentation" "cdassessment360 activity" page logged in as "learner"
    And I follow "Peer allocations"
    And I follow "Bea Student"
    And I set the field "Argument" to "Supported"
    And I press "Submit peer assessment"
    Then I should see "Partial"
    When I am on the "Oral presentation" "cdassessment360 activity" page logged in as "instructor"
    And I follow "Peer allocations"
    And I follow "Review details"
    And I press "Publish peer assessment"
    Then I should see "Peer assessment published"
    When I am on the "Oral presentation" "cdassessment360 activity" page logged in as "peer"
    And I follow "Peer allocations"
    Then I should see "Individual contribution to the team" in the ".peer-received" "css_element"
    And I should see "Supported" in the ".peer-received" "css_element"
    And I should not see "Alex Student"
    And I should not see "Partial"

  @_file_upload
  Scenario: Direct downloads enforce publication and team membership without exposing the original file metadata
    Given the following "groups" exist:
      | name | course | idnumber |
      | Blue | assess | blue |
      | Gold | assess | gold |
    And the following "group members" exist:
      | user | group |
      | learner | blue |
      | peer | gold |
    And I am on the "Oral presentation" "cdassessment360 activity" page logged in as "instructor"
    When I click on "summary" "css_element"
    And I set the following fields to these values:
      | names[0] | Design |
      | levels0[0] | Unclear |
      | levels0[1] | Partial |
      | levels0[2] | Clear |
    And I press "Publish rubric version"
    And I follow "Team products"
    And I set the field "Group" to "Blue"
    And I set the field "Design" to "Clear"
    And I upload "mod/cdassessment360/tests/fixtures/Reviewer-Synthetic.txt" file to "Reviewed evidence (.txt)" filemanager
    And I set the field "I have checked the text and removed names and other identifying details." to "1"
    And I press "Assess team product"
    Then I should see "Clear"
    And I remember the team evidence link
    And the team evidence request returns "200"
    When I am on the "Oral presentation" "cdassessment360 activity" page logged in as "learner"
    Then the team evidence request returns "404"
    When I am on the "Oral presentation" "cdassessment360 activity" page logged in as "instructor"
    And I follow "Team products"
    And I press "Publish team result"
    When I am on the "Oral presentation" "cdassessment360 activity" page logged in as "learner"
    And I follow "Team products"
    Then I should see "Team result published"
    And the team evidence request returns "200"
    When I am on the "Oral presentation" "cdassessment360 activity" page logged in as "peer"
    And I follow "Team products"
    Then I should see "There are no team products to display."
    And the team evidence request returns "404"

  Scenario: A teacher links the assessment to the assignment that collects the work
    Given the following "activities" exist:
      | activity | course | name        |
      | assign   | assess | Field notes |
    And I am on the "Oral presentation" "cdassessment360 activity editing" page logged in as "instructor"
    When I set the field "Linked assignment" to "Field notes"
    And I press "Save and display"
    Then I should see "Assessment workspace"
    And I capture the assessment workspace
    And the workspace fits a phone screen
    When I am on the "Oral presentation" "cdassessment360 activity" page logged in as "learner"
    And I follow "Linked assignment · Field notes"
    Then I should see "Field notes"

  Scenario: The activity chooser loads the assessment icon
    Given I log in as "instructor"
    And I am on "Assessment course" course homepage with editing mode on
    When I click on "Add an activity or resource" "button" in the "New section" "section"
    Then I should see "CD Assessment 360 AI" in the ".modal-body" "css_element"
    And the assessment icon loads in the activity chooser
