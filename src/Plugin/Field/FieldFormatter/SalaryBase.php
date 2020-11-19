<?php

namespace Drupal\contacts_jobs\Plugin\Field\FieldFormatter;

use CommerceGuys\Intl\Formatter\CurrencyFormatterInterface;
use Drupal\commerce_price\Price;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;

/**
 * The salary base formatter.
 */
abstract class SalaryBase extends FormatterBase {

  /**
   * The currency formatter, if available.
   *
   * @var \CommerceGuys\Intl\Formatter\CurrencyFormatterInterface|false
   */
  protected static $currencyFormatter;

  /**
   * Get the currency formatter, if available.
   *
   * @return \CommerceGuys\Intl\Formatter\CurrencyFormatterInterface|null
   *   The currency formatter, if available.
   */
  protected static function getCurrencyFormatter(): ?CurrencyFormatterInterface {
    if (!isset(static::$currencyFormatter)) {
      static::$currencyFormatter = \Drupal::hasService('commerce_price.currency_formatter') ?
        \Drupal::service('commerce_price.currency_formatter') :
        FALSE;
    }
    return static::$currencyFormatter ?: NULL;
  }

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

    /** @var \Drupal\contacts_jobs\Plugin\Field\FieldType\SalaryItem $item */
    foreach ($items as $delta => $item) {
      $min = $item->getMin();
      $max = $item->getMax();

      // If both values are equal.
      if ($min->equals($max)) {
        $elements[$delta]['#markup'] = $this->formatSingle($min, $item->type);
      }
      // If min is zero, show up to.
      elseif ($min->isZero()) {
        $elements[$delta]['#markup'] = $this->formatMax($max, $item->type);
      }
      // If max is zero, show greater than.
      elseif ($max->isZero()) {
        $elements[$delta]['#markup'] = $this->formatMin($min, $item->type);
      }
      // Otherwise show a range.
      else {
        $elements[$delta]['#markup'] = $this->formatRange($min, $max, $item->type);
      }
    }

    return $elements;
  }

  /**
   * Format the amount.
   *
   * @param \Drupal\commerce_price\Price $amount
   *   The amount.
   *
   * @return string
   *   The formatted amount.
   */
  protected function formatAmount(Price $amount): string {
    if ($formatter = static::getCurrencyFormatter()) {
      return $formatter->format($amount->getNumber(), $amount->getCurrencyCode());
    }
    else {
      return (string) $amount;
    }
  }

  /**
   * Format a single salary amount.
   *
   * @param \Drupal\commerce_price\Price $amount
   *   The amount.
   * @param string $type
   *   The salary type.
   *
   * @return string
   *   The formatted salary.
   */
  abstract protected function formatSingle(Price $amount, string $type): string;

  /**
   * Format a minimum salary.
   *
   * @param \Drupal\commerce_price\Price $amount
   *   The amount.
   * @param string $type
   *   The salary type.
   *
   * @return string
   *   The formatted salary.
   */
  abstract protected function formatMin(Price $amount, string $type): string;

  /**
   * Format a maximum salary.
   *
   * @param \Drupal\commerce_price\Price $amount
   *   The amount.
   * @param string $type
   *   The salary type.
   *
   * @return string
   *   The formatted salary.
   */
  abstract protected function formatMax(Price $amount, string $type): string;

  /**
   * Format a salary range.
   *
   * @param \Drupal\commerce_price\Price $min
   *   The minimum salary.
   * @param \Drupal\commerce_price\Price $max
   *   The maximum salary.
   * @param string $type
   *   The salary type.
   *
   * @return string
   *   The formatted salary.
   */
  abstract protected function formatRange(Price $min, Price $max, string $type): string;

}
