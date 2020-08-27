<?php

namespace Drupal\contacts_jobs_dashboard\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for selecting an existing organisation.
 *
 * @package Drupal\contacts_jobs_dashboard\Form
 */
class ExistingRecruiterOrgForm extends FormBase {

  /**
   * Entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $self = parent::create($container);
    $self->entityTypeManager = $container->get('entity_type.manager');
    return $self;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'recruiter_org_existing_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['#attached']['library'][] = 'contacts_jobs_dashboard/recruiter_registration';

    $form['already_registered'] = [
      '#type' => 'radios',
      '#title' => $this->t('Is your organisation already registered with us?'),
      '#options' => [
        1 => $this->t('Yes'),
        0 => $this->t('No'),
      ],
      '#default_value' => $form_state->getUserInput()['already_registered'] ?? NULL,
    ];

    // The search field and buttons on this form are only visible/required
    // if "Is your organisation already registered" has Yes selected.
    $states = [
      'visible' => [
        [
          [':input[name="already_registered"]' => ['value' => '1']],
        ],
      ],
    ];

    $form['existing_org'] = [
      '#title' => $this->t('Search for your organisation'),
      '#description' => $this->t("Enter the name of your organisation and select it from the list. If you can't find it, select <em>I can't find my organisation</em> below."),
      '#type' => 'entity_autocomplete',
      '#target_type' => 'user',
      '#selection_handler' => 'search_api:organisation',
      '#required' => TRUE,
      '#selection_settings' => [
        'index' => 'contacts_index',
        'conditions' => [
          ['roles', 'crm_org'],
        ],
      ],
      '#states' => $states,
    ];
    // Make sure required states matches visibility too.
    $form['existing_org']['#states']['required'] = $form['existing_org']['#states']['visible'];

    $form['actions'] = [
      '#type' => 'actions',
      '#states' => $states,
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#button_type' => 'primary',
      '#value' => $this->t('Continue with selected organisation'),
      '#submit' => ['::submitForm'],
    ];

    $form['actions']['not_found_button'] = [
      '#type' => 'html_tag',
      '#tag' => 'a',
      '#value' => $this->t("I can't find my organisation"),
      '#attributes' => [
        'class' => ['button', 'btn', 'btn-secondary', 'not-found'],
      ],
    ];

    // This invisible checkbox is used as a marker for #states.
    // When the user clicks the "I can't find my organisation" button, it'll
    // cause this checkbox to be checked. This can then be used by #states on
    // the NewRecruiterOrgForm.
    $form['actions']['not_found'] = [
      '#type' => 'checkbox',
      '#attributes' => [
        'class' => ['not-found'],
      ],
      '#title' => $this->t("I can't find my organisation"),
      '#prefix' => '<span class="hidden">',
      '#suffix' => '</span>',
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $user_storage = $this->entityTypeManager->getStorage('user');
    $org_id = $form_state->getValue('existing_org');
    $org = $user_storage->load($org_id);

    /* @var \Drupal\user\UserInterface $user */
    // Ensure we're definitely working with a user instance.
    $user = $user_storage
      ->load($this->currentUser()->id());

    /* @var \Drupal\group\Entity\GroupInterface $group */
    $group = $org->get('group')->entity;
    if ($group->isNew()) {
      // Group must be saved before trying to add a member.
      $group->save();
    }
    // Calling addMember saves internally.
    // Adding without any group roles as that will be handled by approval step.
    $group->addMember($user);

    $this->messenger()->addMessage($this->t('Thank you for selecting your organisation.'));

    $form_state->setRedirect('contacts_user_dashboard.summary', [
      'user' => $this->currentUser()->id(),
    ]);
  }

}
