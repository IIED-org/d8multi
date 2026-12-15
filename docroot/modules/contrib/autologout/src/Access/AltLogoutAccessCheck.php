<?php

declare(strict_types=1);

namespace Drupal\autologout\Access;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Access\CsrfTokenGenerator;
use Drupal\Core\Routing\Access\AccessInterface;
use Drupal\Core\Session\AccountInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Route;

/**
 * Checks access to the alternative logout route.
 *
 * Authenticated users need a valid CSRF token, so that a link elsewhere
 * cannot log them out. Anonymous users are always let through: their session
 * has already ended, in another tab or at an identity provider for example,
 * and the controller only sends them on to the logout redirect page.
 *
 * The token is validated here rather than through the access_check.csrf
 * service. Other modules replace that service with classes that do not extend
 * the core one, so its class cannot be relied on.
 */
final class AltLogoutAccessCheck implements AccessInterface {

  public function __construct(
    #[Autowire(service: 'csrf_token')]
    private readonly CsrfTokenGenerator $csrfToken,
  ) {}

  /**
   * Checks access to the alternative logout route.
   *
   * @param \Symfony\Component\Routing\Route $route
   *   The route to check against.
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request object.
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The current user.
   *
   * @return \Drupal\Core\Access\AccessResultInterface
   *   The access result.
   */
  public function access(Route $route, Request $request, AccountInterface $account): AccessResultInterface {
    if ($account->isAnonymous()) {
      return AccessResult::allowed()->setCacheMaxAge(0);
    }
    // The route has no parameters, so its path is the value the token was
    // generated for.
    $path = ltrim($route->getPath(), '/');
    if ($this->csrfToken->validate((string) $request->query->get('token', ''), $path)) {
      return AccessResult::allowed()->setCacheMaxAge(0);
    }
    $reason = $request->query->has('token')
      ? "'csrf_token' URL query argument is invalid."
      : "'csrf_token' URL query argument is missing.";
    return AccessResult::forbidden($reason)->setCacheMaxAge(0);
  }

}
