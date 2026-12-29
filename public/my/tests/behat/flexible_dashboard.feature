@core @core_my
Feature: Arrange dashboard blocks in a responsive grid
  In order to make my dashboard useful at different sizes
  As a user
  I need to move, resize, add and remove dashboard blocks

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | 1        | student1@example.com |
      | student2 | Student   | 2        | student2@example.com |
    And I log in as "student1"

  @javascript
  Scenario: The dashboard has no block drawer
    When I turn editing mode on
    Then "Open block drawer" "button" should not exist

  @javascript
  Scenario: Move a block with its directional controls
    Given I turn editing mode on
    When I click on "Move Course overview block" "button" in the "Course overview" "block"
    And I click on "Down" "button" in the "Course overview" "block"
    And I click on "Move Course overview block" "button" in the "Course overview" "block"
    Then I should see "Item moved to row"

  @javascript
  Scenario: The resize handle shows its directional controls around it
    Given I turn editing mode on
    When I click on "Resize block" "button" in the "Course overview" "block"
    Then "Up" "button" should exist in the "Course overview" "block"
    And the resize directional controls are centred on the active resize handle

  @javascript
  Scenario: The directional controls keep their sides in a right-to-left language
    Given the following "language customisations" exist:
      | component       | stringid      | value |
      | core_langconfig | thisdirection | rtl   |
    And I reload the page
    And I turn editing mode on
    When I click on "Resize block" "button" in the "Course overview" "block"
    Then ".dir-rtl" "css_element" should exist
    And the resize directional controls are centred on the active resize handle

  @javascript
  Scenario: Resize a block with the keyboard
    Given I turn editing mode on
    And I click on "Resize block" "button" in the "Course overview" "block"
    When I press the down key
    And I press the enter key
    Then I should see "Item resized to"

  @javascript
  Scenario: Add a block from above the grid
    Given I turn editing mode on
    When I click on "Add a block" "link" in the "[data-region='add-block-button']" "css_element"
    And I click on "Online users" "link" in the "Add a block" "dialogue"
    Then "Online users" "block" should exist

  @javascript
  Scenario: Delete a block through its actions menu
    Given I turn editing mode on
    When I open the action menu in "Timeline" "block"
    And I choose "Delete Timeline block" in the open action menu
    And I click on "Delete" "button" in the "Delete block?" "dialogue"
    Then "Timeline" "block" should not exist

  @javascript
  Scenario: Drag the move handle to move a block
    Given I turn editing mode on
    When I drag ".core-my-dashboard-tile[data-block='myoverview'] .core-my-dashboard-handle--move" "css_element" and I drop it in ".core-my-dashboard-tile[data-block='myoverview'] .core-my-dashboard-tile__content" "css_element"
    Then I should see "Item moved to row"

  @javascript
  Scenario: Drag the resize handle to resize a block
    Given I turn editing mode on
    And I hover ".core-my-dashboard-tile[data-block='myoverview'] .core-my-dashboard-handle--resize" "css_element"
    When I drag ".core-my-dashboard-tile[data-block='myoverview'] .core-my-dashboard-handle--resize" "css_element" and I drop it in ".core-my-dashboard-tile[data-block='myoverview'] .core-my-dashboard-tile__content" "css_element"
    Then I should see "Item resized to"

  @javascript
  Scenario: Move a block into an adjacent free column
    When I turn editing mode on
    And I change viewport size to "2600x1000"
    Then "[data-columns='6']" "css_element" should exist
    And dragging the "recentlyaccesseditems" dashboard block into an adjacent free column persists

  @javascript
  Scenario: Resize follows the pointer and previews its snap target
    When I turn editing mode on
    And I change viewport size to "2600x1000"
    Then "[data-columns='6']" "css_element" should exist
    And keyboard activation of the "Calendar" block resize handle shows its directional controls
    And a pointer resize of the "Calendar" block follows the pointer before snapping to a grid cell
    # Course overview spans three columns; Calendar is already at the minimum width.
    And a pointer resize shrinking the "Course overview" block shows the cells it still occupies

  @javascript
  Scenario: Bumped blocks ease into their new grid position
    When I turn editing mode on
    And I change viewport size to "2600x1000"
    Then "[data-columns='6']" "css_element" should exist
    # Course overview has room to grow before it reaches the Calendar column.
    And blocks bumped by a pointer resize of the "Course overview" block ease into their new grid position

  @javascript
  Scenario: Growing a block into a row neighbour pushes it sideways, not to the row start
    When I turn editing mode on
    And I change viewport size to "2600x1000"
    Then "[data-columns='6']" "css_element" should exist
    # The default layout fills the row: shrink Calendar by a column to leave one free at its end.
    And I click on "Resize block" "button" in the "Calendar" "block"
    And I click on "Left" "button" in the "Calendar" "block"
    And I click on "Resize block" "button" in the "Calendar" "block"
    And resizing the "Course overview" block "right" pushes the "Calendar" block the same way

  @javascript
  Scenario: Growing a block into a column neighbour pushes it downwards, not to the grid start
    When I turn editing mode on
    And I change viewport size to "2600x1000"
    Then "[data-columns='6']" "css_element" should exist
    And resizing the "Calendar" block "down" pushes the "Recently accessed items" block the same way

  @javascript
  Scenario: Calendar renders compactly in its narrow default column
    When I turn editing mode on
    And I change viewport size to "2600x1000"
    Then "[data-columns='6']" "css_element" should exist
    And the Calendar block renders compact day cells

  @javascript
  Scenario Outline: The grid reflows to fewer columns as the screen narrows
    Given I turn editing mode on
    And I change viewport size to "2600x1000"
    When I change viewport size to "<viewport>"
    Then "[data-columns='<columns>']" "css_element" should exist

    Examples:
      | viewport  | columns |
      | 2600x1000 | 6       |
      | 1400x1000 | 4       |
      | 900x1000  | 2       |
      | 600x900   | 1       |

  @javascript
  Scenario Outline: The column count follows the grid region's own width, not the viewport's
    Given I turn editing mode on
    And I change viewport size to "2600x1000"
    When I constrain the dashboard grid region to <width> pixels wide
    Then the viewport should be at least 2600 pixels wide
    And "[data-columns='<columns>']" "css_element" should exist

    Examples:
      | width | columns |
      | 1000  | 4       |
      | 800   | 2       |
      | 500   | 1       |

  @javascript @accessibility
  Scenario: The add block modal is accessible while open
    Given I turn editing mode on
    When I click on "Add a block" "link" in the "[data-region='add-block-button']" "css_element"
    Then "Add a block" "dialogue" should exist
    And the page should meet accessibility standards
    # The modal is core's own (core/modal_cancel); unlike a native dialog it does not take the rest
    # of the page out of axe's view, and some blocks' own content (the calendar's month heading, for
    # one) does not follow the best-practice heading order, so that extra check is scoped to it.
    And the "Add a block" "dialogue" should meet accessibility standards with "best-practice" extra tests

  @javascript @accessibility
  Scenario: The delete block confirmation is accessible while open
    Given I turn editing mode on
    When I open the action menu in "Course overview" "block"
    And I choose "Delete Course overview block" in the open action menu
    Then "Delete block?" "dialogue" should exist
    And the page should meet accessibility standards
    # The delete confirmation is core's own modal too, so the extra check is scoped the same way.
    And the "Delete block?" "dialogue" should meet accessibility standards with "best-practice" extra tests

  @javascript
  Scenario: Script in a trusted Text block runs on the dashboard, as it did on the classic dashboard
    # A user's own dashboard is private to them, so the Text block allows script there (see
    # block_html::content_is_trusted()); the grid must run it even though it injects block content.
    Given the dashboard of "student2" has a text block "Script block" containing "<p id='script-target'>before</p><script>document.getElementById('script-target').textContent = 'after';</script>"
    And I log out
    When I log in as "student2"
    Then I should see "after" in the "Script block" "block"
    And I should not see "before" in the "Script block" "block"

  @javascript
  Scenario: A block title is shown as the block formats it
    Given the dashboard of "student2" has a text block "Tom & Jerry" containing "<p>Cartoons</p>"
    And I log out
    When I log in as "student2"
    Then I should see "Tom & Jerry" in the ".core-my-dashboard-tile[data-block='html'] .core-my-dashboard-tile__title" "css_element"
    And I should not see "&amp;" in the ".core-my-dashboard-tile[data-block='html'] .core-my-dashboard-tile__title" "css_element"
    And "Tom & Jerry" "block" should exist

  @javascript @accessibility
  Scenario: Long plain text in a block can be scrolled with the keyboard
    # The content scrolls inside its tile and holds nothing focusable, so the scrolling element
    # itself takes keyboard focus.
    Given the dashboard of "student2" has a text block "Long text" with long plain text
    And I log out
    When I log in as "student2"
    Then ".core-my-dashboard-tile[data-block='html'] .core-my-dashboard-tile__content[tabindex='0']" "css_element" should exist
    And the page should meet accessibility standards

  @javascript
  Scenario: Each block keeps its standard actions menu
    Given I log out
    And I log in as "admin"
    And I turn editing mode on
    # The menu is the block's own, as on every other page. Only Move is left out: the grid's
    # handle repositions a tile directly, and the classic region picker has no regions here.
    When I open the action menu in "Course overview" "block"
    Then I should see "Configure Course overview block" in the "Course overview" "block"
    And I should see "Hide Course overview block" in the "Course overview" "block"
    And I should see "Manage permissions" in the "Course overview" "block"
    And I should see "Check permissions" in the "Course overview" "block"
    And I should see "Delete Course overview block" in the "Course overview" "block"
    And "Move Course overview block" "link" should not exist

  @javascript
  Scenario: A block's actions menu is not covered by the tile beneath it
    Given I log out
    And I log in as "admin"
    And I turn editing mode on
    And I open the action menu in "Course overview" "block"
    # A covered item fails this step.
    When I choose "Check permissions" in the open action menu
    Then I should see "Check permissions in"

  @javascript
  Scenario: A block with its own form is added without the position fields
    # A block with fields of its own, like Text, is added through its own form, from the standard
    # "Add a block" modal, exactly as on every other page - but with the where-this-block-appears
    # fields hidden, since the grid owns its position here.
    Given I turn editing mode on
    When I click on "Add a block" "link" in the "[data-region='add-block-button']" "css_element"
    And I click on "Text..." "link" in the "Add a block" "dialogue"
    Then "Add Text block" "dialogue" should exist
    And "Default region" "field" should not exist in the "Add Text block" "dialogue"
    And "Region" "field" should not exist in the "Add Text block" "dialogue"

  @javascript
  Scenario: A block added through its own form shows what was entered
    Given I turn editing mode on
    And I click on "Add a block" "link" in the "[data-region='add-block-button']" "css_element"
    And I click on "Text..." "link" in the "Add a block" "dialogue"
    When I set the following fields in the "Add Text block" "dialogue" to these values:
      | Text block title | Notes            |
      | Content          | Things to follow |
    And I click on "Save changes" "button" in the "Add Text block" "dialogue"
    Then I should see "Things to follow" in the "Notes" "block"

  @javascript
  Scenario: Configuring a block on the dashboard leaves out the position fields
    Given the dashboard of "student2" has a text block "Notes" containing "<p>Things to follow</p>"
    And I log out
    And I log in as "student2"
    And I turn editing mode on
    When I open the action menu in "Notes" "block"
    And I choose "Configure Notes block" in the open action menu
    Then "Configure Notes block" "dialogue" should exist
    And "Region" "field" should not exist in the "Configure Notes block" "dialogue"

  @javascript
  Scenario: A block hidden through its standard menu keeps its place in the grid
    Given I turn editing mode on
    When I open the action menu in "Timeline" "block"
    And I choose "Hide Timeline block" in the open action menu
    And I open the action menu in "Timeline" "block"
    Then ".core-my-dashboard-tile--hidden[data-block='timeline']" "css_element" should exist
    And I should see "Show Timeline block" in the "Timeline" "block"

  @javascript
  Scenario: A hidden block is not shown outside Edit mode
    Given I turn editing mode on
    And I open the action menu in "Timeline" "block"
    And I choose "Hide Timeline block" in the open action menu
    When I turn editing mode off
    Then "Timeline" "block" should not exist
    And "Course overview" "block" should exist
    And "Calendar" "block" should exist
