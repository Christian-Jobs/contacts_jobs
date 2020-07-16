<?php

namespace Drupal\contacts_jobs_place\Plugin\PlaceHandler;

use Drupal\Core\Plugin\PluginBase;
use Drupal\entity\BundleFieldDefinition;
use Drupal\contacts_jobs_place\Entity\Place;

/**
 * PlaceHandlerBase.
 */
class PlaceHandlerBase extends PluginBase implements PlaceHandlerInterface {

  /**
   * {@inheritdoc}
   */
  public function fieldDefinitions(array $base_field_definitions) {
    $fields = [];

    $fields['geo'] = BundleFieldDefinition::create('geofield')
      ->setLabel('Geolocation')
      ->setRevisionable(TRUE)
      ->setRequired(TRUE)
      ->setProvider('contacts_jobs_place')
      ->setDisplayConfigurable('view', TRUE)
      ->setDisplayConfigurable('form', TRUE);

    return $fields;
  }

  /**
   * {@inheritdoc}
   */
  public function onPreSave(Place $place) {
  }

  /**
   * {@inheritdoc}
   */
  public function onChange(Place $place, $name) {
  }

}
