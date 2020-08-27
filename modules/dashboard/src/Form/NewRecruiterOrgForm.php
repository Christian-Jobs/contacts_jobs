<?php

namespace Drupal\contacts_jobs_dashboard\Form;

use Drupal\contacts\Form\AddOrgForm;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Element;

/**
 * Form for adding a recruiter organisation.
 *
 * @package Drupal\contacts_jobs\Form
 */
class NewRecruiterOrgForm extends AddOrgForm {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'contacts_job_dashboard_add_recruiter';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildForm($form, $form_state);

    $form['already_registered'] = [
      '#type' => 'hidden',
      '#value' => 0,
    ];

    // Remove mail from parent implementation.
    unset($form['mail']);

    // Hide the whole form if the user has selected "Yes" to the question
    // "Is your organisation already registered with us?"
    // (see ExistingRecruiterOrgForm).
    foreach (Element::children($form) as $delta) {
      $form[$delta]['#states']['visible'] = [
        [
          [':input[name="already_registered"]' => ['value' => '0']],
          'or',
          [':input.not-found' => ['checked' => TRUE]],
        ],
      ];
    }

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  protected function getProfileFields(array $field_definitions): array {
    $field_definitions['fmcg_currency_code']->setRequired(TRUE);
    return parent::getProfileFields($field_definitions) + [
      'legal_name' => [],
      'org_image' => [],
      'website' => [],
      'crm_phone' => [],
      'fmcg_currency_code' => ['type' => 'options_select'],
      'description_summary' => [],
      'description' => [],
      'headquarters' => ['type' => 'inline_entity_form_simple'],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    parent::submitForm($form, $form_state);

    /* @var \Drupal\group\Entity\GroupInterface $group */
    $group = $this->user->get('group')->entity;

    /* @var \Drupal\user\UserInterface $user */
    // Ensure we're definitely working with a user instance.
    $user = $this->entityTypeManager->getStorage('user')
      ->load($this->currentUser()->id());

    // Save the group and add the current user as a group admin.
    $group->save();
    $group->addMember($user, [
      'group_roles' => [
        'contacts_org-admin',
        'contacts_org-recruiter',
      ],
    ]);

    // Show a message and redirect to the recruiter's dashboard.
    $this->messenger()
      ->addMessage($this->t('Your organisation has been added.'));

    $form_state->setRedirect('contacts_jobs_subscriptions.manage', [
      'user' => $this->user->id(),
    ]);
  }

}
