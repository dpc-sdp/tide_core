<?php

declare(strict_types=1);

namespace Drupal\tide_webform\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\webform\WebformInterface;

/**
 * Manages target key options and defaults for Vicmap address lookup elements.
 */
final class VicmapAddressMappingManager {

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Returns the default target key for the lookup field itself.
   */
  public function getDefaultSourceKey(): string {
    $config = $this->configFactory->get('tide_webform.vicmap_address_mappings');
    $configured = trim((string) ($config->get('default_source_key') ?? ''));
    return $configured !== '' ? $configured : 'num_road_address';
  }

  /**
   * Returns available target keys as [key => label].
   *
   * @return array
   *   <string, string>
   */
  public function getTargetKeyOptions(): array {
    $config = $this->configFactory->get('tide_webform.vicmap_address_mappings');
    $keys = $config->get('available_target_keys');

    if (!is_array($keys) || $keys === []) {
      return [
        'num_road_address' => 'num_road_address',
        'postcode' => 'postcode',
        'suburb' => 'suburb',
        'state' => 'state',
      ];
    }

    $options = [];
    foreach ($keys as $key => $label) {
      if (is_int($key) && is_scalar($label)) {
        $k = trim((string) $label);
        if ($k !== '') {
          $options[$k] = $k;
        }
      }
      elseif (is_scalar($key)) {
        $k = trim((string) $key);
        if ($k !== '') {
          $options[$k] = is_scalar($label) && (string) $label !== '' ? (string) $label : $k;
        }
      }
    }

    return $options;
  }

  /**
   * Extracts all vicmap_address_lookup #field_mappings from a webform.
   *
   * @return array
   *   <string, array<string, string>>
   */
  public function getWebformMappings(WebformInterface $webform): array {
    $result = [];
    foreach ($webform->getElementsDecodedAndFlattened() as $key => $element) {
      if (!is_string($key) || !is_array($element)) {
        continue;
      }
      if (($element['#type'] ?? '') === 'vicmap_address_lookup' && isset($element['#field_mappings']) && is_array($element['#field_mappings'])) {
        $result[$key] = $element['#field_mappings'];
      }
    }
    return $result;
  }

}
