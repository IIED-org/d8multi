<?php

declare(strict_types=1);

namespace Drupal\username_enumeration_prevention\Hook;

use Drupal\Component\Utility\DeprecationHelper;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\Requirement\RequirementSeverity;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\user\RoleInterface;

/**
 * Requirements hook implementations for username_enumeration_prevention.
 */
final class UsernameEnumerationPreventionRequirementsHooks {

  use StringTranslationTrait;

  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * Implements hook_runtime_requirements().
   *
   * Also called by username_enumeration_prevention_requirements(), which is
   * the only requirements mechanism before Drupal 11.2.
   */
  #[Hook('runtime_requirements')]
  public function runtime(): array {
    $anonymous = $this->entityTypeManager->getStorage('user_role')->load(RoleInterface::ANONYMOUS_ID);
    if ($anonymous instanceof RoleInterface && $anonymous->hasPermission('access user profiles')) {
      $value = $this->t('WARNING! Anonymous users have permission to access user profiles.');
      // The severity enum replaced the REQUIREMENT_* constants in Drupal 11.2.
      $severity = DeprecationHelper::backwardsCompatibleCall(\Drupal::VERSION, '11.2.0', fn() => RequirementSeverity::Warning, fn() => REQUIREMENT_WARNING);
    }
    else {
      $value = $this->t('Anonymous users do not have permission to access user profiles.');
      $severity = DeprecationHelper::backwardsCompatibleCall(\Drupal::VERSION, '11.2.0', fn() => RequirementSeverity::OK, fn() => REQUIREMENT_OK);
    }

    $url = Url::fromUri('http://drupal.org/project/username_enumeration_prevention');
    $requirements['username_enumeration_prevention_via_permissions'] = [
      'title' => $this->t('Username enumeration prevention'),
      'value' => $value,
      'description' => $this->t('Granting anonymous users permission to access user
        profiles poses a security risk because it allows users who are not logged
        into the site to obtain usernames. More information is available in the
        module README or on the <a href=":url">@link_text</a>', [
          ':url' => $url->toString(),
          '@link_text' => 'project page',
        ]),
      'severity' => $severity,
    ];
    return $requirements;
  }

}
