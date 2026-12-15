@bootstrap-layouts @layout-builder @regression @local @development
Feature: A Bootstrap section renders the Bootstrap grid
  As a site builder
  I want a Bootstrap section to render as a row of columns
  So that the content follows the Bootstrap grid I chose

  # The four layouts whose labels match core's ("One column" to "Four
  # column") are counted in the section chooser; these labels are Bootstrap's
  # alone.

  Background:
    Given I am a logged in user with the "Webmaster" user

  Scenario Outline: A "<layout>" section renders a row with <region> as a <column> column
    Given I create an "article" content item titled "Bootstrap Layouts <layout>"
     When I open the layout of the content item I am viewing
      And I add a "<layout>" section at the end of the layout
      And I save the section
     Then "#layout-builder div.<wrapper>.row" should have a count of 1
      And "#layout-builder div.<wrapper>.row > div.bs-region" should have a count of <regions>
      And "#layout-builder div.<wrapper>.row > div.bs-region--<region>" should have class "<column>"
     When I save the layout
     Then "div.<wrapper>.row" should have a count of 1
      And the page should not have PHP errors

    Examples:
      | layout               | wrapper          | regions | region        | column    |
      | One column stacked   | bs-1col-stacked  | 3       | bottom        | col-sm-12 |
      | Two column stacked   | bs-2col-stacked  | 4       | right         | col-sm-6  |
      | Two column bricks    | bs-2col-bricked  | 7       | bottom-right  | col-sm-6  |
      | Three column stacked | bs-3col-stacked  | 5       | middle        | col-sm-4  |
      | Three column bricks  | bs-3col-bricked  | 9       | top-middle    | col-sm-4  |
      | Four column stacked  | bs-4col-stacked  | 6       | fourth        | col-sm-3  |
      | Four column bricks   | bs-4col-bricked  | 11      | bottom-second | col-sm-3  |
