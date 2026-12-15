<?php

declare(strict_types=1);

namespace Drupal\Tests\autologout\Kernel;

use Drupal\autologout\Access\AltLogoutAccessCheck;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Url;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests the alternative logout access check.
 *
 * @group autologout
 */
#[Group('autologout')]
#[RunTestsInSeparateProcesses]
final class AltLogoutAccessCheckTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'user',
    'system',
    'autologout',
    'autologout_csrf_check_replacement_test',
  ];

  /**
   * Tests the check when another module replaces access_check.csrf.
   *
   * The Flag module replaces that service with a class that does not extend
   * the core one. The check must still be built, and must validate the token
   * itself.
   */
  public function testWithReplacedCsrfAccessCheck(): void {
    $check = $this->container->get('autologout.access_check.alt_logout');
    $this->assertInstanceOf(AltLogoutAccessCheck::class, $check);

    $route = $this->container->get('router.route_provider')->getRouteByName('autologout.alt_logout');
    $path = Url::fromRoute('autologout.alt_logout')->getInternalPath();
    $token = $this->container->get('csrf_token')->get($path);

    $authenticated = $this->createStub(AccountInterface::class);
    $authenticated->method('isAnonymous')->willReturn(FALSE);
    $anonymous = $this->createStub(AccountInterface::class);
    $anonymous->method('isAnonymous')->willReturn(TRUE);

    $with_token = Request::create('/' . $path, 'GET', ['token' => $token]);
    $without_token = Request::create('/' . $path);
    $wrong_token = Request::create('/' . $path, 'GET', ['token' => 'wrong']);

    $this->assertTrue($check->access($route, $with_token, $authenticated)->isAllowed());
    $this->assertTrue($check->access($route, $without_token, $authenticated)->isForbidden());
    $this->assertTrue($check->access($route, $wrong_token, $authenticated)->isForbidden());
    $this->assertTrue($check->access($route, $without_token, $anonymous)->isAllowed());
  }

}
