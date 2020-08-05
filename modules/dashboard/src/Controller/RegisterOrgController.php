<?php

namespace Drupal\contacts_jobs_dashboard\Controller;

use Drupal\contacts_jobs_dashboard\Form\ExistingRecruiterOrgForm;
use Drupal\contacts_jobs_dashboard\Form\NewRecruiterOrgForm;
use Drupal\Core\Controller\ControllerBase;

/**
 * Register organisation controller.
 *
 * @package Drupal\contacts_jobs_dashboard\Controller
 */
class RegisterOrgController extends ControllerBase {

  /**
   * Register form.
   *
   * @return array
   *   Output.
   */
  public function register() {
    $build = [];

    $build['header'] = [
      '#type' => 'html_tag',
      '#tag' => 'h2',
      '#value' => $this->t('Your Organisation Details'),
    ];

    $build['existing_org'] = $this->formBuilder()->getForm(ExistingRecruiterOrgForm::class);
    $build['new_org'] = $this->formBuilder()->getForm(NewRecruiterOrgForm::class);

    return $build;
  }

}
