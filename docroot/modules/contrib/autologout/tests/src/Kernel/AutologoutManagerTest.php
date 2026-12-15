<?php

declare(strict_types=1);

namespace Drupal\Tests\autologout\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the autologout manager service.
 *
 * @group autologout
 */
#[Group('autologout')]
#[RunTestsInSeparateProcesses]
final class AutologoutManagerTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'user',
    'system',
    'autologout',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installSchema('user', ['users_data']);
    $this->installConfig('autologout');
  }

  /**
   * Tests getUserTimeout() for a user that does not exist.
   *
   * @see https://www.drupal.org/project/autologout/issues/3209127
   */
  public function testGetUserTimeoutForMissingUser(): void {
    $manager = $this->container->get('autologout.manager');

    $user = $this->createUser();
    $uid = (int) $user->id();
    $this->container->get('user.data')->set('autologout', $uid, 'timeout', 300);
    $this->assertEquals(300, $manager->getUserTimeout($uid));

    // A deleted user does not get logged out, and does not cause an error.
    $user->delete();
    $this->assertSame(0, $manager->getUserTimeout($uid));

    // Nor does a user ID that never existed.
    $this->assertSame(0, $manager->getUserTimeout(9999));
  }

}
