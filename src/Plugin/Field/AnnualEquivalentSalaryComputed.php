<?php

namespace Drupal\contacts_jobs\Plugin\Field;

use Drupal\commerce_price\Calculator;
use Drupal\contacts_jobs\Plugin\Field\FieldType\SalaryItem;
use Drupal\Core\TypedData\DataDefinitionInterface;
use Drupal\Core\TypedData\Plugin\DataType\StringData;
use Drupal\Core\TypedData\TypedDataInterface;

/**
 * A computed property for annual equivalent salaries for SalaryItem fields.
 *
 * Required settings (below the definition's settins' key) are:
 *  - amount source: The property containing the salary amount.
 *  - type source: The property containing the salary type.
 */
class AnnualEquivalentSalaryComputed extends StringData {

  /**
   * The computed value.
   *
   * @var string|null
   */
  protected $value = NULL;

  /**
   * {@inheritdoc}
   */
  public function __construct(DataDefinitionInterface $definition, $name = NULL, ?TypedDataInterface $parent = NULL) {
    parent::__construct($definition, $name, $parent);
    if (!$definition->getSetting('amount source')) {
      throw new \InvalidArgumentException("The definition's 'amount source' key has to specify the name of the salary amount property to be computed.");
    }
    if (!$definition->getSetting('type source')) {
      throw new \InvalidArgumentException("The definition's 'type source' key has to specify the name of the salary type property to be computed.");
    }
  }

  /**
   * {@inheritdoc}
   */
  public function getValue() {
    if ($this->value !== NULL) {
      return $this->value;
    }

    $item = $this->getParent();
    $amount = $item->{$this->definition->getSetting('amount source')};
    $type = $item->{$this->definition->getSetting('type source')};

    return $this->value = self::calculateAnnualEquivalentSalary($amount, $type);
  }

  /**
   * Reset the value to be computed next time it's retrieved.
   */
  public function resetValue(): void {
    $this->value = NULL;
  }

  /**
   * Calculates the annual salary equivalent value.
   *
   * @param string $amount
   *   Salary value.
   * @param string $type
   *   Salary type (pa, pm, pw, pd, ph).
   *
   * @return string
   *   Annual equivalent.
   */
  public static function calculateAnnualEquivalentSalary(string $amount, string $type): string {
    switch ($type) {
      case SalaryItem::TYPE_PH:
        // Per hour. Assume 37.5 work hours per week, 52 weeks a year.
        return Calculator::multiply(Calculator::multiply($amount, '37.5'), '52');

      case SalaryItem::TYPE_PD:
        // Per day. Assume 5 work days per week, 52 weeks a year.
        return Calculator::multiply(Calculator::multiply($amount, '5'), '52');

      case SalaryItem::TYPE_PW:
        // Per week, 52 weeks a year.
        return Calculator::multiply($amount, '52');

      case SalaryItem::TYPE_PM:
        // Per month, 12 months a year.
        return Calculator::multiply($amount, '12');

      // Unknown type, so return unmodified.
      default:
        return $amount;
    }
  }

}
