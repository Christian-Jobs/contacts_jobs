<?php

namespace Drupal\contacts_jobs\Plugin\Menu;

use Drupal\Core\Menu\LocalTaskDefault;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Symfony\Component\HttpFoundation\Request;

/**
 * Local task plugin for the repost task.
 */
class RepostTask extends LocalTaskDefault {

  /**
   * {@inheritdoc}
   */
  public function getTitle(?Request $request = NULL, ?RouteMatchInterface $current_route_match = NULL) {
    $key = 'post';
    /** @var \Drupal\contacts_jobs\Entity\JobInterface $job */
    $job = $current_route_match->getParameter('contacts_job');
    if ($job->isPublished()) {
      return new TranslatableMarkup('Extend');
    }
    elseif ($job->getPublishStartTime()) {
      return new TranslatableMarkup('Re-post');
    }
    return new TranslatableMarkup('Post');
  }

}
