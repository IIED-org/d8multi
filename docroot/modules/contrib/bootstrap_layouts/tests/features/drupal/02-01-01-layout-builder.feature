@bootstrap-layouts @layout-builder @regression @local @development
Feature: Bootstrap layouts in Layout Builder
  As a site builder
  I want the Bootstrap layouts offered for a new section
  So that I can lay out content on the Bootstrap grid

  Background:
    Given I am a logged in user with the "Webmaster" user

  Scenario: The section chooser offers every Bootstrap layout
    Given I create an "article" content item titled "Bootstrap Layouts choices"
     When I open the layout of the content item I am viewing
      And I click the "Add section at end of layout" link
     Then "#drupal-off-canvas .layout-selection" should be visible
      And "#drupal-off-canvas .layout-selection a[href*='/bs_']" should have a count of 11
      And I should see "Two column bricks" in the "#drupal-off-canvas" element
      And I should see "Four column stacked" in the "#drupal-off-canvas" element
      And the page should not have PHP errors

  Scenario: A Bootstrap section is added to the layout of a content item and saved
    Given I create an "article" content item titled "Bootstrap Layouts section"
     When I open the layout of the content item I am viewing
     Then the layout should have 1 section
     When I add a "Two column bricks" section at the end of the layout
      And I save the section
     Then the layout should have 2 sections
     When I save the layout
     Then I should see a status message "The layout override has been saved."
      And the page should not have PHP errors
