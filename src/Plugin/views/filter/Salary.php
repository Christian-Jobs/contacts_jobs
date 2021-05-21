<?php

namespace Drupal\contacts_jobs\Plugin\views\filter;

use Drupal\contacts_jobs\Plugin\Field\AnnualEquivalentSalaryComputed;
use Drupal\contacts_jobs\Plugin\Field\FieldType\SalaryItem;
use Drupal\Core\Form\FormStateInterface;
use Drupal\search_api\Plugin\views\filter\SearchApiNumeric;

/**
 * Defines a filter for filtering job salary amount.
 *
 * @ingroup views_filter_handlers
 *
 * @ViewsFilter("contacts_jobs_salary")
 */
class Salary extends SearchApiNumeric {

  /**
   * {@inheritdoc}
   */
  public function acceptExposedInput($input) {
    $rc = parent::acceptExposedInput($input);
    if (!empty($this->value['value'])) {
      $this->value['value'] = AnnualEquivalentSalaryComputed::calculateAnnualEquivalentSalary($this->value['value'], $this->value['type']);
    }
    return $rc;
  }

  /**
   * {@inheritdoc}
   */
  protected function valueForm(&$form, FormStateInterface $form_state) {
    parent::valueForm($form, $form_state);

    // Update the exposed user input defaults.
    if ($form_state->get('exposed')) {
      $user_input = $form_state->getUserInput();
      $identifier = $this->options['expose']['identifier'];
      if (!is_array($user_input[$identifier])) {
        $user_input[$identifier] = [
          'value' => $user_input[$identifier],
          'type' => $this->value['type'] ?? NULL,
        ];
        $form_state->setUserInput($user_input);
      }
    }

    // Handle the parent simplifying the filter when we only have one value as
    // we still need nesting for our additional field.
    if (isset($form['value']['#type'])) {
      // Update the form array.
      $form['value'] = [
        '#tree' => TRUE,
        'value' => $form['value'],
      ];
    }

    // Modify the types of the inputs to use numeric.
    foreach (['value', 'min', 'max'] as $key) {
      if (isset($form['value'][$key])) {
        $form['value'][$key]['#type'] = 'number';
      }
    }

    // Add in a dropdown underneath that allows selecting the salary period.
    $form['value']['type']['#type'] = 'select';
    $form['value']['type']['#options'] = SalaryItem::getSalaryTypeOptions(FALSE);
    $form['value']['type']['#default_value'] = SalaryItem::TYPE_PA;
    $form['value']['type']['#size'] = 1;
  }

}
