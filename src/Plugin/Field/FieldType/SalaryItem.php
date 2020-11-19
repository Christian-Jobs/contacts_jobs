<?php

namespace Drupal\contacts_jobs\Plugin\Field\FieldType;

use Drupal\commerce_price\Price;
use Drupal\contacts_jobs\Plugin\Field\AnnualEquivalentSalaryComputed;
use Drupal\Core\Field\FieldItemBase;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\TypedData\DataDefinition;

/**
 * The salary field item.
 *
 * @FieldType(
 *   id = "contacts_jobs_salary",
 *   label = @Translation("Salary"),
 *   description = @Translation("Store salary information"),
 *   default_widget = "contacts_jobs_salary_default",
 *   default_formatter = "contacts_jobs_salary_description"
 * )
 *
 * @package Drupal\contacts_jobs\Plugin\Field\FieldType
 *
 * @property string $min
 * @property string $max
 * @property string $currency_code
 * @property string $type
 * @property string $desc
 */
class SalaryItem extends FieldItemBase {

  /**
   * Salary type constants for per hour.
   */
  const TYPE_PH = 'ph';

  /**
   * Salary type constants for per day.
   */
  const TYPE_PD = 'pd';

  /**
   * Salary type constants for per week.
   */
  const TYPE_PW = 'pw';

  /**
   * Salary type constants for per month.
   */
  const TYPE_PM = 'pm';

  /**
   * Salary type constants for per year.
   */
  const TYPE_PA = 'pa';

  const TYPE_TRANSLATION_CONTEXT = 'salary_item_type';

  /**
   * Get the salary type options.
   *
   * @param bool $short
   *   Whether to use short labels (e.g. pa rather than per Annum).
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   The option value/labels.
   */
  public static function getSalaryTypeOptions(bool $short) {
    // phpcs:disable Drupal.Semantics.FunctionT.NotLiteralString
    return [
      SalaryItem::TYPE_PA => new TranslatableMarkup(
        $short ? 'pa' : 'per Annum',
        [],
        ['context' => self::TYPE_TRANSLATION_CONTEXT],
      ),
      SalaryItem::TYPE_PM => new TranslatableMarkup(
        $short ? 'pm' : 'per Month',
        [],
        ['context' => self::TYPE_TRANSLATION_CONTEXT],
      ),
      SalaryItem::TYPE_PW => new TranslatableMarkup(
        $short ? 'pw' : 'per Week',
        [],
        ['context' => self::TYPE_TRANSLATION_CONTEXT],
      ),
      SalaryItem::TYPE_PD => new TranslatableMarkup(
        $short ? 'pd' : 'per Day',
        [],
        ['context' => self::TYPE_TRANSLATION_CONTEXT],
      ),
      SalaryItem::TYPE_PH => new TranslatableMarkup(
        $short ? 'ph' : 'per Hour',
        [],
        ['context' => self::TYPE_TRANSLATION_CONTEXT],
      ),
    ];
    // phpcs:enable
  }

  /**
   * {@inheritdoc}
   */
  public static function defaultFieldSettings() {
    return parent::defaultFieldSettings() + [
      'allowed_currency_codes' => [
        'GBP' => 'GBP',
      ],
      'is_range' => TRUE,
      'has_description' => TRUE,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function fieldSettingsForm(array $form, FormStateInterface $form_state) {
    $element['allowed_currency_codes'] = [
      '#type' => 'select',
      '#multiple' => TRUE,
      '#title' => $this->t('Available Currencies'),
      '#options' => [
        'USD' => "United States Dollar",
        'GBP' => "British Pound",
      ],
      '#default_value' => $this->getSetting('allowed_currency_codes'),
    ];
    if (\Drupal::moduleHandler()->moduleExists('commerce_price')) {
      /** @var \CommerceGuys\Intl\Currency\CurrencyRepositoryInterface $currency_repository */
      $currency_repository = \Drupal::service('commerce_price.currency_repository');

      $options = [];
      foreach ($currency_repository->getAll() as $currency) {
        $options[$currency->getCurrencyCode()] = $currency->getName();
      }

      $element['allowed_currency_codes']['#options'] = $options;
    }

    $element['is_range'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('This field is a salary range'),
      '#description' => $this->t('If enabled, this field will have a minimum and maximum wherever it appears. Otherwise, it will be a single value.'),
      '#default_value' => $this->getSetting('is_range'),
    ];

    $element['has_description'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('This field has a description'),
      '#description' => $this->t('If enabled, this field will have a description wherever it appears.'),
      '#default_value' => $this->getSetting('is_range'),
    ];

    return $element;
  }

  /**
   * {@inheritdoc}
   */
  public function preSave() {
    if (empty($this->min)) {
      $this->min = '0';
    }
    if (empty($this->max)) {
      $this->max = '0';
    }

    parent::preSave();
  }

  /**
   * {@inheritdoc}
   */
  public static function schema(FieldStorageDefinitionInterface $field_definition) {
    return [
      'columns' => [
        'desc' => [
          'type' => 'text',
          'size' => 'big',
        ],
        'type' => [
          'type' => 'varchar',
          'length' => 2,
        ],
        'currency_code' => [
          'type' => 'varchar',
          'length' => 3,
        ],
        'min' => [
          'description' => 'The minimum amount.',
          'type' => 'numeric',
          'precision' => 19,
          'scale' => 6,
        ],
        'max' => [
          'description' => 'The maximum amount.',
          'type' => 'numeric',
          'precision' => 19,
          'scale' => 6,
        ],
      ],
      'indexes' => [
        'currency_code' => ['currency_code'],
        'type' => ['type'],
        'min' => ['min'],
        'max' => ['max'],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public static function propertyDefinitions(FieldStorageDefinitionInterface $field_definition) {
    $properties = [];

    $properties['desc'] = DataDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Description'))
      ->setRequired(FALSE);
    $properties['currency_code'] = DataDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Currency code'))
      ->setRequired(FALSE);
    $properties['type'] = DataDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Type'))
      ->setRequired(FALSE);
    $properties['min'] = DataDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Minimum salary'))
      ->setRequired(FALSE);
    $properties['max'] = DataDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Maximum salary'))
      ->setRequired(FALSE);

    // Computed annual equivalent properties.
    $properties['min_annual'] = DataDefinition::create('any')
      ->setLabel(new TranslatableMarkup('Minimum annual salary'))
      ->setComputed(TRUE)
      ->setReadOnly(TRUE)
      ->setClass(AnnualEquivalentSalaryComputed::class)
      ->setSetting('amount source', 'min')
      ->setSetting('type source', 'type');
    $properties['max_annual'] = DataDefinition::create('any')
      ->setLabel(new TranslatableMarkup('Maximum annual salary'))
      ->setComputed(TRUE)
      ->setReadOnly(TRUE)
      ->setClass(AnnualEquivalentSalaryComputed::class)
      ->setSetting('amount source', 'max')
      ->setSetting('type source', 'type');

    return $properties;
  }

  /**
   * {@inheritdoc}
   */
  public static function mainPropertyName() {
    return NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function isEmpty() {
    // No currency code or zero for both min and max means empty.
    return !$this->currency_code || ($this->getMin()->isZero() && $this->getMax()->isZero());
  }

  /**
   * Get the minimum salary, if any.
   *
   * @return \Drupal\commerce_price\Price|null
   *   The minimum salary, if any.
   */
  public function getMin(): ?Price {
    if (!$this->currency_code) {
      return NULL;
    }
    return new Price($this->min ?? '0', $this->currency_code);
  }

  /**
   * Get the maximum salary, if any.
   *
   * @return \Drupal\commerce_price\Price|null
   *   The maximum salary, if any.
   */
  public function getMax(): ?Price {
    if (!$this->currency_code) {
      return NULL;
    }
    return new Price($this->max ?? '0', $this->currency_code);
  }

}
