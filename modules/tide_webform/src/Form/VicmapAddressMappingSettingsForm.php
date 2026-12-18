<?php

declare(strict_types=1);

namespace Drupal\tide_webform\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configures stored target keys available for Vicmap address lookup mappings.
 */
final class VicmapAddressMappingSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'tide_webform_vicmap_address_lookup_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['tide_webform.vicmap_address_mappings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('tide_webform.vicmap_address_mappings');
    $keys = $config->get('available_target_keys') ?? [];

    $form['default_source_key'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Default primary key'),
      '#default_value' => $config->get('default_source_key') ?? 'num_road_address',
      '#required' => TRUE,
    ];

    $form['available_target_keys'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Available target keys'),
      '#description' => $this->t('Enter one key per line (e.g. <code>postcode</code>, <code>state</code>, <code>suburb</code>). These appear as dropdown choices when configuring the Vicmap Address Lookup element.'),
      '#default_value' => implode("\n", $keys),
      '#rows' => 10,
      '#required' => TRUE,
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $raw_lines = preg_split('/\r\n|\r|\n/', (string) $form_state->getValue('available_target_keys')) ?: [];
    $clean_keys = [];

    foreach ($raw_lines as $line) {
      $key = trim($line);
      if ($key !== '') {
        $clean_keys[$key] = $key;
      }
    }

    $this->config('tide_webform.vicmap_address_mappings')
      ->set('default_source_key', trim((string) $form_state->getValue('default_source_key')))
      ->set('available_target_keys', array_values($clean_keys))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
