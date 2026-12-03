<?php

namespace Drupal\tide_data_pipeline;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderBase;
use Drupal\tide_data_pipeline\ResourceType\DataPipelinesResourceTypeRepository;

/**
 * Service provider class.
 *
 * @package Drupal\tide_data_pipeline
 */
class TideDataPipelineServiceProvider extends ServiceProviderBase {

  /**
   * {@inheritdoc}
   */
  public function alter(ContainerBuilder $container) {
    // Replaces the class of the jsonapi_extras repository, which decorates
    // jsonapi.resource_type.repository. Only one module can replace it: if
    // another module also sets its class, the last one to alter wins.
    if ($container->hasDefinition('jsonapi_extras.resource_type.repository')) {
      $container->getDefinition('jsonapi_extras.resource_type.repository')
        ->setClass(DataPipelinesResourceTypeRepository::class);
    }
  }

}
