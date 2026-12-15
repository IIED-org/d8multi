@bootstrap-layouts @regression @local @development
Feature: Bootstrap Layouts installs on Drupal core
  As a site builder
  I want the module to install with what it depends on
  So that its layouts are there for Layout Builder

  Background:
    Given I am a logged in user with the "Webmaster" user

  Scenario: The module and Layout Discovery are installed
    Then the "bootstrap_layouts" module should be installed
     And the "layout_discovery" module should be installed

  Scenario: The Extend page lists the module without errors
    When I go to "/admin/modules"
    Then I should see "Bootstrap Layouts"
     And the page should not have PHP errors
