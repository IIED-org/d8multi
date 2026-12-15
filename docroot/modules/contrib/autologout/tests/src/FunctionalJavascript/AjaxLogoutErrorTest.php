<?php

declare(strict_types=1);

namespace Drupal\Tests\autologout\FunctionalJavascript;

use Drupal\FunctionalJavascriptTests\WebDriverTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that a failed AJAX logout request still leaves the page.
 *
 * @group autologout
 */
#[Group('autologout')]
#[RunTestsInSeparateProcesses]
final class AjaxLogoutErrorTest extends WebDriverTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'autologout',
    'autologout_cross_origin_logout_test',
  ];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * Tests the redirect when the AJAX logout request is blocked by the browser.
   *
   * @see https://www.drupal.org/project/autologout/issues/3031424
   */
  public function testCrossOriginLogoutRedirect(): void {
    $this->config('autologout.settings')
      ->set('timeout', 5)
      ->set('padding', 2)
      ->set('no_dialog', TRUE)
      ->save();

    $user = $this->drupalCreateUser();
    $this->drupalLogin($user);
    $this->drupalGet($user->toUrl());

    // The test module redirects the logout request to another origin, so it
    // fails with status 0. The user must still be sent to the redirect URL.
    $this->assertTrue($this->getSession()->wait(20000, "window.location.pathname.endsWith('/user/login')"));
    $this->assertFalse($this->drupalUserIsLoggedIn($user));
  }

}
