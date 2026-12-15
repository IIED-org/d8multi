<?php

namespace Drupal\Tests\autologout\Kernel\Migrate\d7;

use Drupal\Core\Database\Database;
use Drupal\Tests\migrate\Kernel\MigrateTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

// cspell:ignore whitelisted

/**
 * Upgrade variables to autologout.settings.yml.
 *
 * This deliberately extends MigrateTestBase rather than migrate_drupal's
 * MigrateDrupal7TestBase: Drupal 12 removed migrate_drupal, and a test class
 * whose parent cannot be loaded breaks the whole test run there instead of
 * being skipped.
 *
 * @group Autologout
 */
#[Group('Autologout')]
#[RunTestsInSeparateProcesses]
class MigrateAutologoutSettingsTest extends MigrateTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'autologout',
    'migrate_drupal',
    'system',
    'user',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    // Drupal 12 removed migrate_drupal, and with it the 'variable' source
    // plugin and the Drupal 7 fixture this migration is tested against. It
    // is not moving to contrib, so there is nothing to migrate with there.
    // Remove this test and the d7 migrations once the module drops Drupal 11.
    if (!class_exists('Drupal\migrate_drupal\Plugin\migrate\source\Variable')) {
      $this->markTestSkipped('Drupal 7 migrations need migrate_drupal, which this version of Drupal core does not provide.');
    }
    parent::setUp();
    $this->installConfig(['migrate_drupal', 'system']);

    // Load core's Drupal 7 fixture, then this module's variables on top, as
    // MigrateDrupal7TestBase did.
    $module_list = $this->container->get('extension.list.module');
    $default_db = Database::getConnection()->getKey();
    Database::setActiveConnection($this->sourceDatabase->getKey());
    require $module_list->getPath('migrate_drupal') . '/tests/fixtures/drupal7.php';
    require $module_list->getPath('autologout') . '/tests/fixtures/drupal7.php';
    Database::setActiveConnection($default_db);

    $this->executeMigrations(['d7_autologout_settings']);
  }

  /**
   * Tests migration of autologout variables to autologout.settings.yml.
   */
  public function testAutologoutSettings() {
    $config = $this->config('autologout.settings');
    $this->assertSame(1800, $config->get('timeout'));
    $this->assertSame(172800, $config->get('max_timeout'));
    $this->assertSame(20, $config->get('padding'));
    $this->assertFalse($config->get('role_logout'));
    $this->assertSame('user/login', $config->get('redirect_url'));
    $this->assertFalse($config->get('no_dialog'));
    $this->assertSame('We are about to log you out for inactivity. If we do, you will lose any unsaved work. Do you need more time?', $config->get('message'));
    $this->assertSame('You have been logged out due to inactivity.', $config->get('inactivity_message'));
    $this->assertFalse($config->get('enforce_admin'));
    $this->assertFalse($config->get('use_alt_logout_method'));
    $this->assertFalse($config->get('use_watchdog'));
    $this->assertSame("0", $config->get('whitelisted_ip_addresses'));
  }

}
