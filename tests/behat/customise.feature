@format @format_cards @format_cards-customise @javascript
Feature: Customise the cards from the course page
  In order to change how the cards look without going to the course settings
  As a teacher
  I need a "Customise cards" form on the course page

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
      | student1 | Student   | 1        | student1@example.com |
    And the following "courses" exist:
      | fullname | shortname | format | numsections | initsections |
      | Course 1 | C1        | cards  | 3           | 1            |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |

  Scenario: A teacher changes the cover style from the button
    Given I am on the "C1" "Course" page logged in as "teacher1"
    And "1" "format_cards > card" should exist
    And ".format-cards-cover-gradient" "css_element" should not exist in the "1" "format_cards > card"
    When I click on "Customise cards" "button"
    And I click on "Covers" "button" in the ".format-cards-tabs" "css_element"
    And I set the field "Cover style" to "Gradient with icon"
    And I click on "Save changes" "button" in the ".modal-dialog" "css_element"
    Then ".format-cards-cover-gradient" "css_element" should exist in the "1" "format_cards > card"
    And ".format-cards-cover-gradient" "css_element" should exist in the "3" "format_cards > card"

  Scenario: A teacher chooses the icon of a section
    Given I am on the "C1" "Course" page logged in as "teacher1"
    When I click on "Customise cards" "button"
    And I click on "Covers" "button" in the ".format-cards-tabs" "css_element"
    And I set the field "Cover style" to "Solid colour with icon"
    And I click on "[data-fc-icon] + button" "css_element"
    And I click on "Places and transport" "button" in the ".format-cards-iconpanel" "css_element"
    And I click on "[data-fc-icon-option='rocket']" "css_element"
    And I click on "Save changes" "button" in the ".modal-dialog" "css_element"
    Then ".fa-rocket" "css_element" should exist in the "1" "format_cards > card"
    And ".fa-rocket" "css_element" should not exist in the "2" "format_cards > card"

  Scenario: An invalid colour is rejected and the form stays open
    Given I am on the "C1" "Course" page logged in as "teacher1"
    When I click on "Customise cards" "button"
    And I click on "Covers" "button" in the ".format-cards-tabs" "css_element"
    And I set the field "Cover colours" to "Custom colour"
    And I set the field "Base colour" to "blue"
    And I click on "Save changes" "button" in the ".modal-dialog" "css_element"
    Then I should see "Enter a colour in hexadecimal format" in the ".modal-dialog" "css_element"
    And "Covers" "button" should exist in the ".format-cards-tabs" "css_element"

  Scenario: The form only shows the fields used by the chosen options
    Given I am on the "C1" "Course" page logged in as "teacher1"
    When I click on "Customise cards" "button"
    And I click on "Covers" "button" in the ".format-cards-tabs" "css_element"
    # The geometric pattern of the site default has no icon, and the base colour is only for the custom palette.
    Then "[data-fc-icon]" "css_element" should not be visible
    And "[name='covercolour']" "css_element" should not be visible
    And I should see "To choose an icon, use a cover style with icon" in the ".modal-dialog" "css_element"
    And "[name^='s'][name$='_colour']" "css_element" should be visible
    And I set the field "Cover style" to "Gradient with icon"
    And "[data-fc-icon]" "css_element" should be visible
    And I should not see "To choose an icon, use a cover style with icon" in the ".modal-dialog" "css_element"
    And I set the field "Cover colours" to "Custom colour"
    And "[name='covercolour']" "css_element" should be visible
    And I set the field "Cover style" to "Section number"
    And "[data-fc-icon]" "css_element" should not be visible
    And I click on "Content" "button" in the ".format-cards-tabs" "css_element"
    And I set the field "Section progress" to "Hidden"
    And "[name='progressformat']" "css_element" should not be visible
    And I set the field "Section progress" to "Shown"
    And "[name='progressformat']" "css_element" should be visible
    And I click on "Layout" "button" in the ".format-cards-tabs" "css_element"
    And I set the field "Section navigation" to "Bottom only"
    And "[name='sectionnavigationhome']" "css_element" should not be visible
    And I set the field "Section navigation" to "Top only"
    And "[name='sectionnavigationhome']" "css_element" should be visible

  Scenario: A teacher opens the form from the course menu
    Given I am on the "C1" "Course" page logged in as "teacher1"
    When I navigate to "Customise cards" in current page administration
    Then I should see "Customise cards" in the ".modal-title" "css_element"
    And I should see "Preview" in the ".modal-dialog" "css_element"

  Scenario: A student cannot customise the cards
    Given I am on the "C1" "Course" page logged in as "student1"
    Then "Customise cards" "button" should not exist
    And "1" "format_cards > card" should exist
