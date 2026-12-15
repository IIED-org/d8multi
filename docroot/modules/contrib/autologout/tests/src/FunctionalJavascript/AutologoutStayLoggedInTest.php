<?php

namespace Drupal\Tests\autologout\FunctionalJavascript;

use Drupal\FunctionalJavascriptTests\WebDriverTestBase;
use Drupal\user\UserInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Test that user can remain logged in by confirming they are still active.
 *
 * @group autologout
 */
#[Group('autologout')]
#[RunTestsInSeparateProcesses]
class AutologoutStayLoggedInTest extends WebDriverTestBase {

  const MODAL_SELECTOR = 'div[aria-describedby="autologout-confirm"]';

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['autologout'];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * User for the test.
   *
   * @var \Drupal\user\Entity\User
   */
  protected UserInterface $authenticatedUser;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->authenticatedUser = $this->drupalCreateUser();
    $moduleConfig = $this->container->get('config.factory')->getEditable('autologout.settings');
    $moduleConfig->set('timeout', 3)->set('padding', 2)->save();

    $this->drupalLogin($this->authenticatedUser);
  }

  /**
   * Check that the user remains logged in after confirming multiple times.
   *
   * Regression test for timers accumulating each time the dialog is
   * confirmed, which eventually logged the user out despite clicking "Yes".
   *
   * @see https://www.drupal.org/project/autologout/issues/3580664
   */
  public function testStayLoggedInMultipleTimes(): void {
    $session = $this->assertSession();
    $this->drupalGet('user');

    // The user confirms they want to stay logged in a number of times.
    for ($i = 0; $i < 3; $i++) {
      $dialog = $session->waitForElement('css', self::MODAL_SELECTOR, 10000);
      $this->assertNotNull($dialog, sprintf('Dialog %d was not shown.', $i + 1));
      $this->clickYes();
      $session->waitForElementRemoved('css', self::MODAL_SELECTOR);

      // Check we are still logged in.
      self::assertTrue($this->drupalUserIsLoggedIn($this->authenticatedUser));
    }

    // Let the last confirmation run past the padding, so any orphaned logout
    // timer has had the chance to fire.
    $this->getSession()->wait(3000);
    self::assertTrue($this->drupalUserIsLoggedIn($this->authenticatedUser));
  }

  /**
   * Clicks the "Yes" button of the autologout dialog.
   *
   * A WebDriver click moves the pointer, and the resulting mousemove event
   * counts as activity for the next 30 seconds, during which the dialog is not
   * shown again. A DOM click confirms the dialog without generating activity.
   */
  protected function clickYes(): void {
    // Give the dialog time to finish positioning before it is closed.
    $this->getSession()->wait(500);
    $this->getSession()->executeScript(<<<JS
      Array.from(document.querySelectorAll('div[aria-describedby="autologout-confirm"] .ui-dialog-buttonpane button'))
        .find((button) => button.textContent.trim() === 'Yes')
        .click();
      JS);
  }

}
