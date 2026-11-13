@editor @editor_tiny
Feature: Required TinyMCE editors are identified to assistive technology
  In order to know which fields I must fill in
  As a screen reader user
  I need a required editor to be announced as required

  @javascript
  Scenario: Only a required editor is announced as required
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And I log in as "admin"
    When I add a "page" activity to course "Course 1" section "1"
    Then the "aria-required" attribute of "Page content" "field" should contain "true"
    And the "Page content" TinyMCE editor label should contain "Page content. Required."
    And the "aria-required" attribute of "Description" "field" should not be set
    And the "Description" TinyMCE editor label should not contain "Required"
