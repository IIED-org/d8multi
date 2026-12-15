<?php

declare(strict_types=1);

namespace Drupal\username_enumeration_prevention\Hook;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\user\UserAuthenticationInterface;
use Drupal\user\UserInterface;
use Drupal\username_enumeration_prevention\UserRouteEventSubscriber;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Hook implementations for username_enumeration_prevention.
 */
final class UsernameEnumerationPreventionHooks {

  /**
   * Constructs a UsernameEnumerationPreventionHooks object.
   *
   * @param \Symfony\Component\HttpFoundation\RequestStack $requestStack
   *   The request stack.
   */
  public function __construct(
    protected readonly RequestStack $requestStack,
  ) {}

  /**
   * Implements hook_form_FORM_ID_alter().
   *
   * Adds a validation handler to the password reset form that removes the
   * errors revealing whether an account exists.
   */
  #[Hook('form_user_pass_alter')]
  public function formUserPassAlter(array &$form, FormStateInterface $form_state, string $form_id): void {
    // Add uep validation handler.
    $form['#validate'][] = [self::class, 'validateUserPass'];
  }

  /**
   * Validation handler for the password reset form.
   *
   * Runs after UserPasswordForm::validateForm() and removes the errors it set
   * on the name element, so that nothing about the submitted name is disclosed.
   *
   * @param array $form
   *   The form.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   */
  public static function validateUserPass(array &$form, FormStateInterface $form_state): void {
    $name = trim((string) $form_state->getValue('name'));

    // Try to load by email.
    $user_storage = \Drupal::entityTypeManager()->getStorage('user');
    $accounts = $user_storage->loadByProperties(['mail' => $name]);

    if (empty($accounts)) {
      // No success, try to load by name.
      $accounts = $user_storage->loadByProperties(['name' => $name]);
    }
    $account = reset($accounts);

    // The account is only looked up for logging. Whether a reset mail is sent
    // is left to UserPasswordForm::validateForm(), which has already run and
    // only sets the 'account' value when the account is active and flood
    // control allows the request. Setting it here would bypass flood control.
    /** @var \Drupal\user\UserInterface $account */
    if (!$account || !$account->id() || !$account->isActive()) {
      \Drupal::logger('username_enumeration_prevention')->notice('Blocked user attempting to reset password.');
    }

    $form_state->set('username_enumeration_prevention_blocked', !empty($form_state->getErrors()));

    // Do not display errors with sensitive information to end-users.
    $form_errors = $form_state->getErrors();
    if (isset($form_errors['name']) && !empty($name)) {
      $form_state->clearErrors();
      unset($form_errors['name']);
      foreach ($form_errors as $name => $error_message) {
        $form_state->setErrorByName($name, $error_message);
      }
    }
  }

  /**
   * Implements hook_form_FORM_ID_alter().
   *
   * Adds a validation handler to the user login form, which is also used by
   * the user login block, that hides whether an account is blocked.
   */
  #[Hook('form_user_login_form_alter')]
  public function formUserLoginFormAlter(array &$form, FormStateInterface $form_state, string $form_id): void {
    // Core's final validation handler sets the generic "Unrecognized username
    // or password" error, registers the failed attempt for flood control and
    // logs it. Our handler has to run right before it. If it is not there,
    // another module has replaced core's login validation, so leave the form
    // alone.
    $position = array_search('::validateFinal', $form['#validate'] ?? [], TRUE);
    if ($position !== FALSE) {
      array_splice($form['#validate'], $position, 0, [[self::class, 'validateUserLogin']]);
    }
  }

  /**
   * Validation handler for the user login form.
   *
   * Core reports "The username %name has not been activated or is blocked."
   * before it has checked the password, which reveals that the account exists.
   * This removes that error and makes sure the login is treated as failed, so
   * that UserLoginForm::validateFinal() handles a blocked account exactly like
   * an unknown username.
   *
   * @param array $form
   *   The form.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   */
  public static function validateUserLogin(array &$form, FormStateInterface $form_state): void {
    if ($form_state->isValueEmpty('name')) {
      return;
    }
    $name = $form_state->getValue('name');

    // Look up the account the same way core does, so that modules decorating
    // the user.auth service (to log in by email address, for example) are
    // respected. A decorator that has not been updated for Drupal 10.3 does
    // not implement UserAuthenticationInterface.
    $auth = \Drupal::service('user.auth');
    if ($auth instanceof UserAuthenticationInterface) {
      $account = $auth->lookupAccount($name);
    }
    else {
      $accounts = \Drupal::entityTypeManager()->getStorage('user')->loadByProperties(['name' => $name]);
      $account = reset($accounts);
    }
    if (!$account instanceof UserInterface || !$account->isBlocked()) {
      return;
    }

    // With a user.auth decorator that does not implement
    // UserAuthenticationInterface, core authenticates blocked accounts as well
    // and relies on the error set by UserLoginForm::validateName() to stop the
    // login. That error is removed below, so the login has to be failed here.
    $form_state->set('uid', FALSE);

    // Remove the error on the name element and keep all other errors.
    $form_errors = $form_state->getErrors();
    if (isset($form_errors['name'])) {
      $form_state->clearErrors();
      unset($form_errors['name']);
      foreach ($form_errors as $element_name => $error_message) {
        $form_state->setErrorByName($element_name, $error_message);
      }
    }
  }

  /**
   * Implements hook_js_settings_alter().
   *
   * A user route that was turned into a 404 still has a route match, which
   * core exposes in drupalSettings.path. Use the values of a path with no
   * route, so the response is the same as the one for a user that does not
   * exist.
   */
  #[Hook('js_settings_alter')]
  public function jsSettingsAlter(array &$settings): void {
    $request = $this->requestStack->getMainRequest();
    if ($request && $request->attributes->get(UserRouteEventSubscriber::HIDDEN_ATTRIBUTE)) {
      $settings['path']['currentPath'] = '';
      $settings['path']['currentPathIsAdmin'] = FALSE;
    }
  }

}
