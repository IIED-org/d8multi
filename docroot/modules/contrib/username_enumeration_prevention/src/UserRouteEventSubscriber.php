<?php

namespace Drupal\username_enumeration_prevention;

use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Routing\RedirectDestinationInterface;
use Drupal\Core\Routing\RouteMatch;
use Drupal\Core\Routing\RouteProviderInterface;
use Drupal\Core\Routing\UrlGeneratorInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

/**
 * Modifies user-related routes to respond with 404 rather than 403.
 *
 * @package Drupal\username_enumeration_prevention
 */
class UserRouteEventSubscriber implements EventSubscriberInterface {

  /**
   * Cache CID with user route IDS.
   */
  const ROUTE_CID = 'username_enumeration_prevention_user_route_ids';

  /**
   * Request attribute set when a user route 403 was replaced with a 404.
   */
  const HIDDEN_ATTRIBUTE = '_username_enumeration_prevention_hidden';

  /**
   * Route provider.
   *
   * @var \Drupal\Core\Routing\RouteProviderInterface
   */
  protected $routeProvider;

  /**
   * Entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * A cache backend.
   *
   * @var \Drupal\Core\Cache\CacheBackendInterface
   */
  protected $cache;

  /**
   * Redirect destination.
   *
   * @var \Drupal\Core\Routing\RedirectDestinationInterface
   */
  protected $redirectDestination;

  /**
   * URL generator.
   *
   * @var \Drupal\Core\Routing\UrlGeneratorInterface
   */
  protected $urlGenerator;

  /**
   * Constructs a UserRouteEventSubscriber.
   *
   * @param \Drupal\Core\Routing\RouteProviderInterface $routeProvider
   *   Route provider.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   Entity type manager.
   * @param \Drupal\Core\Cache\CacheBackendInterface $cache
   *   A cache backend.
   * @param \Drupal\Core\Routing\RedirectDestinationInterface|null $redirectDestination
   *   Redirect destination.
   * @param \Drupal\Core\Routing\UrlGeneratorInterface|null $urlGenerator
   *   URL generator.
   */
  public function __construct(RouteProviderInterface $routeProvider, EntityTypeManagerInterface $entityTypeManager, CacheBackendInterface $cache, ?RedirectDestinationInterface $redirectDestination = NULL, ?UrlGeneratorInterface $urlGenerator = NULL) {
    $this->routeProvider = $routeProvider;
    $this->entityTypeManager = $entityTypeManager;
    $this->cache = $cache;
    // The last two arguments are optional so that subclasses written against
    // the previous signature keep working.
    // phpcs:disable DrupalPractice.Objects.GlobalDrupal.GlobalDrupal
    // @phpstan-ignore-next-line
    $this->redirectDestination = $redirectDestination ?? \Drupal::service('redirect.destination');
    // @phpstan-ignore-next-line
    $this->urlGenerator = $urlGenerator ?? \Drupal::service('url_generator');
    // phpcs:enable
  }

  /**
   * {@inheritdoc}
   */
  public function onException(ExceptionEvent $event) {
    $routeMatch = RouteMatch::createFromRequest($event->getRequest());
    if ($event->getThrowable() instanceof AccessDeniedHttpException && in_array($routeMatch->getRouteName(), $this->getUserRoutes())) {
      $this->resetDestination($event);
      $event->setThrowable(new NotFoundHttpException());
      // Flag the request, so the 404 page can be made to match the one for a
      // user that does not exist.
      // @see \Drupal\username_enumeration_prevention\Hook\UsernameEnumerationPreventionHooks::jsSettingsAlter()
      $event->getRequest()->attributes->set(static::HIDDEN_ATTRIBUTE, TRUE);
    }
  }

  /**
   * Sets the redirect destination to what a user that does not exist gets.
   *
   * Core adds the destination to the 404 page request, where the user login
   * block among others prints it. A path with a user ID that does not exist
   * matches no route, so its destination is the front page plus the query
   * string. A user that exists must not have its own path there instead.
   *
   * @param \Symfony\Component\HttpKernel\Event\ExceptionEvent $event
   *   The exception event.
   *
   * @see \Drupal\Core\Routing\RedirectDestination::get()
   * @see \Drupal\Core\RouteProcessor\RouteProcessorCurrent::processOutbound()
   */
  protected function resetDestination(ExceptionEvent $event): void {
    $query = $event->getRequest()->query;
    // A destination in the query string is used as is, whether or not the
    // user exists, so there is nothing to hide.
    if ($query->has('destination')) {
      return;
    }
    $this->redirectDestination->set($this->urlGenerator->generateFromRoute('<front>', [], ['query' => UrlHelper::filterQueryParameters($query->all())]));
  }

  /**
   * Get an array of user route IDs.
   *
   * @return array
   *   An array of user route IDs.
   */
  protected function getUserRoutes(): array {
    $userRouteIds = $this->cache->get(static::ROUTE_CID);
    if ($userRouteIds !== FALSE) {
      return $userRouteIds->data;
    }

    $userLinkTemplates = $this->entityTypeManager
      ->getDefinition('user')
      ->getLinkTemplates();

    $routes = new RouteCollection();
    foreach ($userLinkTemplates as $path) {
      $routes->addCollection($this->routeProvider->getRoutesByPattern($path));
    }

    $userRouteIds = array_keys(array_filter(iterator_to_array($routes), function (Route $route): bool {
      $parameters = $route->getOption('parameters') ?? [];
      if (is_array($parameters)) {
        foreach ($parameters as $parameter) {
          // This captures most routes, however some legacy routes don't have
          // parameters, especially views.
          if ($parameter['type'] ?? NULL === 'entity:user') {
            return TRUE;
          }
        }
      }

      return strpos($route->getPath(), '{user}') !== FALSE;
    }));

    $userRouteIds[] = 'user.cancel_confirm';
    $userRouteIds[] = 'shortcut.set_switch';
    $this->cache->set(static::ROUTE_CID, $userRouteIds, Cache::PERMANENT, ['routes']);
    return $userRouteIds;
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    $events[KernelEvents::EXCEPTION] = 'onException';
    return $events;
  }

}
