<?php

namespace Drupal\contacts_jobs_commerce\Event;

use Drupal\commerce_product\Entity\ProductVariationInterface;
use Drupal\contacts_jobs\Entity\JobInterface;
use Drupal\Core\Entity\ContentEntityStorageInterface;
use const E_USER_DEPRECATED;

/**
 * Event class for determining the product variation to use for the posting.
 */
class JobProductVariationEvent extends ProductVariationEventBase {

  /**
   * The event name.
   */
  const NAME = 'contacts_jobs_commerce_get_product_variation';

  /**
   * The workflow used.
   *
   * @var string
   */
  protected $workflow;

  /**
   * The job being posted.
   *
   * @var \Drupal\contacts_jobs\Entity\JobInterface
   */
  protected $job;

  /**
   * Construct the event.
   *
   * @param \Drupal\contacts_jobs\Entity\JobInterface $job
   *   The job being posted.
   * @param string $workflow
   *   The workflow we are using.
   * @param \Drupal\Core\Entity\ContentEntityStorageInterface $storage
   *   The product entity storage handler.
   * @param string|null $currency_code
   *   The currency code we are interested in.
   */
  public function __construct(JobInterface $job, string $workflow, ContentEntityStorageInterface $storage, ?string $currency_code = NULL) {
    parent::__construct($storage, $workflow, $currency_code);
    $this->job = $job;
    $this->workflow = $workflow;
  }

  /**
   * Get the workflow.
   *
   * @return string
   *   The workflow.
   */
  public function getWorkflow(): string {
    return $this->workflow;
  }

  /**
   * Get the job being posted.
   *
   * @return \Drupal\contacts_jobs\Entity\JobInterface
   *   The job.
   */
  public function getJob(): JobInterface {
    return $this->job;
  }

  // phpcs:disable Drupal.Commenting.Deprecated.IncorrectTextLayout
  // phpcs:disable Drupal.Commenting.Deprecated.DeprecatedMissingSeeTag
  // phpcs:disable Drupal.Commenting.Deprecated.DeprecatedWrongSeeUrlFormat
  // phpcs:disable Drupal.Semantics.FunctionTriggerError.TriggerErrorTextLayoutStrict

  /**
   * Allowed post types.
   *
   * @param int[] $product_ids
   *   The product IDs to allow.
   * @param bool $override_disallowed
   *   Whether to override a previous dis-allowance. Defaults to FALSE.
   *
   * @return $this
   *
   * @deprecated Instead, you should use
   *   JobProductVariationEvent::allowProducts().
   */
  public function allowPostTypes(array $product_ids, bool $override_disallowed = FALSE) {
    @trigger_error('JobProductVariationEvent::allowPostTypes() is deprecated. Instead, you should use JobProductVariationEvent::allowProducts().', E_USER_DEPRECATED);
    return $this->allowProducts($product_ids, $override_disallowed);
  }

  /**
   * Dis-allow post types.
   *
   * @param int[] $product_ids
   *   The product IDs to dis-allow.
   *
   * @return $this
   *
   * @deprecated Instead, you should use
   *   JobProductVariationEvent::disallowProducts().
   */
  public function disallowPostTypes(array $product_ids) {
    @trigger_error('JobProductVariationEvent::disallowPostTypes() is deprecated. Instead, you should use JobProductVariationEvent::disallowProducts().', E_USER_DEPRECATED);
    return $this->disallowProducts($product_ids);
  }

  // phpcs:enable

  /**
   * Get the product variation to use.
   *
   * @return \Drupal\commerce_product\Entity\ProductVariationInterface|null
   *   The variation, or NULL if there is nothing suitable.
   */
  public function getProductVariation(): ?ProductVariationInterface {
    $variations = $this->getProductVariations();
    return reset($variations) ?: NULL;
  }

  /**
   * {@inheritdoc}
   */
  protected function filterVariation(ProductVariationInterface $variation, ?ProductVariationInterface &$variation_with_suffix): bool {
    if ($variation->getProduct()->bundle() !== 'contacts_job_posting') {
      return FALSE;
    }
    return parent::filterVariation($variation, $variation_with_suffix);
  }

}
