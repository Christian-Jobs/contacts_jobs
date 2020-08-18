<?php

namespace Drupal\contacts_jobs\Form;

use Drupal\Core\Entity\ContentEntityForm;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * The employer (organisation) form for a job.
 */
class EmployerForm extends ContentEntityForm {

  use JobPostingFlowFormTrait;

  /**
   * The job we are editing the employer for.
   *
   * @var \Drupal\contacts_jobs\Entity\JobInterface
   */
  protected $job;

  /**
   * The employer, if it already exists.
   *
   * @var \Drupal\user\UserInterface|null
   */
  protected $organisation;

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
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    /** @var static $form */
    $form = parent::create($container);
    $form->flowManager = $container->get('contacts_jobs.job_posting_flow_manager');
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function getEntityFromRouteMatch(RouteMatchInterface $route_match, $entity_type_id) {
    $this->job = $route_match->getParameter('contacts_job');
    $this->organisation = $this->job->get('organisation')->entity;

    // If we have an organisation, attempt to get a profile.
    if ($this->organisation) {
      if ($profile = $this->organisation->get('profile_crm_org')->entity) {
        return $profile;
      }
    }

    // Otherwise, create one.
    return $this->entityTypeManager
      ->getStorage('profile')
      ->create([
        'type' => 'crm_org',
        'uid' => $this->organisation ? $this->organisation->id() : NULL,
        'status' => TRUE,
        'is_default' => TRUE,
      ]);
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    if ($redirect = $this->buildSteps($form, $this->job)) {
      return $redirect;
    }
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function form(array $form, FormStateInterface $form_state) {
    $form = parent::form($form, $form_state);

    // Ensure the employer name is required.
    if (!empty($form['crm_org_name'])) {
      $form['crm_org_name']['widget'][0]['value']['#required'] = TRUE;
    }

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  protected function actions(array $form, FormStateInterface $form_state) {
    $actions['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save'),
      '#submit' => ['::submitForm', '::save'],
    ];

    $this->flowManager->actions($actions, $form, $form_state, $this->steps, $this->job);

    return $actions;
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state) {
    /** @var \Drupal\user\UserInterface $current_user */
    $current_user = $this->entityTypeManager->getStorage('user')->load($this->currentUser()->id());

    // If there is no existing organisation, create one now.
    if (!$this->organisation) {
      $this->organisation = $this->entityTypeManager
        ->getStorage('user')
        ->create([
          'roles' => ['crm_org'],
        ]);
      $this->organisation->save();
      $this->entity->setOwner($this->organisation);

      // Add the job poster to the group.
      if (!$current_user->isAnonymous()) {
        /** @var \Drupal\group\Entity\GroupInterface $group */
        $group = $this->organisation->group->entity;
        // Save the group if it's new as unsaved groups cannot have members.
        if ($group->isNew()) {
          $group->save();
        }
        $group->addMember($current_user, ['group_roles' => 'contacts_org-editor']);
        $group->save();
      }
    }

    // Let the normal happen.
    $result = parent::save($form, $form_state);

    // Ensure the employer is set on the job.
    if ($this->job) {
      $org_field = $this->job->get('organisation');
      if ($org_field->isEmpty()) {
        $org_field->setValue($this->organisation->id());
        $this->job->save();
      }
    }

    // Store the job on the form state for the flow manager submission handlers.
    $form_state->set('job', $this->job);

    // If we're not in an active workflow, we should set a message and redirect.
    if (!$this->flowManager->getActiveWorkflow()) {
      $this->messenger->addMessage($this->t('Your changes to %employer have been saved.', ['%job' => $this->organisation->label()]));
      $form_state->setRedirect('entity.contacts_job.canonical', ['contacts_job' => $this->entity->id()]);
    }

    return $result;
  }

  /**
   * {@inheritdoc}
   */
  protected function showRevisionUi() {
    /** @var \Drupal\profile\Entity\ProfileTypeInterface $profile_type */
    $profile_type = $this->entityTypeManager->getStorage('profile_type')->load($this->entity->bundle());
    return $profile_type->showRevisionUi();
  }

}
