<?php

namespace Drupal\contacts_jobs;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\RefinableCacheableDependencyInterface;
use Drupal\Core\Cache\RefinableCacheableDependencyTrait;

/**
 * The steps for a specific job posting flow.
 */
class JobPostingSteps implements RefinableCacheableDependencyInterface, \Countable {

  use RefinableCacheableDependencyTrait;

  /**
   * An array of steps to use.
   *
   * @var \Drupal\contacts_jobs\JobPostingStep[]
   */
  protected $steps = [];

  /**
   * The current max step weight.
   *
   * @var int
   */
  protected $maxWeight = 0;

  /**
   * Get the steps for the job posting.
   *
   * @return \Drupal\contacts_jobs\JobPostingStep[]
   *   A sorted array of steps.
   */
  public function getSteps(): array {
    uasort($this->steps, [JobPostingStep::class, 'sort']);
    return $this->steps;
  }

  /**
   * Add a step to the flow.
   *
   * @param string $key
   *   The key for the step.
   * @param \Drupal\contacts_jobs\JobPostingStep $step
   *   The step to add. If the step has no weight, it will be given a weighting
   *   suitable to be the next step in the process.
   *
   * @return $this
   */
  public function addStep(string $key, JobPostingStep $step) {
    // Compute the next weight if we don't already have one.
    if ($step->weight === NULL) {
      $step->weight = ++$this->maxWeight;
    }
    // Otherwise, ensure our max weight is incremented.
    else {
      // We floor $weight as any use of $this->maxWeight will be pre-incremented
      // by 1. This keeps our automatic weighting as integers.
      $this->maxWeight = max($this->maxWeight, floor($step->weight));
    }

    $this->steps[$key] = $step;

    // Update our cacheability data.
    $this->addCacheableDependency($step);

    return $this;
  }

  /**
   * Remove a step.
   *
   * @param string $key
   *   The key of the step to remove.
   *
   * @return $this
   */
  public function removeStep(string $key) {
    unset($this->steps[$key]);
    return $this;
  }

  /**
   * Get the cacheable metadata.
   *
   * @return \Drupal\Core\Cache\CacheableMetadata
   *   The cacheable metadata.
   */
  public function getCacheableMetadata(): CacheableMetadata {
    return CacheableMetadata::createFromObject($this);
  }

  /**
   * {@inheritdoc}
   */
  public function count() :int {
    return count($this->steps);
  }

  /**
   * Get the previous step.
   *
   * @param string $active_step
   *   The active step key.
   *
   * @return \Drupal\contacts_jobs\JobPostingStep|null
   *   The step, or NULL if there isn't one.
   */
  public function getPreviousStep(string $active_step): ?JobPostingStep {
    $keys = array_keys($this->steps);
    $pos = array_search($active_step, $keys);
    if ($pos === FALSE || $pos === 0) {
      return NULL;
    }

    return $this->steps[$keys[$pos - 1]];
  }

  /**
   * Get the next step.
   *
   * @param string $active_step
   *   The active step key.
   *
   * @return \Drupal\contacts_jobs\JobPostingStep|null
   *   The step, or NULL if there isn't one.
   */
  public function getNextStep(string $active_step): ?JobPostingStep {
    $keys = array_keys($this->steps);
    $pos = array_search($active_step, $keys);
    if ($pos === FALSE || ++$pos === count($keys)) {
      return NULL;
    }

    return $this->steps[$keys[$pos]];
  }

}
