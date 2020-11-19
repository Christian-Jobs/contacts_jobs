<?php

namespace Drupal\contacts_jobs\Plugin\Field\FieldFormatter;

use Drupal\commerce_price\Price;
use Drupal\Component\Render\FormattableMarkup;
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
class SalaryDefault extends SalaryBase {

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
    return new FormattableMarkup('More than @amount @type', [
      '@amount' => $this->formatAmount($amount),
      '@type' => SalaryItem::getSalaryTypeOptions(TRUE)[$type],
    ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function formatMax(Price $amount, string $type): string {
    return new FormattableMarkup('Up to @amount @type', [
      '@amount' => $this->formatAmount($amount),
      '@type' => SalaryItem::getSalaryTypeOptions(TRUE)[$type],
    ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function formatRange(Price $min, Price $max, string $type): string {
    return new FormattableMarkup('Between @min and @max @type', [
      '@min' => $this->formatAmount($min),
      '@max' => $this->formatAmount($max),
      '@type' => SalaryItem::getSalaryTypeOptions(TRUE)[$type],
    ]);
  }

}
