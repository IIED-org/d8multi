<?php

declare(strict_types=1);

namespace Drupal\autologout_csrf_check_replacement_test;

use Drupal\autologout_csrf_check_replacement_test\Access\ReplacementCsrfAccessCheck;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceModifierInterface;
use Symfony\Component\DependencyInjection\Definition;

/**
 * Replaces the core CSRF access check, as the Flag module does.
 */
final class AutologoutCsrfCheckReplacementTestServiceProvider implements ServiceModifierInterface {

  /**
   * {@inheritdoc}
   */
  public function alter(ContainerBuilder $container): void {
    $original = $container->getDefinition('access_check.csrf');
    $replacement = new Definition(ReplacementCsrfAccessCheck::class);
    $replacement->setTags($original->getTags());
    $replacement->setPublic(TRUE);
    $container->setDefinition('access_check.csrf', $replacement);
  }

}
