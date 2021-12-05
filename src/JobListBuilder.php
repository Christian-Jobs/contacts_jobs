<?php

namespace Drupal\contacts_jobs;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityListBuilder;

/**
 * Defines a class to build a listing of Job entities.
 *
 * @ingroup contacts_jobs
 */
class JobListBuilder extends EntityListBuilder {

  /**
   * {@inheritdoc}
   */
  public function buildHeader() {
    $header['id'] = $this->t('Job ID');
    $header['name'] = $this->t('Name');
    return $header + parent::buildHeader();
  }

  /**
   * {@inheritdoc}
   */
  public function render() {
    // Rather than using the normal list, render our view with the filters.
    return views_embed_view('job_list_admin', 'embed');
  }

  /**
   * {@inheritdoc}
   */
  protected function getDefaultOperations(EntityInterface $entity) {
    /** @var \Drupal\contacts_jobs\Entity\JobInterface $entity */
    $operations = parent::getDefaultOperations($entity);

    if ($entity->access('modify')) {
      // If the job has never been published, show the post form.
      if (!$entity->getPublishStartTime()) {
        $operations['post'] = [
          'title' => $this->t('Post'),
          'url' => $entity->toUrl('post-existing-form'),
          'weight' => -10,
        ];
      }
      else {
        $operations['update'] = [
          'title' => $this->t('Update'),
          'url' => $entity->toUrl('update-form'),
          'weight' => -10,
        ];

        $operations['extend'] = [
          'title' => $entity->isPublished() ? $this->t('Extend') : $this->t('Re-post'),
          'url' => $entity->toUrl('repost-form'),
          'weight' => -8,
        ];
      }
    }

    if (isset($operations['edit'])) {
      $operations['edit']['weight'] = -5;
    }

    $operations['view'] = [
      'title' => $this->t('View'),
      'url' => $entity->toUrl('canonical'),
    ];

    if ($entity->access('publish')) {
      $operations['publish'] = [
        'title' => $this->t('Publish'),
        'weight' => 10,
        'url' => $this->ensureDestination($entity->toUrl('publish-form')),
      ];
    }

    if ($entity->access('withdraw')) {
      $operations['withdraw'] = [
        'title' => $this->t('Withdraw'),
        'weight' => 10,
        'url' => $this->ensureDestination($entity->toUrl('withdraw-form')),
      ];
    }

    return $operations;
  }

}
