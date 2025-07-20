<?php

namespace Drupal\contacts_jobs;

use Drupal\Core\Cache\RefinableCacheableDependencyInterface;
use Drupal\Core\Cache\RefinableCacheableDependencyTrait;

/**
 * DTO for job posting steps.
 */
class JobPostingStep implements RefinableCacheableDependencyInterface {

  use RefinableCacheableDependencyTrait;

  /**
   * The route name.
   *
   * @var string
   */
  public $routeName;

  /**
   * The route parameters.
   *
   * @var array
   */
  public $routeParameters;

  /**
   * The title of the step for progress bars.
   *
   * @var \Drupal\Component\Render\MarkupInterface|string
   */
  public $title;

  /**
   * The weight of the step.
   *
   * @var float
   */
  public $weight;

  /**
   * The text for the continue button of the previous step.
   *
   * @var \Drupal\Component\Render\MarkupInterface|string|null
   */
  public $next;

  /**
   * The text for the back button of the next step.
   *
   * @var \Drupal\Component\Render\MarkupInterface|string|null
   */
  public $previous;

  /**
   * JobPostingStep constructor.
   *
   * @param string $route_name
   *   The route name for the step.
   * @param \Drupal\Component\Render\MarkupInterface|string $title
   *   The title of the step for progress bars.
   * @param float|null $weight
   *   Optionally the weight of the step.
   * @param \Drupal\Component\Render\MarkupInterface|string|null $next
   *   Optionally the text for the continue button of the previous step.
   * @param \Drupal\Component\Render\MarkupInterface|string|null $previous
   *   Optionally the text for the back button of the next step.
   * @param array $route_parameters
   *   Additional route parameters. {contacts_job} will be added automatically.
   */
  public function __construct(string $route_name, $title, ?float $weight = NULL, $next = NULL, $previous = NULL, array $route_parameters = []) {
    $this->routeName = $route_name;
    $this->routeParameters = $route_parameters;
    $this->title = $title;
    $this->weight = $weight;
    $this->next = $next;
    $this->previous = $previous;
  }

  /**
   * Sort callback for the steps.
   *
   * @param \Drupal\contacts_jobs\JobPostingStep $a
   *   A step.
   * @param \Drupal\contacts_jobs\JobPostingStep $b
   *   A step.
   *
   * @return int
   *   The sorting result.
   */
  public static function sort(JobPostingStep $a, JobPostingStep $b) {
    return $a->weight <=> $b->weight;
  }

}
