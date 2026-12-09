<?php

declare(strict_types=1);

namespace Drupal\tide_webform\Plugin\WebformElement;

use Drupal\Core\Form\FormStateInterface;
use Drupal\webform\Plugin\WebformElement\TextField;
use Drupal\webform\WebformInterface;

/**
 * Provides a 'vicmap_address_lookup' text field element with field key mapping.
 *
 * @WebformElement(
 *   id = "vicmap_address_lookup",
 *   label = @Translation("Vicmap Address Lookup"),
 *   description = @Translation("A textfield for Vicmap address lookup with configurable field key mappings."),
 *   category = @Translation("Advanced elements"),
 * )
 */
class VicmapAddressLookup extends TextField {

  /**
   * {@inheritdoc}
   */
  public function getDefaultProperties() {
    return parent::getDefaultProperties() + [
      'field_mappings' => [],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);

    /** @var \Drupal\tide_webform\Service\VicmapAddressMappingManager $manager */
    $manager = \Drupal::service('tide_webform.vicmap_address_mapping_manager');
    $target_key_options = $manager->getTargetKeyOptions();
    $default_source_key = $manager->getDefaultSourceKey();

    $webform = $this->resolveWebform($form_state);
    $element_properties = $form_state->get('element_properties');
    if (!is_array($element_properties)) {
      $element_properties = [];
    }

    $current_key = $this->resolveElementKey($form, $form_state);
    $webform_field_options = $this->getWebformFieldOptions($webform, $current_key);

    $saved_mappings = $this->resolveSavedMappings($element_properties);

    // Separate self-mapping target key from sibling field rows.
    $self_target_key = $default_source_key;
    $sibling_rows = [];
    foreach ($saved_mappings as $source_field => $target_key) {
      $source_str = (string) $source_field;
      $target_str = (string) $target_key;

      if ($source_str === '' || $target_str === '') {
        continue;
      }

      if ($current_key !== '' && $source_str === $current_key) {
        $self_target_key = $target_str;
        continue;
      }

      $sibling_rows[] = [
        'source_field' => $source_str,
        'target_key' => $target_str,
      ];
    }

    $row_count = $form_state->get('vicmap_mapping_row_count');
    if (!is_int($row_count) || $row_count < 1) {
      $row_count = max(3, count($sibling_rows) + 1);
      $form_state->set('vicmap_mapping_row_count', $row_count);
    }

    $wrapper_id = 'vicmap-field-mappings-wrapper';

    $form['vicmap_mapping'] = [
      '#type' => 'details',
      '#title' => $this->t('Vicmap Address Field Mapping'),
      '#open' => TRUE,
      '#weight' => -15,
    ];

    $form['vicmap_mapping']['vicmap_source_key'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Primary Vicmap key for this field'),
      '#description' => $this->t('Mapped automatically to this field key in <code>#field_mappings</code> (e.g. <code>num_road_address</code>).'),
      '#default_value' => $self_target_key,
      '#required' => TRUE,
    ];

    $form['vicmap_mapping']['mappings_container'] = [
      '#type' => 'container',
      '#id' => $wrapper_id,
    ];

    $form['vicmap_mapping']['mappings_container']['mappings_table'] = [
      '#type' => 'table',
      '#header' => [
        $this->t('Webform Field'),
        $this->t('Mapped Target Key'),
      ],
      '#empty' => $this->t('No fields available on this webform to map.'),
    ];

    for ($i = 0; $i < $row_count; $i++) {
      $selected_source = $sibling_rows[$i]['source_field'] ?? '';
      $selected_target = $sibling_rows[$i]['target_key'] ?? '';

      $row_target_options = $target_key_options;
      if ($selected_target !== '' && !isset($row_target_options[$selected_target])) {
        $row_target_options = [$selected_target => $selected_target] + $row_target_options;
      }

      $form['vicmap_mapping']['mappings_container']['mappings_table'][$i]['source_field'] = [
        '#type' => 'select',
        '#title' => $this->t('Webform field @num', ['@num' => $i + 1]),
        '#title_display' => 'invisible',
        '#options' => ['' => $this->t('- Select webform field -')] + $webform_field_options,
        '#default_value' => $selected_source,
        '#parents' => ['properties', 'vicmap_mapping', 'mappings_container', 'mappings_table', $i, 'source_field'],
      ];

      $form['vicmap_mapping']['mappings_container']['mappings_table'][$i]['target_key'] = [
        '#type' => 'select',
        '#title' => $this->t('Target key @num', ['@num' => $i + 1]),
        '#title_display' => 'invisible',
        '#options' => ['' => $this->t('- Select target key -')] + $row_target_options,
        '#default_value' => $selected_target,
        '#parents' => ['properties', 'vicmap_mapping', 'mappings_container', 'mappings_table', $i, 'target_key'],
      ];
    }

    $form['vicmap_mapping']['mappings_container']['add_mapping_row'] = [
      '#type' => 'submit',
      '#value' => $this->t('Add another field mapping'),
      '#submit' => [static::class . '::addMappingRowSubmit'],
      '#ajax' => [
        'callback' => static::class . '::addMappingRowAjaxCallback',
        'wrapper' => $wrapper_id,
      ],
      '#limit_validation_errors' => [],
    ];

    return $form;
  }

  /**
   * Submit handler to add another mapping row.
   */
  public static function addMappingRowSubmit(array &$form, FormStateInterface $form_state): void {
    $current_count = (int) ($form_state->get('vicmap_mapping_row_count') ?? 3);
    $form_state->set('vicmap_mapping_row_count', $current_count + 1);
    $form_state->setRebuild(TRUE);
  }

  /**
   * AJAX callback returning the updated mappings container.
   */
  public static function addMappingRowAjaxCallback(array &$form, FormStateInterface $form_state): array {
    return $form['properties']['vicmap_mapping']['mappings_container'] ?? [];
  }

  /**
   * {@inheritdoc}
   */
  public function validateConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::validateConfigurationForm($form, $form_state);

    $this->extractSiblingMappings($form_state, TRUE);
  }

  /**
   * {@inheritdoc}
   */
  public function getConfigurationFormProperties(array &$form, FormStateInterface $form_state) {
    $properties = parent::getConfigurationFormProperties($form, $form_state);

    // Do not persist wrapper UI state as element properties.
    unset($properties['#vicmap_mapping'], $properties['#vicmap_source_key']);

    $current_key = $this->resolveElementKey($form, $form_state);
    $self_target_key = $this->extractSelfTargetKey($form_state);
    $sibling_mappings = $this->extractSiblingMappings($form_state, FALSE);

    if ($current_key !== '') {
      unset($sibling_mappings[$current_key]);
    }

    $combined_mappings = [];
    if ($current_key !== '' && $self_target_key !== '') {
      $combined_mappings[$current_key] = $self_target_key;
    }
    $combined_mappings += $sibling_mappings;

    $properties['#field_mappings'] = $combined_mappings;

    return $properties;
  }

  /**
   * Resolves the element machine key from form values, form object, or state.
   */
  protected function resolveElementKey(array $form, FormStateInterface $form_state): string {
    $key_from_state = $form_state->getValue('key');
    if (is_scalar($key_from_state) && trim((string) $key_from_state) !== '') {
      return trim((string) $key_from_state);
    }

    $user_input = $form_state->getUserInput();
    if (is_array($user_input) && isset($user_input['key']) && is_scalar($user_input['key'])) {
      $trimmed = trim((string) $user_input['key']);
      if ($trimmed !== '') {
        return $trimmed;
      }
    }

    $form_object = $form_state->getFormObject();
    if (is_object($form_object) && method_exists($form_object, 'getKey')) {
      $obj_key = $form_object->getKey();
      if (is_scalar($obj_key) && trim((string) $obj_key) !== '') {
        return trim((string) $obj_key);
      }
    }

    $element_properties = $form_state->get('element_properties');
    if (is_array($element_properties) && isset($element_properties['webform_key']) && is_scalar($element_properties['webform_key'])) {
      return trim((string) $element_properties['webform_key']);
    }

    return (string) ($form_state->get('element_key') ?? '');
  }

  /**
   * Extracts the target key configured for the current lookup field itself.
   */
  protected function extractSelfTargetKey(FormStateInterface $form_state): string {
    $candidates = [
      $form_state->getValue(['vicmap_mapping', 'vicmap_source_key']),
      $form_state->getValue('vicmap_source_key'),
    ];

    $user_input = $form_state->getUserInput();
    if (is_array($user_input)) {
      if (isset($user_input['properties']['vicmap_mapping']['vicmap_source_key'])) {
        $candidates[] = $user_input['properties']['vicmap_mapping']['vicmap_source_key'];
      }
      if (isset($user_input['vicmap_mapping']['vicmap_source_key'])) {
        $candidates[] = $user_input['vicmap_mapping']['vicmap_source_key'];
      }
    }

    foreach ($candidates as $candidate) {
      if (is_scalar($candidate)) {
        $trimmed = trim((string) $candidate);
        if ($trimmed !== '') {
          return $trimmed;
        }
      }
    }

    /** @var \Drupal\tide_webform\Service\VicmapAddressMappingManager $manager */
    $manager = \Drupal::service('tide_webform.vicmap_address_mapping_manager');
    return $manager->getDefaultSourceKey();
  }

  /**
   * Extracts [source_field => target_key] sibling mappings.
   *  
   * @return array
   *   <string, string>
   */
  protected function extractSiblingMappings(FormStateInterface $form_state, bool $add_errors): array {
    $rows = $this->extractTableRows($form_state);
    $mappings = [];

    foreach ($rows as $row) {
      if (!is_array($row)) {
        continue;
      }

      $source_field = isset($row['source_field']) && is_scalar($row['source_field'])
        ? trim((string) $row['source_field'])
        : '';
      $target_key = isset($row['target_key']) && is_scalar($row['target_key'])
        ? trim((string) $row['target_key'])
        : '';

      if ($source_field === '' && $target_key === '') {
        continue;
      }

      if ($source_field !== '' && $target_key === '') {
        if ($add_errors) {
          $form_state->setErrorByName('vicmap_mapping][mappings_container][mappings_table', $this->t('Please select a target key for webform field %field.', [
            '%field' => $source_field,
          ]));
        }
        continue;
      }

      if ($source_field === '' && $target_key !== '') {
        if ($add_errors) {
          $form_state->setErrorByName('vicmap_mapping][mappings_container][mappings_table', $this->t('Please select a webform field for target key %key.', [
            '%key' => $target_key,
          ]));
        }
        continue;
      }

      $mappings[$source_field] = $target_key;
    }

    return $mappings;
  }

  /**
   * Extracts table rows from form state values or POST user input.
   *
   * @return array
   *   <int|string, mixed>
   */
  protected function extractTableRows(FormStateInterface $form_state): array {
    $candidates = [
      $form_state->getValue(['properties', 'vicmap_mapping', 'mappings_container', 'mappings_table']),
      $form_state->getValue(['vicmap_mapping', 'mappings_container', 'mappings_table']),
    ];

    $user_input = $form_state->getUserInput();
    if (is_array($user_input) && isset($user_input['properties']['vicmap_mapping']['mappings_container']['mappings_table'])) {
      $candidates[] = $user_input['properties']['vicmap_mapping']['mappings_container']['mappings_table'];
    }

    foreach ($candidates as $candidate) {
      if (is_array($candidate) && $candidate !== []) {
        return $candidate;
      }
    }

    return [];
  }

  /**
   * Resolves saved mappings when building the configuration form.
   *
   * @return array
   *   <string, string>
   */
  protected function resolveSavedMappings(array $element_properties): array {
    if (isset($element_properties['field_mappings']) && is_array($element_properties['field_mappings']) && $element_properties['field_mappings'] !== []) {
      return $element_properties['field_mappings'];
    }

    return [];
  }

  /**
   * Resolves the parent Webform entity from form state.
   */
  protected function resolveWebform(FormStateInterface $form_state): ?WebformInterface {
    $form_object = $form_state->getFormObject();
    if (is_object($form_object) && method_exists($form_object, 'getWebform')) {
      $webform = $form_object->getWebform();
      if ($webform instanceof WebformInterface) {
        return $webform;
      }
    }
    return NULL;
  }

  /**
   * Collects eligible webform elements as [key => "Title (key)"] options.
   *
   * Restricted to textfield, select, and textarea elements on the webform.
   *
   * @return array
   *   <string, string>
   */
  protected function getWebformFieldOptions(?WebformInterface $webform, string $exclude_key): array {
    if (!$webform) {
      return [];
    }

    $allowed_types = [
      'textfield',
      'select',
      'textarea',
    ];

    $options = [];
    foreach ($webform->getElementsDecodedAndFlattened() as $key => $element) {
      if (!is_string($key) || $key === $exclude_key || !is_array($element)) {
        continue;
      }

      $type = (string) ($element['#type'] ?? '');
      if (!in_array($type, $allowed_types, TRUE)) {
        continue;
      }

      $title = (string) ($element['#title'] ?? $key);
      $options[$key] = sprintf('%s (%s)', $title, $key);
    }

    return $options;
  }

}
