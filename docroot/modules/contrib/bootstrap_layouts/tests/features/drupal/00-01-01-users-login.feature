@bootstrap-layouts @smoke @local @development
Feature: The suite can log in
  As the suite
  I want the Webmaster to log in
  So that every later feature starts from a working site and account

  Scenario: The Webmaster logs in and reaches the account page
    Given I am a logged in user with the "Webmaster" user
     When I go to "/user"
     Then the url should match "/user/\d+$"
      And the page should not have PHP errors
