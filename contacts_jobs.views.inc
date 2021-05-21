<?php

/**
 * @file
 * Process Views data for the contacts_jobs module.
 *
 * @ingroup views_module_handlers
 */

use Drupal\contacts_jobs\Plugin\Field\AnnualEquivalentSalaryComputed;

/**
 * Implements hook_views_data_alter().
 */
function contacts_jobs_views_data_alter(array &$data) {
  // Switch out the views filter for the computed annual salary field on search
  // indices.
  foreach ($data as $key => &$table) {
    if (substr($key, 0, 17) !== 'search_api_index_') {
      continue;
    }

    /** @var \Drupal\search_api\Entity\Index $index */
    $index = \Drupal::entityTypeManager()->getStorage('search_api_index')->load(substr($key, 17));
    foreach ($table as $column => &$info) {
      if ($field = $index->getField($column)) {
        if ($field->getDataDefinition()->getClass() === AnnualEquivalentSalaryComputed::class) {
          $info['filter']['id'] = 'contacts_jobs_salary';
        }
      }
    }
  }
}
