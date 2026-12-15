<?php

namespace Drupal\Tests\session_limit\Functional;

use Drupal\Component\Utility\Crypt;
use Drupal\Core\Url;

/**
 * Tests that asset delivery routes are not intercepted by a session collision.
 *
 * @group session_limit
 */
class SessionLimitAssetBypassTest extends SessionLimitTestBase {

  /**
   * Tests must specify which theme they are using.
   *
   * @var string
   *
   * @see https://www.drupal.org/node/3083055
   */
  protected $defaultTheme = 'stark';

  /**
   * Forces a session collision for the logged in user and asserts routing.
   */
  public function testAssetRoutesBypassSessionCollision(): void {
    $this->drupalLogin($this->authenticatedUser);

    // The default session_limit_max is 1. Insert a second synthetic session
    // row for this user directly into {sessions}, mirroring how the module
    // itself manipulates that table (see SessionLimit::sessionDisconnect()),
    // to force a collision without needing two concurrent Mink sessions.
    \Drupal::database()->insert('sessions')
      ->fields([
        'sid' => Crypt::hashBase64($this->randomMachineName(64)),
        'uid' => $this->authenticatedUser->id(),
        'hostname' => '127.0.0.1',
        'session' => '',
        'timestamp' => \Drupal::time()->getRequestTime(),
      ])
      ->execute();

    // Control: an ordinary page request still triggers the collision
    // behaviour (default is ACTION_ASK, which redirects to /session-limit).
    $this->drupalGet(Url::fromRoute('user.page'));
    $this->assertSession()->addressEquals(Url::fromRoute('session_limit.limit_form'));

    // A CSS asset delivery request must not be redirected to the
    // session-limit form, even though the same collision condition still
    // applies. The requested file name is not a valid aggregate reference,
    // so the asset controller itself rejects it (400) rather than the
    // collision behaviour taking over.
    $this->drupalGet(Url::fromRoute('system.css_asset', ['file_name' => 'nonexistent.css']));
    $this->assertSession()->addressNotEquals(Url::fromRoute('session_limit.limit_form'));
    $this->assertSession()->statusCodeEquals(400);
  }

}
