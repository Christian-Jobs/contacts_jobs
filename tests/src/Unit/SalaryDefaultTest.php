<?php

namespace Drupal\Tests\contacts_jobs\Unit;

use Drupal\contacts_jobs\Plugin\Field\FieldType\SalaryItem;
use Drupal\contacts_jobs\Plugin\Field\FieldWidget\SalaryDefault;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Form\FormState;
use Drupal\Tests\UnitTestCase;

/**
 * Tests salary forms when optional Commerce currency services are absent.
 *
 * @group contacts_jobs
 */
class SalaryDefaultTest extends UnitTestCase {

  /**
   * Builds the widget without enabling Commerce Price.
   */
  private function buildWidget(array $codes): array {
    $modules = $this->createMock(ModuleHandlerInterface::class);
    $modules->method('moduleExists')->with('commerce_price')->willReturn(FALSE);
    $container = new ContainerBuilder();
    $container->set('module_handler', $modules);
    \Drupal::setContainer($container);
    $definition = $this->createMock(FieldDefinitionInterface::class);
    $definition->method('getSetting')->willReturnMap([
      ['allowed_currency_codes', $codes],
      ['is_range', TRUE],
      ['has_description', FALSE],
    ]);
    $items = $this->createMock(FieldItemListInterface::class);
    $items->method('getFieldDefinition')->willReturn($definition);
    $items->method('get')->with(0)->willReturn($this->createMock(SalaryItem::class));
    $widget = new SalaryDefault('contacts_jobs_salary_default', [], $definition, [], []);
    $widget->setStringTranslation($this->getStringTranslationStub());
    $form = [];
    return $widget->formElement($items, 0, [], $form, new FormState());
  }

  /**
   * A single currency is shown as a code when symbols are unavailable.
   */
  public function testSingleCurrency(): void {
    $form = $this->buildWidget(['GBP' => 'GBP']);
    $this->assertSame('GBP', $form['currency_code']['#value']);
    $this->assertSame('GBP', $form['min']['#field_suffix']);
    $this->assertSame('GBP', $form['max']['#field_suffix']);
  }

  /**
   * Multiple currencies remain selectable without the optional repository.
   */
  public function testMultipleCurrencies(): void {
    $codes = ['GBP' => 'GBP', 'USD' => 'USD'];
    $form = $this->buildWidget($codes);
    $this->assertSame($codes, $form['currency_code']['#options']);
    $this->assertSame('select', $form['currency_code']['#type']);
  }

}
