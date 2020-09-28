<?php

namespace Drupal\contacts_jobs\Plugin\Field\FieldFormatter;

use Drupal\Component\Render\FormattableMarkup;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\contacts_jobs\Plugin\Field\FieldType\SalaryItem;

/**
 * The salary default formatter.
 *
 * @FieldFormatter(
 *   id = "contacts_jobs_salary_default",
 *   label = @Translation("Salary default"),
 *   field_types = {
 *     "contacts_jobs_salary"
 *   }
 * )
 *
 * @package Drupal\contacts_jobs\Plugin\Field\FieldFormatter
 */
class SalaryDefault extends FormatterBase {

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

    $periods = SalaryItem::getSalaryTypeOptions(TRUE);
    foreach ($items as $delta => $item) {
      $period_formatted = $periods[$item->type ?: SalaryItem::TYPE_PA];
      $min_formatted = $item->min . $item->currency_code;
      $max_formatted = $item->max . $item->currency_code;

      if (\Drupal::moduleHandler()->moduleExists('commerce_price')) {
        /** @var \CommerceGuys\Intl\Formatter\CurrencyFormatterInterface $currency_formatter */
        $currency_formatter = \Drupal::service('commerce_price.currency_formatter');
        $min_formatted = $currency_formatter->format($item->min ?: '0', $item->currency_code);
        $max_formatted = $currency_formatter->format($item->max ?: '0', $item->currency_code);
      }

      $arguments = [
        '@min' => $min_formatted,
        '@max' => $max_formatted,
        '@period' => $period_formatted,
      ];

      if (empty($item->min) || $item->min == '0') {
        $elements[$delta]['#markup'] = $this->t('Up to @max @period', $arguments);
      }
      elseif (empty($item->max) || $item->max == '0') {
        $elements[$delta]['#markup'] = $this->t('More than @min @period', $arguments);
      }
      elseif ($item->min != $item->max) {
        $elements[$delta]['#markup'] = $this->t('Between @min and @max @period', $arguments);
      }
      else {
        $elements[$delta]['#markup'] = new FormattableMarkup('@min @period', $arguments);
      }
    }

    return $elements;
  }

}
