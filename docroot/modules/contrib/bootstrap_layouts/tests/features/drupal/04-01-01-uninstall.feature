@bootstrap-layouts @uninstall @regression @local @development
Feature: Bootstrap Layouts uninstalls cleanly
  As a site builder
  I want to uninstall the module
  So that its layouts leave the site with it

  # This uninstalls the module, so it runs last, in a CI group of its own.

  Scenario: Uninstall the module, and Layout Builder no longer offers its layouts
    Given I am a logged in user with the "Webmaster" user
     When I go to "/admin/modules/uninstall"
      And I check "uninstall[bootstrap_layouts]"
      And I submit by id "edit-submit"
     Then I should see the page title "Confirm uninstall"
     When I submit by id "edit-submit"
     Then I should see a status message "The selected modules have been uninstalled."
      And the "bootstrap_layouts" module should not be installed
     When I create an "article" content item titled "Bootstrap Layouts after uninstall"
      And I open the layout of the content item I am viewing
      And I click the "Add section at end of layout" link
     Then "#drupal-off-canvas .layout-selection" should be visible
      And "#drupal-off-canvas .layout-selection a[href*='/bs_']" should have a count of 0
      And the page should not have PHP errors
