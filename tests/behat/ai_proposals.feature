@mod @mod_cdassessment360 @javascript
Feature: Review an AI proposal privately against fictional evidence
  Scenario: A teacher edits a proposed level while keeping the model suggestion and quote
    Given the following config values are set as admin:
      | enableai | 1 | mod_cdassessment360 |
    And the following "courses" exist:
      | fullname | shortname |
      | Synthetic bridge course | bridge |
    And the following "users" exist:
      | username | firstname | lastname |
      | reviewer | Chris | Teacher |
      | learner | Sam | Student |
    And the following "course enrolments" exist:
      | user | course | role |
      | reviewer | bridge | editingteacher |
      | learner | bridge | student |
    And the following "activities" exist:
      | activity | course | name | enableai |
      | cdassessment360 | bridge | Bridge trial | 1 |
    And a fictional AI proposal exists in "Bridge trial" for "reviewer"
    When I am on the "Bridge trial" "cdassessment360 activity" page logged in as "reviewer"
    And I follow "AI proposals"
    Then I should see "120 grams" in the "blockquote" "css_element"
    And I should see "Supported" in the ".ai-suggestion" "css_element"
    When I set the field "Edited level" to "Partial"
    And I press "Save edited level"
    Then I should see "Teacher decision"
    And I should see "Partial"
    And I should see "Supported" in the ".ai-suggestion" "css_element"
    And I should not see "Discard proposal"
    When I click on ".ai-comparison summary" "css_element"
    Then I should see "Measurement" in the "th[scope='row']" "css_element"
    And I should see "1.00" in the "table.generaltable" "css_element"
    When I am on the "Bridge trial" "cdassessment360 activity" page logged in as "learner"
    Then I should not see "AI proposals"
