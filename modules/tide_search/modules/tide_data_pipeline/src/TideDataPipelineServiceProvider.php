<?php

namespace Drupal\tide_data_pipeline;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderBase;
use Drupal\tide_data_pipeline\ResourceType\DataPipelinesResourceTypeRepository;
use Drupal\tide_data_pipeline\Routing\DataPipelinesRouteSubscriber;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Service provider class.
 *
 * @package Drupal\tide_data_pipeline
 */
class TideDataPipelineServiceProvider extends ServiceProviderBase {

  /**
   * {@inheritdoc}
   */
  public function register(ContainerBuilder $container) {
    // Registered here rather than in services.yml because it needs the
    // JSON:API services: kernel tests may enable this module without
    // jsonapi_extras, and the container would then fail to build.
    $modules = $container->getParameter('container.modules');
    if (isset($modules['jsonapi_extras'])) {
      $container->register('tide_data_pipeline.route_subscriber', DataPipelinesRouteSubscriber::class)
        ->setArguments([new Reference('jsonapi.resource_type.repository'), '%jsonapi.base_path%'])
        ->addTag('event_subscriber');
    }
  }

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
