<?php

namespace Drupal\tide_breadcrumbs;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Cache\CacheableDependencyInterface;
use Drupal\Core\Field\FieldItemList;
use Drupal\Core\TypedData\ComputedItemListTrait;
use Drupal\node\NodeInterface;

/**
 * Represents the computed breadcrumb trail field for nodes.
 *
 * This field dynamically generates a breadcrumb trail based on the node's
 * primary site and section site taxonomy terms, bridging multiple menu
 * structures into a single unified trail.
 *
 * The field exposes the cacheability of the trail itself, so JSON:API only adds
 * the breadcrumb cache tags to responses that output the breadcrumb. Do not add
 * them to the node: nodes are shared through the entity cache, which leaks the
 * tags into unrelated responses such as the menu linkset endpoint.
 */
class BreadcrumbComputedField extends FieldItemList implements CacheableDependencyInterface {
  use ComputedItemListTrait;

  /**
   * Computes the breadcrumb trail value.
   *
   * Fetches the trail from the tide_breadcrumbs.breadcrumb_builder service
   * and populates the field items with 'title' and
   * 'url' properties for each crumb.
   */
  protected function computeValue() {
    $node = $this->getEntity();
    // Ensure we are working with a node entity.
    if (!$node instanceof NodeInterface) {
      return;
    }

    /** @var \Drupal\tide_breadcrumbs\TideBreadcrumbBuilder $breadcrumb_service */
    $breadcrumb_service = \Drupal::service('tide_breadcrumbs.breadcrumb_builder');
    $trail = $breadcrumb_service->buildFullTrail($node);
    $this->list = [];

    if (!empty($trail) && is_array($trail)) {
      foreach ($trail as $delta => $item) {
        // Create an item for each crumb in the trail.
        $this->list[$delta] = $this->createItem($delta, [
          'title' => $item['title'],
          'url' => $item['url'],
        ]);
      }
    }
  }

  /**
   * {@inheritdoc}
   *
   * Overridden to ensure the value is computed before being returned.
   */
  public function getValue() {
    if (!$this->valueComputed) {
      $this->computeValue();
    }
    return parent::getValue();
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheTags() {
    $node = $this->getEntity();
    if (!$node instanceof NodeInterface) {
      return [];
    }
    return \Drupal::service('tide_breadcrumbs.breadcrumb_builder')->getCacheTags($node);
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheContexts() {
    return \Drupal::service('tide_breadcrumbs.breadcrumb_builder')->getCacheContexts();
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheMaxAge() {
    return Cache::PERMANENT;
  }

}
