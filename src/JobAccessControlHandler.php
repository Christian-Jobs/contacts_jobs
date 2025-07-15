<?php

namespace Drupal\contacts_jobs;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Entity\EntityAccessControlHandler;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Session\AccountInterface;

/**
 * Access controller for the Job entity.
 *
 * @see \Drupal\contacts_jobs\Entity\Job.
 */
class JobAccessControlHandler extends EntityAccessControlHandler {

  /**
   * {@inheritdoc}
   */
  protected function checkAccess(EntityInterface $entity, $operation, AccountInterface $account) {
    /** @var \Drupal\contacts_jobs\Entity\JobInterface $entity */
    switch ($operation) {
      case 'view':
        if (!$entity->isPublished()) {
          return AccessResult::allowedIfHasPermission($account, 'view unpublished job entities')
            ->orIf(
              AccessResult::allowedIfHasPermission($account, 'edit own job entities')
                ->andIf(
                  AccessResult::allowedIf($entity->getOwnerId() == $account->id())
                    ->addCacheContexts(['user'])
                )
            )
            ->addCacheableDependency($entity);
        }
        return AccessResult::allowedIfHasPermission($account, 'view published job entities')
          ->addCacheableDependency($entity);

      // Back end only operation to publish jobs.
      case 'publish':
        return AccessResult::allowedIfHasPermission($account, 'edit job entities')
          ->orIf(
            AccessResult::forbiddenIf($entity->getPublishStartTime())
              ->addCacheableDependency($entity)
          );

      // Either staff or the submitter can withdraw active jobs.
      case 'withdraw':
        // Either staff or the submitter can withdraw.
        if (!$entity->getPublishEndTime() || $entity->isWithdrawn()) {
          return AccessResult::forbidden()->setCacheMaxAge(0);
        }
        return AccessResult::allowedIfHasPermission($account, 'edit job entities')
          ->orIf(
            AccessResult::allowedIfHasPermission($account, 'edit own job entities')
              ->andIf(
                AccessResult::allowedIf($entity->getOwnerId() == $account->id())
                  ->addCacheContexts(['user'])
              )
              ->addCacheableDependency($entity)
          )
          ->orIf(
            AccessResult::forbiddenIf($entity->isPublished())
              ->addCacheableDependency($entity)
          )
          ->setCacheMaxAge(0);

      // Update is an administrative operation. Modify is the front end version.
      case 'update':
        return AccessResult::allowedIfHasPermission($account, 'edit job entities');

      // Modify is only allowed for the owner.
      case 'modify':
        return AccessResult::allowedIfHasPermission($account, 'edit own job entities')
          ->andIf(
            AccessResult::allowedIf($entity->getOwnerId() == $account->id())
              ->addCacheContexts(['user'])
              ->addCacheableDependency($entity)
          );

      case 'delete':
        return AccessResult::allowedIfHasPermission($account, 'delete job entities');
    }

    // Unknown operation, no opinion.
    return AccessResult::neutral();
  }

  /**
   * {@inheritdoc}
   */
  protected function checkCreateAccess(AccountInterface $account, array $context, $entity_bundle = NULL) {
    return AccessResult::allowedIfHasPermission($account, 'add job entities');
  }

}
