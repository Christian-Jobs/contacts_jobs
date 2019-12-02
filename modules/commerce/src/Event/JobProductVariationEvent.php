<?php

namespace Drupal\contacts_jobs_commerce\Event;

use Drupal\commerce_product\Entity\ProductVariationInterface;
use Drupal\contacts_jobs\Entity\JobInterface;
use Drupal\Core\Entity\ContentEntityStorageInterface;
use Symfony\Component\EventDispatcher\Event;

/**
 * Event class for determining the product variation to use for the posting.
 */
class JobProductVariationEvent extends Event {

  /**
   * The event name.
   */
  const NAME = 'contacts_jobs_commerce_get_product_variation';

  /**
   * Indicates that the specified variation suffix is preferred.
   */
  const VARIATION_PREFERRED = 'preferred';

  /**
   * Indicates the specified variation suffix is required.
   */
  const VARIATION_REQUIRED = 'required';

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
   * Products that are allowed.
   *
   * @var int[]
   */
  protected $allowedProductIds = [];

  /**
   * Products that are dis-allowed.
   *
   * @var int[]
   */
  protected $disallowedProductIds = [];

  /**
   * The variation SKU suffix.
   *
   * @var string
   */
  protected $variationSuffix;

  /**
   * The strength of the variation suffix requirement.
   *
   * @var string
   */
  protected $variationStrength = self::VARIATION_PREFERRED;

  /**
   * The product entity storage.
   *
   * @var \Drupal\Core\Entity\ContentEntityStorageInterface
   */
  protected $storage;

  /**
   * Construct the event.
   *
   * @param \Drupal\contacts_jobs\Entity\JobInterface $job
   *   The job being posted.
   * @param string $workflow
   *   The workflow we are using.
   * @param \Drupal\Core\Entity\ContentEntityStorageInterface $storage
   *   The product entity storage handler.
   */
  public function __construct(JobInterface $job, string $workflow, ContentEntityStorageInterface $storage) {
    $this->job = $job;
    $this->workflow = $workflow;
    $this->variationSuffix = "-{$workflow}";
    $this->storage = $storage;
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

  /**
   * Get the variation suffix.
   *
   * @return string
   *   The variation suffix.
   */
  public function getVariationSuffix(): string {
    return $this->variationSuffix;
  }

  /**
   * Set the variation suffix.
   *
   * @param string|null $variationSuffix
   *   The variation suffix or NULL for none.
   *
   * @return $this
   */
  public function setVariationSuffix(?string $variationSuffix) {
    $this->variationSuffix = $variationSuffix;
    return $this;
  }

  /**
   * Get the strength of the variation suffix.
   *
   * @return string
   *   One of the self::VARIATION_* constants.
   */
  public function getVariationStrength(): string {
    return $this->variationStrength;
  }

  /**
   * Set the strength of the variation suffix.
   *
   * @param string $variationStrength
   *   One of the self::VARIATION_* constants.
   *
   * @return $this
   */
  public function setVariationStrength(string $variationStrength) {
    $this->variationStrength = $variationStrength;
    return $this;
  }

  /**
   * Allowed post types.
   *
   * @param int[] $product_ids
   *   The product IDs to allow.
   * @param bool $override_disallowed
   *   Whether to override a previous dis-allowance. Defaults to FALSE.
   *
   * @return $this
   */
  public function allowPostTypes(array $product_ids, bool $override_disallowed = FALSE) {
    // Clear from dis-allowed if overriding.
    if ($override_disallowed) {
      $this->disallowedProductIds = array_diff($this->disallowedProductIds, $product_ids);
    }
    // Otherwise, remove disallowed items.
    else {
      $product_ids = array_diff($product_ids, $this->disallowedProductIds);
    }

    if (!empty($product_ids)) {
      // Remove anything that would cause a duplicate.
      $product_ids = array_diff($product_ids, $this->allowedProductIds);

      // Add in the remaining product IDs.
      if (!empty($product_ids)) {
        $this->allowedProductIds = array_merge($this->allowedProductIds, $product_ids);
      }
    }

    return $this;
  }

  /**
   * Dis-allow post types.
   *
   * @param int[] $product_ids
   *   The product ID to di-allow.
   *
   * @return $this
   */
  public function disallowPostTypes(array $product_ids) {
    // Remove anything that would cause a duplicate.
    $product_ids = array_diff($product_ids, $this->disallowedProductIds);

    if (!empty($product_ids)) {
      // Add in the remaining product IDs.
      $this->disallowedProductIds = array_merge($this->disallowedProductIds, $product_ids);

      // Clean up the allowed list.
      $this->allowedProductIds = array_diff($this->allowedProductIds, $this->disallowedProductIds);
    }

    return $this;
  }

  /**
   * Get the product variation to use.
   *
   * @return \Drupal\commerce_product\Entity\ProductVariationInterface|null
   *   The variation, or NULL if there is nothing suitable.
   */
  public function getProductVariation(): ?ProductVariationInterface {
    /** @var \Drupal\commerce_product\Entity\ProductInterface[] $products */
    $products = $this->storage->loadMultiple($this->allowedProductIds);
    $suffix_length = strlen($this->variationSuffix);

    // Loop over the allowed products.
    foreach ($products as $product) {
      // If we have no variation suffix, simply take the default.
      if (!$suffix_length) {
        return $product->getDefaultVariation();
      }

      // Check if this has the desired variation and, if so, return it.
      $variations = $product->getVariations();
      foreach ($variations as $variation) {
        if (substr($variation->getSku(), -$suffix_length) == $this->variationSuffix) {
          return $variation;
        }
      }

      // If we are only preferring the variation, return the default.
      if ($this->variationStrength === self::VARIATION_PREFERRED) {
        return $product->getDefaultVariation();
      }
    }

    // We haven't found a suitable product variation, so return NULL.
    return NULL;
  }

}
