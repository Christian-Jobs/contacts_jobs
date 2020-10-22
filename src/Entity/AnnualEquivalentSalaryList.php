<?php

namespace Drupal\contacts_jobs\Entity;

use Drupal\contacts_jobs\Plugin\Field\FieldType\SalaryItem;
use Drupal\Core\Field\FieldItemList;
use Drupal\Core\TypedData\ComputedItemListTrait;

/**
 * Calculates the annual equivalent salary.
 *
 * @package Drupal\contacts_jobs\Entity
 */
class AnnualEquivalentSalaryList extends FieldItemList {

  use ComputedItemListTrait;

  /**
   * {@inheritdoc}
   */
  protected function computeValue() {
    /** @var \Drupal\contacts_jobs\Entity\Job $job */
    $job = $this->getEntity();

    /** @var \Drupal\contacts_jobs\Plugin\Field\FieldType\SalaryItem $salary_item */
    $salary_item = $job->get('job_salary')->first();
    if ($salary_item) {
      $value = self::calculateAnnualEquivalentSalary($salary_item->min, $salary_item->type);
      $this->list[0] = $this->createItem(0, $value);
    }
  }

  /**
   * Calculates the annual salary equivalent value.
   *
   * @param string|float|int $value
   *   Salary value.
   * @param string $type
   *   Salary type (pa, pm, pw, pd, ph).
   *
   * @return float|int
   *   Annual equivalent.
   */
  public static function calculateAnnualEquivalentSalary($value, $type) {
    switch ($type) {
      case SalaryItem::TYPE_PH:
        // Per hour. Assume 37.5 work hours per week.
        $value *= 37.5 * 52;
        break;

      case SalaryItem::TYPE_PD:
        // Per day. Assume 5 work days per week.
        $value *= 5 * 52;
        break;

      case SalaryItem::TYPE_PW:
        // Per week.
        $value *= 52;
        break;

      case SalaryItem::TYPE_PM:
        // Per month.
        $value *= 12;
        break;

    }
    return $value;
  }

}
