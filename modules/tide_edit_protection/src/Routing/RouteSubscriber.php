<?php

namespace Drupal\tide_edit_protection\Routing;

use Drupal\Core\Routing\RouteSubscriberBase;
use Symfony\Component\Routing\RouteCollection;

/**
 * Alters content lock routes.
 */
class RouteSubscriber extends RouteSubscriberBase {

  /**
   * {@inheritdoc}
   */
  protected function alterRoutes(RouteCollection $collection) {
    // Content lock only checks the "break content lock" permission or lock
    // ownership. Also require update access to the node, so that site
    // restrictions apply.
    if ($route = $collection->get('content_lock.break_lock.node')) {
      $route->setRequirement('_entity_access', 'entity.update');
    }
  }

}
