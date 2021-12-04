<?php

namespace Drupal\contacts_jobs_commerce;

use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\entity\BundleFieldDefinition;

/**
 * Helper class for field definitions.
 */
class FieldHelper {

  /**
   * Get the field storage definitions.
   *
   * @param string $entity_type_id
   *   The entity type ID.
   *
   * @return \Drupal\Core\Field\FieldStorageDefinitionInterface[]
   *   The field storage definitions.
   */
  public static function getFieldStorageDefinitions(string $entity_type_id): array {
    $definitions = [];
    foreach (static::getBundleFieldDefinitions($entity_type_id, NULL) as $name => $definition) {
      $definitions[$name] = $definition->getFieldStorageDefinition();
    }
    return $definitions;
  }

  /**
   * Get the bundle field definitions.
   *
   * @param string $entity_type_id
   *   The entity type ID.
   * @param string|null $bundle
   *   The bundle, or NULL for all.
   *
   * @return \Drupal\Core\Field\FieldDefinitionInterface[]
   *   The field definitions.
   */
  public static function getBundleFieldDefinitions(string $entity_type_id, ?string $bundle): array {
    $definitions = [];

    if ($entity_type_id === 'commerce_order' && ($bundle === NULL || $bundle === 'contacts_job')) {
      self::addPlacedByDefinition($definitions, $bundle);
    }
    elseif ($entity_type_id === 'commerce_product' && ($bundle === NULL || $bundle === 'contacts_job_posting')) {
      $definitions['cj_post_duration'] = BundleFieldDefinition::create('string')
        ->setName('cj_post_duration')
        ->setTargetEntityTypeId('commerce_product')
        ->setTargetBundle($bundle)
        ->setLabel('Posting duration')
        ->setRequired(TRUE)
        ->setDefaultValue('P3M')
        ->setSetting('max_length', 31)
        ->setDisplayConfigurable('form', TRUE)
        ->setDisplayOptions('form', ['type' => 'hidden'])
        ->setDisplayConfigurable('view', TRUE)
        ->setDisplayOptions('view', ['type' => 'hidden']);

      $definitions['cj_promoted_duration'] = BundleFieldDefinition::create('string')
        ->setName('cj_promoted_duration')
        ->setTargetEntityTypeId('commerce_product')
        ->setTargetBundle($bundle)
        ->setLabel('Promoted duration')
        ->setRequired(FALSE)
        ->setDefaultValue('')
        ->setSetting('max_length', 31)
        ->setDisplayConfigurable('form', TRUE)
        ->setDisplayOptions('form', ['type' => 'hidden'])
        ->setDisplayConfigurable('view', TRUE)
        ->setDisplayOptions('view', ['type' => 'hidden']);

      $definitions['cj_allowed_workflows'] = BundleFieldDefinition::create('list_string')
        ->setName('cj_allowed_workflows')
        ->setTargetEntityTypeId('commerce_product')
        ->setTargetBundle($bundle)
        ->setLabel('Allowed workflows')
        ->setDescription('The workflows this product is available for. If non are selected, it will be available for all.')
        ->setRequired(FALSE)
        ->setCardinality(FieldStorageDefinitionInterface::CARDINALITY_UNLIMITED)
        ->setSetting('allowed_values', [
          'post' => new TranslatableMarkup('New job posting'),
          'repost' => new TranslatableMarkup('Extensions'),
        ])
        ->setDisplayConfigurable('form', TRUE)
        ->setDisplayOptions('form', ['type' => 'hidden'])
        ->setDisplayConfigurable('view', TRUE)
        ->setDisplayOptions('view', ['type' => 'hidden']);
    }

    return $definitions;
  }

  /**
   * Add the placed by field definition.
   *
   * @param array $definitions
   *   The field definitions.
   * @param string|null $bundle
   *   The bundle the field is going on.
   */
  public static function addPlacedByDefinition(array &$definitions, ?string $bundle): void {
    $definitions['cj_placed_by'] = BundleFieldDefinition::create('entity_reference')
      ->setName('cj_placed_by')
      ->setTargetEntityTypeId('commerce_order')
      ->setTargetBundle($bundle)
      ->setLabel('Placed by')
      ->setRequired(TRUE)
      ->setDisplayConfigurable('form', FALSE)
      ->setDisplayConfigurable('view', TRUE)
      ->setSetting('target_type', 'user')
      ->setSetting('handler', 'search_api')
      ->setSetting('handler_settings', [
        'index' => 'contacts_index',
        'conditions' => [['roles', 'crm_indiv']],
      ]);
  }

}
