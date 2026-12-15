<?php

declare(strict_types=1);

namespace Drupal\autologout_cross_origin_logout_test\EventSubscriber;

use Drupal\Core\Routing\TrustedRedirectResponse;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Redirects the AJAX logout response to another origin.
 *
 * SSO modules send the user to their identity provider on logout. When that
 * happens during the AJAX logout request, the browser blocks the
 * cross-origin redirect and the request fails with status 0.
 */
final class CrossOriginLogoutSubscriber implements EventSubscriberInterface {

  /**
   * Replaces the AJAX logout response with a cross-origin redirect.
   *
   * @param \Symfony\Component\HttpKernel\Event\ResponseEvent $event
   *   The response event.
   */
  public function onResponse(ResponseEvent $event): void {
    if ($event->getRequest()->attributes->get('_route') === 'autologout.ajax_logout') {
      $event->setResponse(new TrustedRedirectResponse('http://127.0.0.1:9/logout'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [KernelEvents::RESPONSE => ['onResponse', -100]];
  }

}
