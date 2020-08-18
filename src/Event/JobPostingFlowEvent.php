<?php

namespace Drupal\contacts_jobs\Event;

use Drupal\contacts_jobs\Entity\JobInterface;
use Drupal\contacts_jobs\JobPostingStep;
use Drupal\contacts_jobs\JobPostingSteps;
use Drupal\user\UserInterface;
use InvalidArgumentException;
use Symfony\Component\EventDispatcher\Event;

/**
 * Event class for building the job posting flow.
 */
class JobPostingFlowEvent extends Event {

  /**
   * The event name.
   */
  const NAME = 'contacts_jobs.job_posting_flow';

  /**
   * The workflow used.
   *
   * @var string
   */
  protected $workflow;

  /**
   * The active step, if any.
   *
   * @var string|null
   */
  protected $activeStep;

  /**
   * The job, or NULL if we don't have one yet.
   *
   * @var \Drupal\contacts_jobs\Entity\JobInterface|null
   */
  protected $job;

  /**
   * The organisation the job posting is for, or NULL if we don't know yet.
   *
   * @var \Drupal\user\UserInterface|null
   */
  protected $organisation;

  /**
   * An steps and their metadata.
   *
   * @var \Drupal\contacts_jobs\JobPostingSteps
   */
  protected $steps;

  /**
   * Construct the event.
   *
   * @param string $workflow
   *   The workflow we are using.
   * @param string|null $active_step
   *   The currently active step, if any.
   * @param \Drupal\contacts_jobs\Entity\JobInterface|null $job
   *   The job, or NULL if we don't have one yet.
   * @param \Drupal\user\UserInterface|null $organisation
   *   The organisation the job posting is for, or NULL if we don't know yet.
   *
   * @throws \InvalidArgumentException
   *   Thrown if a job with an organisation and an organisation are given but do
   *   not match or the organisation does not have the organisation role.
   */
  public function __construct(string $workflow, ?string $active_step, ?JobInterface $job, ?UserInterface $organisation) {
    $this->workflow = $workflow;
    $this->activeStep = $active_step;
    $this->job = $job;
    if ($organisation) {
      $this->organisation = $organisation;
    }
    elseif ($this->job && !$this->job->get('organisation')->isEmpty()) {
      $this->organisation = $this->job->get('organisation')->entity;
    }
    $this->steps = new JobPostingSteps();
    $this->validateOrganisation();
  }

  /**
   * Validate the organisation from the job and directly given.
   *
   * @throws \InvalidArgumentException
   *   Thrown if a job with an organisation and an organisation are given but do
   *   not match or the organisation does not have the organisation role.
   */
  protected function validateOrganisation(): void {
    // Ensure any passed organisation matches any organisation set on the job.
    if ($this->organisation && !$this->job->get('organisation')->isEmpty()) {
      if ($this->organisation->id() !== $this->job->get('organisation')->target_id) {
        throw new InvalidArgumentException('Organisation does not match the job organisation.');
      }
    }

    // Validate the organisation has the organisation role.
    if ($this->organisation && !$this->organisation->hasRole('crm_org')) {
      throw new InvalidArgumentException('User entity is not an organisation.');
    }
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
   * Get active step, if any.
   *
   * @return string|null
   *   The active step.
   */
  public function getActiveStep(): ?string {
    return $this->activeStep;
  }

  /**
   * Get the job, if we know.
   *
   * @return \Drupal\contacts_jobs\Entity\JobInterface|null
   *   The job entity.
   */
  public function getJob(): ?JobInterface {
    return $this->job;
  }

  /**
   * Get the organisation the job is for, if we know.
   *
   * @return \Drupal\user\UserInterface|null
   *   The organisation user entity.
   */
  public function getOrganisation(): ?UserInterface {
    return $this->organisation;
  }

  /**
   * Set the organisation the job is for.
   *
   * @param \Drupal\user\UserInterface $organisation
   *   The organisation user entity.
   *
   * @return $this
   *
   * @throws \InvalidArgumentException
   *   Thrown if a job with an organisation and an organisation are given but do
   *   not match or the organisation does not have the organisation role.
   */
  public function setOrganisation(UserInterface $organisation) {
    $this->organisation = $organisation;
    $this->validateOrganisation();
    if ($this->job) {
      $this->job->set('organisation', $organisation);
    }
    return $this;
  }

  /**
   * Get the steps for the job posting.
   *
   * @return \Drupal\contacts_jobs\JobPostingSteps
   *   The steps and their metadata.
   */
  public function getSteps(): JobPostingSteps {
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
    $this->steps->addStep($key, $step);
    return $this;
  }

  /**
   * Remove a step.
   *
   * @param string $slug
   *   The slug of the step to remove.
   *
   * @return $this
   */
  public function removeStep(string $slug) {
    $this->steps->removeStep($slug);
    return $this;
  }

}
