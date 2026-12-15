<?php

namespace Drupal\Tests\autologout\Kernel\Plugin\migrate\source;

use Drupal\Tests\migrate\Kernel\MigrateSqlSourceTestBase;
use Drupal\autologout\Plugin\migrate\source\AutologoutRoles;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * @covers \Drupal\autologout\Plugin\migrate\source\AutologoutRoles
 * @group autologout
 */
#[CoversClass(AutologoutRoles::class)]
#[Group('autologout')]
#[RunTestsInSeparateProcesses]
class AutologoutRolesTest extends MigrateSqlSourceTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'user',
    'migrate_drupal',
    'autologout',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    // AutologoutRoles extends migrate_drupal's DrupalSqlBase, which Drupal 12
    // removed along with the rest of migrate_drupal. Remove this test and the
    // plugin once the module drops Drupal 11.
    if (!class_exists('Drupal\migrate_drupal\Plugin\migrate\source\DrupalSqlBase')) {
      $this->markTestSkipped('Drupal 6 and 7 source plugins need migrate_drupal, which this version of Drupal core does not provide.');
    }
    parent::setUp();
  }

  /**
   * {@inheritdoc}
   */
  public static function providerSource() {
    $tests = [];

    $tests[0]['source_data']['variable'] = [
      [
        'name' => 'autologout_role_2_timeout',
        'value' => 's:4:"1800";',
      ],
      [
        'name' => 'autologout_role_2',
        'value' => 'i:0;',
      ],
      [
        'name' => 'autologout_role_3_timeout',
        'value' => 's:4:"2000";',
      ],
      [
        'name' => 'autologout_role_3',
        'value' => 'i:1;',
      ],
    ];
    $tests[0]['source_data']['role'] = [
      [
        'rid' => '2',
        'name' => 'authenticated user',
      ],
      [
        'rid' => '3',
        'name' => 'administrator',
      ],
    ];

    // The expected results.
    $tests[0]['expected_data'] = [
      [
        'enabled' => FALSE,
        'timeout' => '1800',
        'role' => 'authenticated user',
      ],
      [
        'enabled' => TRUE,
        'timeout' => '2000',
        'role' => 'administrator',
      ],
    ];

    return $tests;
  }

}
