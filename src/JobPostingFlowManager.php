<?php

namespace Drupal\contacts_jobs;

use Drupal\contacts_jobs\Entity\JobInterface;
use Drupal\contacts_jobs\Event\JobPostingFlowEvent;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\user\UserInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * The job posting workflow manager.
 */
class JobPostingFlowManager {

  /**
   * The current request.
   *
   * @var \Symfony\Component\HttpFoundation\Request
   */
  protected $request;

  /**
   * The current route match.
   *
   * @var \Drupal\Core\Routing\RouteMatchInterface
   */
  protected $routeMatch;

  /**
   * The event dispatcher.
   *
   * @var \Symfony\Component\EventDispatcher\EventDispatcherInterface
   */
  protected $eventDispatcher;

  /**
   * The module handler.
   *
   * @var \Drupal\Core\Extension\ModuleHandlerInterface
   */
  protected ModuleHandlerInterface $moduleHandler;

  /**
   * The active workflow.
   *
   * @var string|false
   */
  protected $activeWorkflow;

  /**
   * The active step.
   *
   * @var string|false
   */
  protected $activeStep;

  /**
   * Constructs the job posting workflow manager.
   *
   * @param \Symfony\Component\HttpFoundation\RequestStack $request_stack
   *   The request stack.
   * @param \Drupal\Core\Routing\RouteMatchInterface $route_match
   *   The current route match.
   * @param \Symfony\Component\EventDispatcher\EventDispatcherInterface $event_dispatcher
   *   The event dispatcher.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $module_handler
   *   The module handler.
   */
  public function __construct(RequestStack $request_stack, RouteMatchInterface $route_match, EventDispatcherInterface $event_dispatcher, ModuleHandlerInterface $module_handler) {
    $this->request = $request_stack->getCurrentRequest();
    $this->routeMatch = $route_match;
    $this->eventDispatcher = $event_dispatcher;
    $this->moduleHandler = $module_handler;
  }

  /**
   * Get the active workflow.
   *
   * @return string|null
   *   The active workflow, or NULL if there isn't one.
   */
  public function getActiveWorkflow(): ?string {
    // Compute the workflow if we haven't already.
    if (!isset($this->activeWorkflow)) {
      $this->activeWorkflow = FALSE;

      if (!$this->request->query->has('destination')) {
        if ($this->routeMatch->getParameter('workflow')) {
          $this->activeWorkflow = $this->routeMatch->getParameter('workflow');
        }
      }
    }

    // Return it, but with NULL in place of FALSE.
    return $this->activeWorkflow ?: NULL;
  }

  /**
   * Get the active step.
   *
   * @return string|null
   *   The active step, or NULL if there isn't one.
   */
  public function getActiveStep(): ?string {
    // Compute the workflow if we haven't already.
    if (!isset($this->activeStep)) {
      $this->activeStep = FALSE;

      if ($this->routeMatch->getParameter('step')) {
        $this->activeStep = $this->routeMatch->getParameter('step');
      }
    }

    // Return it, but with NULL in place of FALSE.
    return $this->activeStep ?: NULL;
  }

  /**
   * Get the steps.
   *
   * @param \Drupal\contacts_jobs\Entity\JobInterface|null $job
   *   The job, if we already have one.
   * @param \Drupal\user\UserInterface|null $organisation
   *   The organisation the job is for, if known and not in $job.
   *
   * @return \Drupal\contacts_jobs\JobPostingSteps|null
   *   The steps and their metadata or NULL if there is no workflow.
   *
   * @throws \Drupal\contacts_jobs\InvalidWorkflowException
   *   Thrown if the workflow is invalid. Forms should handle this and redirect
   *   as appropriate.
   */
  public function getSteps(?JobInterface $job = NULL, ?UserInterface $organisation = NULL): ?JobPostingSteps {
    $workflow = $this->getActiveWorkflow();
    if (!$workflow) {
      return NULL;
    }
    $event = new JobPostingFlowEvent($workflow, $this->getActiveStep(), $job, $organisation);

    // Set up the default steps.
    switch ($workflow) {
      case 'post':
        $route_name = $job && !$job->isNew() ?
          'entity.contacts_job.post_existing_form' :
          'entity.contacts_job.post_form';
        $title = new TranslatableMarkup('Create your job');
        break;

      case 'repost':
        $route_name = 'entity.contacts_job.repost_form';
        $title = new TranslatableMarkup('Update your job');
        break;

      default:
        $route_name = $this->routeMatch->getRouteName();
        $title = new TranslatableMarkup('Update your job');
        break;
    }

    $event->addStep('job', new JobPostingStep(
      $route_name,
      $title,
      -99,
      NULL,
      NULL,
      ['workflow' => $workflow],
    ));

    if ($workflow === 'post') {
      if (($job && !$job->get('organisation')->isEmpty()) || $organisation) {
        $title = new TranslatableMarkup('Edit your employer');
      }
      else {
        $title = new TranslatableMarkup('Create your employer');
      }

      $event->addStep('employer', new JobPostingStep(
        'entity.contacts_job.post_employer_form',
        $title,
        NULL,
        NULL,
        NULL,
        ['workflow' => $workflow],
      ));
    }

    // Fire off an event for other modules to modify the steps.
    $this->eventDispatcher->dispatch($event, $event::NAME);
    return $event->getSteps();
  }

  /**
   * Build the progress render array.
   *
   * @param \Drupal\contacts_jobs\JobPostingSteps $steps
   *   The steps to build the progress for.
   *
   * @return array
   *   The progress render array.
   */
  public function buildProgress(JobPostingSteps $steps): array {
    // Add cacheability data to our render array.
    $build = [];
    $steps->getCacheableMetadata()->applyTo($build);

    // If there are no steps, there is nothing more to do.
    if ($steps->count() <= 1) {
      return $build;
    }

    // Build our progress render array.
    $build += [
      '#weight' => -999,
      '#theme' => 'item_list__job_progress',
      '#list_type' => 'ol',
      '#items' => [],
      '#attributes' => [
        'class' => ['checkout-progress'],
      ],
    ];

    $position = 'previous';
    $active_step = $this->getActiveStep();

    foreach ($steps->getSteps() as $key => $step) {
      $build['#items'][$key] = [
        '#markup' => $step->title,
      ];

      if ($key === $active_step) {
        $position = 'current';
      }

      $build['#items'][$key]['#wrapper_attributes']['class'] = [
        'checkout-progress--step',
        "checkout-progress--step__{$position}",
      ];

      if ($key === $active_step) {
        $position = 'next';
      }
    }

    return $build;
  }

  /**
   * Configure the actions for a step in job posting.
   *
   * @param array $actions
   *   The set of actions. Should contain the 'submit' action.
   * @param array $form
   *   The form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   * @param \Drupal\contacts_jobs\JobPostingSteps|null $steps
   *   The steps, if any.
   * @param \Drupal\contacts_jobs\Entity\JobInterface|null $job
   *   The job, if available.
   */
  public function actions(array &$actions, array $form, FormStateInterface $form_state, ?JobPostingSteps $steps, ?JobInterface $job): void {
    // Add a cancel button.
    $actions['cancel'] = [
      '#type' => 'link',
      '#title' => new TranslatableMarkup('Discard changes'),
      '#attributes' => [
        'class' => ['btn', 'btn-outline-danger'],
      ],
      '#weight' => 99,
    ];

    if ($this->request->query->has('destination')) {
      $actions['cancel']['#url'] = Url::fromUserInput($this->request->query->get('destination'));
    }
    elseif (!$job || $job->isNew()) {
      $route = 'view.contacts_jobs_list.listings';
      // Preserve the hook provided by the upstream 1.x job form.
      $this->moduleHandler->invokeAll('contacts_jobs_alter_cancel_route', [&$route]);
      if ($route) {
        $actions['cancel']['#title'] = new TranslatableMarkup('Cancel');
        $actions['cancel']['#url'] = Url::fromRoute($route);
      }
      else {
        unset($actions['cancel']);
      }
    }
    else {
      $actions['cancel']['#url'] = $job->toUrl();
    }

    // Everything else is only relevant when we have an active workflow & step.
    $active_step = $this->getActiveStep();
    if (!$active_step || !$this->getActiveWorkflow()) {
      return;
    }

    // Next button if we have next step.
    if ($next_step = $steps->getNextStep($active_step)) {
      $actions['submit']['#value'] = $next_step->next ?? new TranslatableMarkup('Save & next');
      $actions['submit']['#next_step'] = $next_step;
      $actions['submit']['#submit'][] = [static::class, 'redirectNextStep'];
    }
    // Otherwise complete by posting the job.
    else {
      $actions['submit']['#value'] = $this->getActiveWorkflow() === 'edit' ?
        new TranslatableMarkup('Update my job') :
        new TranslatableMarkup('Post my job');
      $actions['submit']['#workflow'] = $this->getActiveWorkflow();
      $actions['submit']['#submit'][] = [static::class, 'completeFlow'];
    }

    // Back button if we have a job and a previous step.
    if ($job && $previous_step = $steps->getPreviousStep($active_step)) {
      $route_parameters = ['contacts_job' => $job->id()] + $previous_step->routeParameters;
      $actions['previous'] = [
        '#type' => 'link',
        '#title' => $previous_step->previous ?? new TranslatableMarkup('Back'),
        '#attributes' => [
          'class' => ['btn', 'btn-warning'],
        ],
        '#url' => Url::fromRoute($previous_step->routeName, $route_parameters),
      ];
    }
  }

  /**
   * Submission handler to redirect to the next step.
   *
   * @param array $form
   *   The form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   */
  public static function redirectNextStep(array $form, FormStateInterface $form_state) {
    /** @var \Drupal\contacts_jobs\JobPostingStep $step */
    $step = $form_state->getTriggeringElement()['#next_step'];
    /** @var \Drupal\contacts_jobs\Entity\JobInterface $job */
    $job = $form_state->get('job');
    $route_parameters = ($job ? ['contacts_job' => $job->id()] : []) + $step->routeParameters;
    $form_state->setRedirect($step->routeName, $route_parameters);
  }

  /**
   * Submission handler to redirect to the next step.
   *
   * @param array $form
   *   The form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   */
  public static function completeFlow(array $form, FormStateInterface $form_state) {
    /** @var \Drupal\contacts_jobs\Entity\JobInterface $job */
    $job = $form_state->get('job');
    $is_edit = $form['actions']['submit']['#workflow'] === 'edit';

    // Don't modify any publish controls if this is an edit.
    if (!$is_edit) {
      // Clear the publish end time if it is in the past.
      if ($job->getPublishEndTime() && $job->getPublishEndTime() < \Drupal::time()->getRequestTime()) {
        $job->setPublishEndTime(NULL);
      }

      // If we don't have a publish start time, set it. The end time will be
      // auto calculated.
      if (!$job->getPublishStartTime()) {
        $job->setPublishStartTime(\Drupal::time()->getRequestTime());
      }

      // Clear the withdrawn status.
      $job->setWithdrawn(FALSE);

      $job->save();
    }

    // Change wording on Thank You.
    \Drupal::messenger()->addMessage($is_edit ?
      new TranslatableMarkup('Thank you for updating your job vacancy %job.', ['%job' => $job->label()]) :
      new TranslatableMarkup('Thank you for posting your job vacancy %job.', ['%job' => $job->label()]));

    $form_state->setRedirectUrl($job->toUrl());
  }

}
