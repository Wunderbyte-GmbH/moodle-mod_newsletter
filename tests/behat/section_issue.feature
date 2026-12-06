@mod @mod_newsletter @javascript
Feature: Compose newsletter issues from sections
  In order to write newsletters that look good in every mail client
  As a teacher
  I need to compose issues from sections, preview them and use sections written by others

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                | city |
      | teacher1 | Teacher   | One      | teacher1@example.com | Wien |
      | author1  | Author    | One      | author1@example.com  | Wien |
      | student1 | Anna      | Berger   | student1@example.com | Graz |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | author1  | C1     | student        |
      | student1 | C1     | student        |
    And the following "activities" exist:
      | activity   | name        | course | idnumber | theme | footertext     |
      | newsletter | School news | C1     | NL1      | fresh | Example school |

  Scenario: A teacher composes an issue from sections and reads it
    Given I am on the "School news" "newsletter activity" page logged in as "teacher1"
    When I follow "Create new issue"
    And I set the field "Issue title" to "December issue"
    And I press "Save changes"
    Then I should see "Header" in the "[aria-label='Sections of this issue']" "css_element"
    And I should see "Footer" in the "[aria-label='Sections of this issue']" "css_element"
    And I should see "This issue is a draft and will not be sent"
    And I click on "Article" "button" in the "[aria-label='Add section']" "css_element"
    And I set the field "Title" to "Spring workshop"
    And I set the field "Link label" to "Register"
    And I set the field "Link URL" to "https://example.org/register"
    And I click on "Save" "button" in the "[data-region='section-form']" "css_element"
    And I set the field "Card" to "1"
    And the field "Card" matches value "1"
    And I click on "Intro text" "button" in the "[aria-label='Add section']" "css_element"
    And I click on "Move up: Intro text" "button"
    And "Intro text" "text" should appear before "Spring workshop" "text"
    And I set the field "Template style" to "Classic"
    And I am on the "School news" "newsletter activity" page
    And I should see "Draft: not released yet"
    And I follow "December issue"
    And I should see "Spring workshop"
    And I should see "Example school"

  Scenario: A teacher previews an issue for a subscriber
    Given I am on the "School news" "newsletter activity" page logged in as "teacher1"
    And I follow "Create new issue"
    And I set the field "Issue title" to "Preview issue"
    And I press "Save changes"
    And I click on "Intro text" "button" in the "[aria-label='Add section']" "css_element"
    And I set the field "Text" to "Hello {firstname}"
    And I click on "Save" "button" in the "[data-region='section-form']" "css_element"
    When I press "Preview"
    And I set the field "Preview as" to "Anna Berger"
    And I click on "Plain text" "button"
    Then I should see "Hello Anna" in the "[data-region='preview-text']" "css_element"
    And I click on "Mobile" "button"
    And I switch to "nl-preview" iframe
    And I should see "Hello Anna"
    And I switch to the main frame
    And I press "Send test mail to me"
    And I should see "The test mail has been sent"

  Scenario: An author writes a section in the library and a teacher adds it to an issue
    Given the following "permission overrides" exist:
      | capability                  | permission | role    | contextlevel    | reference |
      | mod/newsletter:writesection | Allow      | student | Activity module | NL1       |
    And I am on the "School news" "newsletter activity" page logged in as "author1"
    And I follow "Sections"
    And I press "New section"
    And I set the field "Section type" to "Article"
    And I set the field "Title" to "Library article"
    And I press "Save changes"
    And I should see "Draft" in the "Library article" "table_row"
    And I set the field "Status" in the "Library article" "table_row" to "Ready"
    And I log out
    When I am on the "School news" "newsletter activity" page logged in as "teacher1"
    And I follow "Create new issue"
    And I set the field "Issue title" to "Library issue"
    And I press "Save changes"
    And I click on "Library article" "button" in the "[aria-label='Section library']" "css_element"
    Then I should see "Library article" in the "[aria-label='Sections of this issue']" "css_element"
