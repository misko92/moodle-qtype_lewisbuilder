@qtype @qtype_lewisbuilder @javascript
Feature: Drawing a Lewis structure
  In order to show what I know about bonding
  As a student
  I need to build a Lewis structure from atoms, bonds and lone pairs

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | student  | Sam       | Student  |
      | teacher  | Terry     | Teacher  |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user    | course | role           |
      | student | C1     | student        |
      | teacher | C1     | editingteacher |
    And the following "question categories" exist:
      | contextlevel | reference | name           |
      | Course       | C1        | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype        | name  | template |
      | Test questions   | lewisbuilder | Water | water    |
      | Test questions   | lewisbuilder | Build | build    |
      | Test questions   | lewisbuilder | Name  | name     |
    And the following "activities" exist:
      | activity | name   | course | idnumber |
      | quiz     | Quiz 1 | C1     | quiz1    |
    And quiz "Quiz 1" contains the following questions:
      | question | page |
      | Water    | 1    |

  Scenario: A student draws water, and the drawing is still there after leaving the page
    Given I am on the "Quiz 1" "quiz activity" page logged in as "student"
    And I press "Attempt quiz"
    And I should not see "tap an element, then tap the board"
    And I click on "How to build a structure" "text"
    And I should see "tap an element, then tap the board"
    And I should not see "Charge of an ion"
    When I click on "//button[@data-tool='atom:O']" "xpath_element"
    And I click on "//*[@data-region='board']/*[name()='svg']" "xpath_element"
    And I press "Lone pair"
    And I click on "//*[name()='g'][starts-with(@aria-label, 'O atom')]" "xpath_element"
    And I click on "//*[name()='g'][starts-with(@aria-label, 'O atom')]" "xpath_element"
    Then I should see "4" in the "[data-region=count]" "css_element"
    And I press "Undo"
    And I should see "2" in the "[data-region=count]" "css_element"
    And I press "Finish attempt ..."
    And I should see "Answer saved"
    And I press "Return to attempt"
    And I should see "2" in the "[data-region=count]" "css_element"
    And "//*[name()='g'][starts-with(@aria-label, 'O atom, lone pairs: 1')]" "xpath_element" should exist
    And I press "Finish attempt ..."
    And I press "Submit all and finish"
    And I click on "Submit all and finish" "button" in the "Submit all your answers and finish?" "dialogue"
    And I should see "H2O has this many H atoms: 2. Your drawing has 0."
    And I should see "A correct structure:"

  Scenario: A student builds the structure of an organic compound by tapping carbon atoms
    Given the following "activities" exist:
      | activity | name   | course | idnumber |
      | quiz     | Quiz 2 | C1     | quiz2    |
    And quiz "Quiz 2" contains the following questions:
      | question | page |
      | Build    | 1    |
    And I am on the "Quiz 2" "quiz activity" page logged in as "student"
    And I press "Attempt quiz"
    When I click on "//*[@data-region='board']/*[name()='svg']" "xpath_element"
    And I click on "//*[name()='g'][1]" "xpath_element" in the "[data-region=board]" "css_element"
    And I click on "//*[name()='g'][1]" "xpath_element" in the "[data-region=board]" "css_element"
    And I click on "//*[name()='g'][1]" "xpath_element" in the "[data-region=board]" "css_element"
    And I click on "//*[name()='g'][2]" "xpath_element" in the "[data-region=board]" "css_element"
    Then "//*[name()='g'][5]" "xpath_element" should exist in the "[data-region=board]" "css_element"
    And I press "Finish attempt ..."
    And I press "Submit all and finish"
    And I click on "Submit all and finish" "button" in the "Submit all your answers and finish?" "dialogue"
    And I should see "check which bonds are single, double or triple"
    And I should see "The structure you built is 2-methylbutane."

  Scenario: A teacher is told what is wrong with a structure
    Given I am on the "Water" "core_question > edit" page logged in as "teacher"
    When I set the field "Structures" to "H2O = N"
    And I press "id_submitbutton"
    Then I should see "Line 1: The formula H2O and the structure do not have the same atoms and charge"
    And I set the field "What students do" to "Organic: type the name of the structure"
    And I set the field "Structures" to "3-methyl-2-butene"
    And I press "id_submitbutton"
    And I should see "This is not the IUPAC name of the compound. Use 2-methyl-2-butene."
    And I set the field "What students do" to "Build a Lewis structure"
    And I set the field "Structures" to "NH3 = N"
    And I press "id_submitbutton"
    And I should see "Water" in the "categoryquestions" "table"
