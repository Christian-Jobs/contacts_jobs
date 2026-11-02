<?php

namespace Drupal\contacts_jobs\Plugin\Field\FieldWidget;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\WidgetBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\contacts_jobs\Plugin\Field\FieldType\SalaryItem;

/**
 * Provides a widget for entering salary data.
 *
 * @FieldWidget(
 *   id = "contacts_jobs_salary_default",
 *   label = @Translation("Default Salary Widget"),
 *   field_types = {
 *     "contacts_jobs_salary"
 *   }
 * )
 */
class SalaryDefault extends WidgetBase {

  /**
   * {@inheritdoc}
   */
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state) {
    $element += [
      '#type' => 'fieldset',
      '#attributes' => [
        'class' => ['salary-widget-default'],
      ],
      '#attached' => [
        'library' => [
          'contacts_jobs/contacts_jobs.salary.widget',
        ],
      ],
    ];

    $element['fulltime_text'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => $this->t('Please enter the full time equivalent salary.'),
    ];

    $min = NULL;
    if (isset($items->get($delta)->min)) {
      $min = round($items->get($delta)->min, 2);
    }

    $element['min'] = [
      '#type' => 'number',
      '#step' => '.01',
      '#title' => $this->t('Minimum'),
      '#title_display' => 'invisible',
      '#size' => 10,
      '#default_value' => $min,
      '#wrapper_attributes' => [
        'class' => ['inline-item'],
      ],
    ];

    $max = NULL;
    if (isset($items->get($delta)->max)) {
      $max = round($items->get($delta)->max, 2);
    }

    $element['max'] = [
      '#type' => 'number',
      '#step' => '.01',
      '#title' => $this->t('Maximum'),
      '#title_display' => 'invisible',
      '#size' => 10,
      '#default_value' => $max,
      '#wrapper_attributes' => [
        'class' => ['inline-item'],
      ],
    ];
    $element['currency_code'] = [
      '#type' => 'value',
      '#value' => $items->get($delta)->currency_code,
      '#wrapper_attributes' => [
        'class' => ['inline-item'],
      ],
    ];

    $currency_repository = NULL;
    if (\Drupal::moduleHandler()->moduleExists('commerce_price')) {
      /** @var \CommerceGuys\Intl\Currency\CurrencyRepositoryInterface $currency_repository */
      $currency_repository = \Drupal::service('commerce_price.currency_repository');
    }

    $currency_codes = $items->getFieldDefinition()->getSetting('allowed_currency_codes');
    if (count($currency_codes) === 1) {
      $ccode_prefix = $ccode_suffix = "";

      if ($currency_repository) {
        $currency = $currency_repository->get(key($currency_codes));
        $ccode_prefix = $currency->getSymbol();
      }
      else {
        $ccode_suffix = key($currency_codes);
      }

      $element['min']['#field_prefix'] = $items->getFieldDefinition()->getSetting('is_range') ? $this->t('Between @code', ['@code' => $ccode_prefix]) : $ccode_prefix;
      $element['min']['#field_suffix'] = $ccode_suffix;
      $element['max']['#field_prefix'] = $this->t('and @code', ['@code' => $ccode_prefix]);
      $element['max']['#field_suffix'] = $ccode_suffix;

      if (empty($element['currency_code']['#value'])) {
        $element['currency_code']['#value'] = key($currency_codes);
      }
    }
    else {
      $element['min']['#field_prefix'] = $items->getFieldDefinition()->getSetting('is_range') ? $this->t('Between') : '';
      $element['max']['#field_prefix'] = $this->t('and');

      $currency_options = [];
      foreach ($currency_codes as $currency_code) {
        $currency_options[$currency_code] = $currency_repository ? $currency_repository->get($currency_code)->getName() : $currency_code;
      }

      $element['currency_code'] = [
        '#type' => 'select',
        '#title' => $this->t('Currency'),
        '#title_display' => 'invisible',
        '#options' => $currency_options,
        '#default_value' => $items->get($delta)->currency_code,
        '#wrapper_attributes' => [
          'class' => ['inline-item'],
        ],
      ];
    }

    $element['type'] = [
      '#type' => 'select',
      '#title' => $this->t("Period"),
      '#title_display' => 'invisible',
      '#options' => SalaryItem::getSalaryTypeOptions(FALSE),
      '#default_value' => $items->get($delta)->type,
      '#wrapper_attributes' => [
        'class' => ['inline-item'],
      ],
    ];

    if ($items->getFieldDefinition()->getSetting('has_description')) {
      $element['desc'] = [
        '#type' => 'textarea',
        '#title' => $this->t('Salary Description'),
        '#size' => 3,
        '#default_value' => $items->get($delta)->get('desc')->getValue(),
      ];
    }

    // If the field isn't a range of salaries, remove the max component.
    if (!$items->getFieldDefinition()->getSetting('is_range')) {
      unset($element['max']);
    }

    return $element;
  }

}
