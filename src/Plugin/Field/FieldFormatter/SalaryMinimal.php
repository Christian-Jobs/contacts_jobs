<?php

namespace Drupal\contacts_jobs\Plugin\Field\FieldFormatter;

use Drupal\commerce_price\Price;
use Drupal\Component\Render\FormattableMarkup;
use Drupal\contacts_jobs\Plugin\Field\FieldType\SalaryItem;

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
class SalaryMinimal extends SalaryBase {

  /**
   * {@inheritdoc}
   */
  protected function formatAmount(Price $amount): string {
    $formatted = parent::formatAmount($amount);

    // Swap out thousands for K shorthand. Pattern matches both formatted and
    // unformatted numbers.
    $formatted = preg_replace('#,?000(\.00)?(\s|$)#', 'K$2', $formatted);

    return $formatted;
  }

  /**
   * {@inheritdoc}
   */
  protected function formatSingle(Price $amount, string $type): string {
    return new FormattableMarkup('@amount @type', [
      '@amount' => $this->formatAmount($amount),
      '@type' => SalaryItem::getSalaryTypeOptions(TRUE)[$type],
    ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function formatMin(Price $amount, string $type): string {
    return new FormattableMarkup('@amount+ @type', [
      '@amount' => $this->formatAmount($amount),
      '@type' => SalaryItem::getSalaryTypeOptions(TRUE)[$type],
    ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function formatMax(Price $amount, string $type): string {
    return new FormattableMarkup('<=@amount @type', [
      '@amount' => $this->formatAmount($amount),
      '@type' => SalaryItem::getSalaryTypeOptions(TRUE)[$type],
    ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function formatRange(Price $min, Price $max, string $type): string {
    return new FormattableMarkup('@min - @max @type', [
      '@min' => $this->formatAmount($min),
      '@max' => $this->formatAmount($max),
      '@type' => SalaryItem::getSalaryTypeOptions(TRUE)[$type],
    ]);
  }

}
