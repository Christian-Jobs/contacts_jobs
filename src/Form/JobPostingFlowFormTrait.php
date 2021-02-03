<?php

namespace Drupal\contacts_jobs\Form;

use Drupal\contacts_jobs\Entity\JobInterface;
use Drupal\contacts_jobs\InvalidWorkflowException;
use Drupal\Core\Url;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Trait for common job posting flow form functionality.
 */
trait JobPostingFlowFormTrait {

  /**
   * The job posting flow manager.
   *
   * @var \Drupal\contacts_jobs\JobPostingFlowManager
   */
  protected $flowManager;

  /**
   * The steps.
   *
   * @var \Drupal\contacts_jobs\JobPostingSteps
   */
  protected $steps;

  /**
   * Build the steps for the form, or return a redirect.
   *
   * @param array $form
   *   The form array.
   * @param \Drupal\contacts_jobs\Entity\JobInterface|null $job
   *   The job, if any.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse|null
   *   Under normal circumstances, NULL. If the workflow is not valid, a
   *   redirect response will be returned which should be executed.
   *
   * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException
   *   Thrown if the active step doesn't exist for the workflow.
   */
  public function buildSteps(array &$form, ?JobInterface $job): ?RedirectResponse {
    // Get our steps, handling the invalid workflow exception.
    try {
      $this->steps = $this->flowManager->getSteps($job);
    }
    catch (InvalidWorkflowException $exception) {
      // If we are in the context of a job, redirect to it.
      if ($job && !$job->isNew()) {
        return new RedirectResponse($job->toUrl()->toString());
      }

      // Otherwise redirect to the user dashboard.
      return new RedirectResponse(Url::fromRoute('user.page')->toString());
    }

    // Ensure our active step is valid and redirect to the first step if it's
    // not found.
    if ($this->steps && $step = $this->flowManager->getActiveStep()) {
      $steps = $this->steps->getSteps();
      if (!isset($steps[$step])) {
        $first_step = reset($steps);
        $url = Url::fromRoute($first_step->routeName, $first_step->routeParameters);
        $request = $this->getRequest();
        if ($request->query->count()) {
          $url->setOption('query', $request->query->all());
        }
        return new RedirectResponse($url->toString());
      }
    }

    // Add our steps to the form.
    if ($this->steps) {
      $form['_progress'] = $this->flowManager->buildProgress($this->steps);
    }

    // All looks good, so return NULL.
    return NULL;
  }

}
