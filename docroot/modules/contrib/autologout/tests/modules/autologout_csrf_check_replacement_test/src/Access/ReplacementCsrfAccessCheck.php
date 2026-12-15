<?php

declare(strict_types=1);

namespace Drupal\autologout_csrf_check_replacement_test\Access;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Routing\Access\AccessInterface;

/**
 * A CSRF access check that does not extend the core class.
 *
 * Core does not treat access checker classes as API, so modules that replace
 * the access_check.csrf service implement the interface on their own class.
 */
final class ReplacementCsrfAccessCheck implements AccessInterface {

  /**
   * Denies access, so a test can tell this check was not consulted.
   */
  public function access(): AccessResultInterface {
    return AccessResult::forbidden();
  }

}
