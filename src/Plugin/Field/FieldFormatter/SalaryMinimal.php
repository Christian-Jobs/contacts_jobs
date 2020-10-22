<?php

namespace Drupal\contacts_jobs\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\FieldItemListInterface;

/**
 * The salary minimal formatter.
 *
 * @FieldFormatter(
 *   id = "contacts_jobs_salary_minimal",
 *   label = @Translation("Salary minimal"),
 *   field_types = {
 *     "contacts_jobs_salary"
 *   }
 * )
 */
class SalaryMinimal extends SalaryDefault {

  /**
   * Builds a renderable array for a field value.
   *
   * @param \Drupal\Core\Field\FieldItemListInterface $items
   *   The field values to be rendered.
   * @param string $langcode
   *   The language that should be used to render the field.
   *
   * @return array
   *   A renderable array for $items, as an array of child elements keyed by
   *   consecutive numeric indexes starting from 0.
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $elements = [];

    foreach ($items as $delta => $item) {
      $min_formatted = $item->min . $item->currency_code;
      $max_formatted = $item->max . $item->currency_code;

      if (\Drupal::moduleHandler()->moduleExists('commerce_price')) {
        /** @var \CommerceGuys\Intl\Formatter\CurrencyFormatterInterface $currency_formatter */
        $currency_formatter = \Drupal::service('commerce_price.currency_formatter');
        $options = [
          'minimum_fraction_digits' => 0,
          'rounding_mode' => PHP_ROUND_HALF_UP,
        ];
        $min_formatted = str_replace(',000', 'K', $currency_formatter->format($item->min ?: '0', $item->currency_code, $options));
        $max_formatted = str_replace(',000', 'K', $currency_formatter->format($item->max ?: '0', $item->currency_code, $options));
      }

      if ($item->min == '0') {
        $elements[$delta] = [
          '#type' => 'inline_template',
          '#template' => '<={{ max }} {{ type }}',
          '#context' => [
            'max' => $max_formatted,
            'type' => $item->type,
          ],
        ];
      }
      elseif ($item->max == '0') {
        $elements[$delta] = [
          '#type' => 'inline_template',
          '#template' => '{{ min }}+ {{ type }}',
          '#context' => [
            'min' => $min_formatted,
            'type' => $item->type,
          ],
        ];
      }
      elseif ($item->min != $item->max) {
        // The text value has no text format assigned to it, so the user input
        // should equal the output, including newlines.
        $elements[$delta] = [
          '#type' => 'inline_template',
          '#template' => '{{ min }} - {{ max }} {{ type }}',
          '#context' => [
            'min' => $min_formatted,
            'max' => $max_formatted,
            'type' => $item->type,
          ],
        ];
      }
      else {
        $elements[$delta] = [
          '#type' => 'inline_template',
          '#template' => '{{ value|nl2br }}',
          '#context' => ['value' => $item->desc],
        ];
      }
    }

    return $elements;
  }

}
