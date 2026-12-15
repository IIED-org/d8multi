<?php

namespace Drupal\Tests\autologout\Functional;

use Drupal\Component\Serialization\Json;
use Drupal\Core\Config\Config;
use Drupal\Core\Language\LanguageInterface;
use Drupal\language\Entity\ConfigurableLanguage;
use Drupal\Tests\BrowserTestBase;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Test the Autologout ajax endpoints.
 *
 * @description Ensure the AJAX endpoints work as expected
 *
 * @group Autologout
 */
#[Group('Autologout')]
#[RunTestsInSeparateProcesses]
class AutologoutAjaxTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * Modules to enable.
   *
   * @var array
   */
  protected static $modules = [
    'node',
    'system_test',
    'views',
    'user',
    'autologout',
    'menu_ui',
    'block',
    'image',
    'language',
  ];

  /**
   * User with admin rights.
   *
   * @var \Drupal\user\Entity\User
   */
  protected User $privilegedUser;

  /**
   * Config factory.
   *
   * @var \Drupal\Core\Config\Config
   */
  protected Config $moduleConfig;

  /**
   * Parses a URL with token query string into path and query components.
   *
   * This is needed because drupalGet() double-encodes query strings when
   * passed as part of the URL string.
   *
   * @param string $url
   *   The URL string with query parameters (e.g., '/path?token=abc').
   *
   * @return array
   *   Array with 'path' and 'query' keys.
   */
  protected function parseUrlWithToken(string $url): array {
    $parsed = parse_url($url);
    $query = [];
    if (!empty($parsed['query'])) {
      parse_str($parsed['query'], $query);
    }
    return [
      'path' => $parsed['path'] ?? $url,
      'query' => $query,
    ];
  }

  /**
   * SetUp() performs any pre-requisite tasks that need to happen.
   */
  public function setUp(): void {
    parent::setUp();
    // Create and log in our privileged user.
    $this->privilegedUser = $this->drupalCreateUser([
      'access content',
      'administer site configuration',
      'access site reports',
      'access administration pages',
      'bypass node access',
      'administer content types',
      'administer nodes',
      'administer autologout',
      'change own logout threshold',
    ]);
    $this->drupalLogin($this->privilegedUser);

    // Make node page default.
    $this->config('system.site')->set('page.front', 'node')->save();

    $this->moduleConfig = $this->container
      ->get('config.factory')
      ->getEditable('autologout.settings');
  }

  /**
   * Tests ajax logout callbacks work as expected.
   */
  public function testAutologoutByAjax() {
    $this->moduleConfig->set('timeout', 100)->set('padding', 10)->save();

    // Check that the user can access the page after login and get URLs with
    // CSRF tokens from drupalSettings.
    $this->drupalGet('user');
    $this->assertSession()->statusCodeEquals(200);
    $settings = $this->getDrupalSettings();

    // Get URLs with valid CSRF tokens from drupalSettings and parse them.
    // We need to separate path from query string to avoid double-encoding.
    $ajaxGetTimeLeftParts = $this->parseUrlWithToken($settings['autologout']['ajax_get_time_left_url']);
    $ajaxLogoutParts = $this->parseUrlWithToken($settings['autologout']['ajax_logout_url']);

    // Test the time remaining callback works as expected.
    $result = Json::decode($this->drupalGet($ajaxGetTimeLeftParts['path'], ['query' => $ajaxGetTimeLeftParts['query']]));
    $this->assertSession()->statusCodeEquals(200);
    self::assertEquals(
      'insert',
      $result[0]['command'],
      'autologout_ajax_get_time_left returns an insert command for adding the jstimer onto the page'
    );
    self::assertEquals(
      '#timer',
      $result[0]['selector'],
      'autologout_ajax_get_time_left specifies the #timer selector.'
    );

    $remainingTime = 0;
    if (
      !empty($result[1]['settings']['time']) &&
      is_int($result[1]['settings']['time'])
    ) {
      $remainingTime = $result[1]['settings']['time'];
    }

    self::assertTrue(
      $remainingTime > 0,
      'autologout_ajax_get_time_left returns the remaining time as a positive integer'
    );

    // Test that ajax logout works as expected.
    $this->drupalGet($ajaxLogoutParts['path'], ['query' => $ajaxLogoutParts['query']]);
    $this->assertSession()->statusCodeEquals(200);

    // Check we are now logged out.
    $this->drupalGet('user');
    $this->assertSession()->statusCodeEquals(200);
    self::assertFalse($this->drupalUserIsLoggedIn($this->privilegedUser));

    // Check further get time remaining requests return access denied.
    // Note: User is logged out so should get 403 regardless of token.
    $this->drupalGet($ajaxGetTimeLeftParts['path'], ['query' => $ajaxGetTimeLeftParts['query']]);
    $this->assertSession()->statusCodeEquals(403);

    // Check further logout requests result in access denied.
    $this->drupalGet($ajaxLogoutParts['path'], ['query' => $ajaxLogoutParts['query']]);
    $this->assertSession()->statusCodeEquals(403);

  }

  /**
   * Tests ajax logout callbacks work as expected when new response is added.
   */
  public function testAutologoutAjaxWithResponseAdded(): void {
    $this->moduleConfig->set('timeout', 100)->set('padding', 10)->save();

    // Check that the user can access the page after login and get URLs with
    // CSRF tokens from drupalSettings.
    $this->drupalGet('user');
    $this->assertSession()->statusCodeEquals(200);
    $settings = $this->getDrupalSettings();

    // Get URLs with valid CSRF tokens from drupalSettings and parse them.
    $ajaxGetTimeLeftParts = $this->parseUrlWithToken($settings['autologout']['ajax_get_time_left_url']);
    $ajaxLogoutParts = $this->parseUrlWithToken($settings['autologout']['ajax_logout_url']);

    // Add a "response" in the first place.
    $addResponse = [
      [
        'command' => 'insert',
        'data' => 'test',
        'message' => 'Test response.',
      ],
    ];

    // Test the time remaining callback works as expected.
    $result = Json::decode($this->drupalGet($ajaxGetTimeLeftParts['path'], ['query' => $ajaxGetTimeLeftParts['query']]));
    $this->assertSession()->statusCodeEquals(200);
    // Merge the added response with the real ajax response.
    $result = array_merge($addResponse, $result);

    // Test that settings timer is not in first place.
    self::assertNotEquals(
      '#timer',
      $result[0]['data'],
      'Test response.'
    );

    // Get the key of settings time and test the callback works as expected.
    $arrayKey = '';
    foreach ($result as $key => $value) {
      if ($value['command'] === 'settings') {
        $arrayKey = $key;
      }
    }
    self::assertTrue(
      $result[$arrayKey]['settings']['time'] > 0,
      'autologout_ajax_get_time_left returns the remaining time as a positive integer'
    );

    // Test that the ajax insert is now in key 1.
    self::assertEquals(
      'insert',
      $result[1]['command'],
      'autologout_ajax_get_time_left returns an insert command for adding the jstimer onto the page'
    );
    self::assertEquals(
      '#timer',
      $result[1]['selector'],
      'autologout_ajax_get_time_left specifies the #timer selector.'
    );

    // Test that ajax logout works as expected.
    $this->drupalGet($ajaxLogoutParts['path'], ['query' => $ajaxLogoutParts['query']]);
    $this->assertSession()->statusCodeEquals(200);

    // Check we are now logged out.
    $this->drupalGet('user');
    $this->assertSession()->statusCodeEquals(200);
    self::assertFalse($this->drupalUserIsLoggedIn($this->privilegedUser));
  }

  /**
   * Tests ajax stay logged in callbacks work as expected.
   */
  public function testStayloggedInByAjax() {
    $this->moduleConfig->set('timeout', 20)->set('padding', 5)->save();

    // Check that the user can access the page after login and get URLs with
    // CSRF tokens from drupalSettings.
    $this->drupalGet('user');
    $this->assertSession()->statusCodeEquals(200);
    self::assertTrue($this->drupalUserIsLoggedIn($this->privilegedUser));
    $settings = $this->getDrupalSettings();

    // Get URLs with valid CSRF tokens from drupalSettings and parse them.
    $ajaxSetLastParts = $this->parseUrlWithToken($settings['autologout']['ajax_set_last_url']);
    $ajaxLogoutParts = $this->parseUrlWithToken($settings['autologout']['ajax_logout_url']);

    // Sleep for half the timeout.
    sleep(14);

    // Test that ajax stay logged in works.
    $result = Json::decode($this->drupalGet($ajaxSetLastParts['path'], ['query' => $ajaxSetLastParts['query']]));
    $this->assertSession()->statusCodeEquals(200);
    self::assertEquals(
      'insert',
      $result[0]['command'],
      'autologout_ajax_set_last returns an insert command for adding the jstimer onto the page'
    );
    self::assertEquals(
      '#timer',
      $result[0]['selector'],
      'autologout_ajax_set_last specifies the #timer selector.'
    );

    // Sleep for half the timeout again.
    sleep(14);

    // Check we are still logged in.
    $this->drupalGet('user');
    $this->assertSession()->statusCodeEquals(200);
    self::assertTrue($this->drupalUserIsLoggedIn($this->privilegedUser));

    // Test that logout works as expected.
    $this->drupalGet($ajaxLogoutParts['path'], ['query' => $ajaxLogoutParts['query']]);
    $this->assertSession()->statusCodeEquals(200);
    self::assertFalse($this->drupalUserIsLoggedIn($this->privilegedUser));

    // Check further requests to set last result in 403.
    // Note: User is logged out so should get 403.
    $this->drupalGet($ajaxSetLastParts['path'], ['query' => $ajaxSetLastParts['query']]);
    $this->assertSession()->statusCodeEquals(403);
  }

  /**
   * Tests prefixed callbacks after the server-side inactivity deadline.
   */
  public function testLanguagePrefixedCallbacks(): void {
    $this->moduleConfig
      ->set('timeout', 300)
      ->set('padding', 0)
      ->set('no_dialog', TRUE)
      ->set('enforce_admin', TRUE)
      ->set('no_individual_logout_threshold', TRUE)
      ->set('redirect_url', '/user/login')
      ->save();
    $languages = [];
    foreach (['en', 'ja', 'zh-hans', 'th'] as $langcode) {
      $language = ConfigurableLanguage::load($langcode);
      if ($language === NULL) {
        $language = ConfigurableLanguage::createFromLangcode($langcode);
        $language->save();
      }
      $languages[$langcode] = $language;
    }
    $this->config('language.negotiation')
      ->set('url.prefixes', array_combine(array_keys($languages), array_keys($languages)))
      ->save();
    $this->container->get('language_negotiator')->saveConfiguration(
      LanguageInterface::TYPE_INTERFACE,
      ['language-url' => 0, 'language-selected' => 1]
    );
    $base_path = rtrim((string) parse_url($this->baseUrl, PHP_URL_PATH), '/');

    foreach (array_keys($languages) as $langcode) {
      $this->drupalLogin($this->privilegedUser);
      $this->getSession()->visit($this->getAbsoluteUrl("/$langcode/user"));
      $this->assertSession()->statusCodeEquals(200);
      $settings = $this->getDrupalSettings()['autologout'];
      $this->assertSame("$base_path/$langcode/user/login", parse_url($settings['redirect_url'], PHP_URL_PATH));

      // Active clients must still be able to refresh an expired timer.
      $this->expireUserSession();
      $this->getSession()->visit($this->getAbsoluteUrl($settings['ajax_set_last_url']));
      $this->assertSession()->statusCodeEquals(200);
      $this->getSession()->visit($this->getAbsoluteUrl("/$langcode/user"));
      $this->assertSession()->statusCodeEquals(200);
      $this->assertTrue($this->drupalUserIsLoggedIn($this->privilegedUser));

      // Inactive clients must reach logout instead of losing callback access.
      $settings = $this->getDrupalSettings()['autologout'];
      $this->expireUserSession();
      $this->getSession()->visit($this->getAbsoluteUrl($settings['ajax_get_time_left_url'] . '&uactive=false'));
      $this->assertSession()->statusCodeEquals(200);
      $commands = Json::decode($this->getSession()->getPage()->getContent());
      $remaining = array_filter($commands, static fn(array $command): bool => $command['command'] === 'settings' && array_key_exists('time', $command['settings']));
      $this->assertCount(1, $remaining);
      $command = reset($remaining);
      $this->assertNotFalse($command);
      $this->assertSame(0, $command['settings']['time']);
      $this->getSession()->visit($this->getAbsoluteUrl($settings['ajax_logout_url']));
      $this->assertSession()->statusCodeEquals(200);
      $this->getSession()->visit($this->getAbsoluteUrl($settings['redirect_url']));
      $this->assertSession()->fieldExists('name');
      $this->assertSame("$base_path/$langcode/user/login", parse_url($this->getSession()->getCurrentUrl(), PHP_URL_PATH));
      $this->loggedInUser = FALSE;
    }
    $this->getSession()->visit($this->getAbsoluteUrl($settings['ajax_logout_url']));
    $this->assertSession()->statusCodeEquals(403);
    $this->drupalLogin($this->privilegedUser);
    $this->assertTrue($this->drupalUserIsLoggedIn($this->privilegedUser));
  }

  /**
   * Tests that callback detection leaves image download parameters unchanged.
   */
  public function testCallbackDetectionPreservesDownloadRequest(): void {
    $request = Request::create('/system/files/styles/thumbnail/private/synthetic.png');
    $request->query->set('file', 'unchanged-synthetic.png');
    $original_query = $request->query->all();
    $original_attributes = $request->attributes->all();
    $stack = $this->container->get('request_stack');
    $this->container->get('path.current')->setPath($request->getPathInfo(), $request);
    $stack->push($request);
    try {
      $this->assertTrue($this->container->get('autologout.manager')->preventJs());
      $this->assertSame($original_query, $request->query->all());
      $this->assertSame($original_attributes, $request->attributes->all());
    }
    finally {
      $stack->pop();
    }
  }

  /**
   * Advances the current test user's session beyond the configured deadline.
   */
  private function expireUserSession(): void {
    $database = $this->container->get('database');
    $sessions = $database->select('sessions', 's')->fields('s', ['sid', 'session'])
      ->condition('uid', $this->privilegedUser->id())->execute()->fetchAll();
    $this->assertCount(1, $sessions);
    $session = reset($sessions);
    $this->assertNotFalse($session);
    $this->assertIsString($session->session);
    $timeout = (int) $this->moduleConfig->get('timeout');
    $expired = preg_replace_callback(
      '/(s:15:"autologout_last";i:)\d+;/',
      static fn(array $matches): string => $matches[1] . (time() - $timeout - 1) . ';',
      $session->session,
      -1,
      $replacements
    );
    $this->assertNotNull($expired);
    $this->assertSame(1, $replacements);
    $database->update('sessions')->fields(['session' => $expired])
      ->condition('sid', $session->sid)->execute();
  }

}
