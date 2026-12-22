@format @format_cards @format_cards-animations @javascript
Feature: Animations of the cards
  In order to have a modern course page without distracting anyone who does not want it
  As a teacher
  I need to choose the animation level of the cards

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname | format | numsections | initsections | animations |
      | None     | C1        | cards  | 2           | 1            | 1          |
      | Subtle   | C2        | cards  | 2           | 1            | 2          |
      | Full     | C3        | cards  | 2           | 1            | 3          |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | teacher1 | C2     | editingteacher |
      | teacher1 | C3     | editingteacher |

  Scenario: Without animations nothing is added to the page
    When I am on the "C1" "Course" page logged in as "teacher1"
    Then ".format-cards-animated" "css_element" should not exist
    And "1" "format_cards > card" should exist

  Scenario: Subtle animations only add the hover effects
    When I am on the "C2" "Course" page logged in as "teacher1"
    Then ".format-cards-animated-subtle" "css_element" should exist
    And ".format-cards-entrance" "css_element" should not exist
    And "body.format-cards-animated-page" "css_element" should exist

  Scenario: Full animations make the cards enter and keep them visible
    When I am on the "C3" "Course" page logged in as "teacher1"
    Then ".format-cards-animated-full.format-cards-entrance" "css_element" should exist
    And ".format-cards-visible" "css_element" should exist in the "1" "format_cards > card"
    And I should see "Section 1" in the "1" "format_cards > card"

  Scenario: Opening a card with full animations still goes to the section
    Given I am on the "C3" "Course" page logged in as "teacher1"
    When I click on "Section 2" "link" in the "2" "format_cards > card"
    # The card grows for 220 ms before following the link.
    And I wait "1" seconds
    Then the url should match "/course/section\.php"
