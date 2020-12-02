<?php

namespace Drupal\contacts_jobs\Entity;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityChangedTrait;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\user\UserInterface;

/**
 * Defines the Job entity.
 *
 * @ingroup contacts_jobs
 *
 * @ContentEntityType(
 *   id = "contacts_job",
 *   label = @Translation("Job"),
 *   bundle_label = @Translation("Job type"),
 *   handlers = {
 *     "list_builder" = "Drupal\contacts_jobs\JobListBuilder",
 *     "view_builder" = "Drupal\contacts_jobs\JobViewBuilder",
 *     "views_data" = "Drupal\views\EntityViewsData",
 *     "form" = {
 *       "default" = "Drupal\contacts_jobs\Form\JobForm",
 *       "admin" = "Drupal\contacts_jobs\Form\JobForm",
 *       "edit" = "Drupal\contacts_jobs\Form\JobForm",
 *       "delete" = "Drupal\Core\Entity\ContentEntityDeleteForm",
 *       "withdraw" = "Drupal\contacts_jobs\Form\JobWithdrawForm",
 *       "publish" = "Drupal\contacts_jobs\Form\JobPublishForm",
 *     },
 *     "access" = "Drupal\contacts_jobs\JobAccessControlHandler",
 *     "route_provider" = {
 *       "html" = "Drupal\contacts_jobs\JobHtmlRouteProvider",
 *     },
 *   },
 *   base_table = "contacts_job",
 *   admin_permission = "administer job entities",
 *   entity_keys = {
 *     "id" = "id",
 *     "bundle" = "type",
 *     "label" = "title",
 *     "uuid" = "uuid",
 *     "uid" = "uid",
 *     "langcode" = "langcode",
 *   },
 *   links = {
 *     "collection" = "/admin/content/jobboard",
 *     "add-page" = "/admin/content/jobboard/add",
 *     "add-form" = "/admin/content/jobboard/add/{contacts_job_type}",
 *     "edit-form" = "/admin/content/jobboard/{contacts_job}",
 *     "publish-form" = "/admin/content/jobboard/{contacts_job}/publish",
 *     "delete-form" = "/admin/content/jobboard/{contacts_job}/delete",
 *     "canonical" = "/job/{contacts_job}",
 *     "post-form" = "/job/post/{contacts_job_type}",
 *     "post-employer-form" = "/job/{contacts_job}/post/employer",
 *     "post-existing-form" = "/job/{contacts_job}/post",
 *     "update-form" = "/job/{contacts_job}/edit",
 *     "repost-form" = "/job/{contacts_job}/repost",
 *     "withdraw-form" = "/job/{contacts_job}/withdraw",
 *   },
 *   bundle_entity_type = "contacts_job_type",
 *   field_ui_base_route = "entity.contacts_job_type.edit_form",
 * )
 */
class Job extends ContentEntityBase implements JobInterface {

  use EntityChangedTrait;

  /**
   * {@inheritdoc}
   */
  public static function preCreate(EntityStorageInterface $storage_controller, array &$values) {
    parent::preCreate($storage_controller, $values);
    $values += [
      'uid' => \Drupal::currentUser()->id(),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getTitle() {
    return $this->get('title')->value;
  }

  /**
   * {@inheritdoc}
   */
  public function setTitle($title) {
    $this->set('title', $title);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getCreatedTime() {
    return $this->get('created')->value;
  }

  /**
   * {@inheritdoc}
   */
  public function setCreatedTime($timestamp) {
    $this->set('created', $timestamp);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getOwner() {
    return $this->get('uid')->entity;
  }

  /**
   * {@inheritdoc}
   */
  public function getOwnerId() {
    return $this->get('uid')->target_id;
  }

  /**
   * {@inheritdoc}
   */
  public function setOwnerId($uid) {
    $this->set('uid', $uid);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function setOwner(UserInterface $account) {
    $this->set('uid', $account->id());
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function isClosed() {
    $closed = $this->get('closing')->value;
    return ($closed < time()) ? TRUE : FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function getClosingTime() {
    return $this->get('closing')->value;
  }

  /**
   * {@inheritdoc}
   */
  public function setClosingTime($timestamp) {
    $this->set('closing', $timestamp);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function isPublished() {
    if ($this->isWithdrawn() || $this->isClosed()) {
      return FALSE;
    }

    $start = $this->getPublishStartTime();
    if (empty($start)) {
      return FALSE;
    }
    $end = $this->getPublishEndTime();
    return ($start < time() && ($end > time() || is_null($end))) ? TRUE : FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function getPublishStartTime() {
    return $this->get('publish_start')->value;
  }

  /**
   * {@inheritdoc}
   */
  public function setPublishStartTime($timestamp) {
    $this->set('publish_start', $timestamp);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getPublishEndTime() {
    if (!$this->getPublishStartTime()) {
      return NULL;
    }

    // Use the min of publish end (if set) and closing time.
    $times = [$this->getClosingTime()];
    if ($end = $this->get('publish_end')->value) {
      $times[] = $end;
    }
    return min($times);
  }

  /**
   * {@inheritdoc}
   */
  public function setPublishEndTime($timestamp) {
    $this->set('publish_end', $timestamp);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function isPromoted() {
    if (!$this->isPublished()) {
      return FALSE;
    }
    $start = $this->getPromotedStartTime();
    $end = $this->getPromotedEndTime();
    return ($start < time() && $end > time()) ? TRUE : FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function getPromotedStartTime() {
    if (!$this->isPublished()) {
      return NULL;
    }
    return $this->get('promoted_start')->value;
  }

  /**
   * {@inheritdoc}
   */
  public function setPromotedStartTime($timestamp) {
    $this->set('promoted_start', $timestamp);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getPromotedEndTime() {
    if (!$this->isPublished() || !$this->getPromotedStartTime()) {
      return NULL;
    }

    // Cannot be promoted beyond the publish date, so take a max.
    $times = [$this->getPublishEndTime()];
    if ($end = $this->get('promoted_end')->value) {
      $times[] = $end;
    }
    return min($times);
  }

  /**
   * {@inheritdoc}
   */
  public function setPromotedEndTime($timestamp) {
    $this->set('promoted_end', $timestamp);
    return $this;
  }

  /**
   * Sets whether or not the job is withdrawn.
   *
   * @param bool $is_withdrawn
   *   Whether the job should be marked as withdrawn.
   *
   * @return $this
   *   Self.
   */
  public function setWithdrawn($is_withdrawn) {
    if ($is_withdrawn) {
      $time = time();
      $this->set('withdrawn', $time);
      if ($this->isPublished()) {
        $this->setPublishEndTime($time);
      }
    }
    else {
      $this->set('withdrawn', NULL);
    }
    return $this;
  }

  /**
   * Whether the job is withdrawn.
   *
   * @return bool
   *   Whether the job is withdrawn.
   */
  public function isWithdrawn() {
    return (bool) $this->get('withdrawn')->value;
  }

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type) {
    $fields = parent::baseFieldDefinitions($entity_type);

    $fields['title'] = BaseFieldDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Title'))
      ->setSettings([
        'max_length' => 255,
        'text_processing' => 0,
      ])
      ->setDisplayOptions('view', [
        'label' => 'hidden',
        'type' => 'string',
        'weight' => -5,
      ])
      ->setDisplayOptions('form', [
        'type' => 'string_textfield',
        'weight' => -4,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE)
      ->setRequired(TRUE);

    $fields['uid'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Posted by'))
      ->setDescription(new TranslatableMarkup('The username of the content author.'))
      ->setSetting('target_type', 'user')
      ->setDisplayOptions('view', [
        'label' => 'hidden',
        'type' => 'author',
        'weight' => 99,
      ])
      ->setDisplayOptions('form', [
        'type' => 'entity_reference_autocomplete',
        'weight' => 19,
        'settings' => [
          'match_operator' => 'CONTAINS',
          'size' => '60',
          'placeholder' => '',
        ],
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    // Salary.
    $fields['job_salary'] = BaseFieldDefinition::create('contacts_jobs_salary')
      ->setLabel(new TranslatableMarkup('Salary'))
      ->setDisplayOptions('view', [
        'label' => 'inline',
        'type' => 'contacts_jobs_salary_default',
      ])
      ->setDisplayOptions('form', [
        'type' => 'contacts_jobs_salary_default',
      ])
      ->setDisplayConfigurable('view', TRUE)
      ->setDisplayConfigurable('form', TRUE);

    $fields['created'] = BaseFieldDefinition::create('created')
      ->setLabel(new TranslatableMarkup('Created'))
      ->setDescription(new TranslatableMarkup('The time that the job was created.'));

    $fields['changed'] = BaseFieldDefinition::create('changed')
      ->setLabel(new TranslatableMarkup('Changed'))
      ->setDescription(new TranslatableMarkup('The time that the job was last edited.'));

    $fields['closing'] = BaseFieldDefinition::create('timestamp')
      ->setLabel(new TranslatableMarkup('Deadline'))
      ->setDescription(new TranslatableMarkup('The last date on which applications will be submitted. If this is before the end of the adverts duration, the job will not be visible after this date.'))
      ->setDisplayOptions('view', [
        'label' => 'hidden',
        'type' => 'timestamp',
        'weight' => 99,
      ])
      ->setDisplayOptions('form', [
        'type' => 'datetime_timestamp_no_default',
        'weight' => 14,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE)
      ->setRequired(TRUE);

    $fields['publish_start'] = BaseFieldDefinition::create('timestamp')
      ->setLabel(new TranslatableMarkup('Publish Date'))
      ->setDescription(new TranslatableMarkup('The first date on which this job will be published.'))
      ->setDisplayOptions('view', [
        'label' => 'hidden',
        'type' => 'timestamp',
        'weight' => 99,
      ])
      ->setDisplayOptions('form', [
        'type' => 'datetime_timestamp_no_default',
        'weight' => 10,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['publish_end'] = BaseFieldDefinition::create('timestamp')
      ->setLabel(new TranslatableMarkup('Publish End'))
      ->setDescription(new TranslatableMarkup('The time that the job ends publishing.'))
      ->setDisplayOptions('view', [
        'label' => 'hidden',
        'type' => 'timestamp',
        'weight' => 99,
      ])
      ->setDisplayOptions('form', [
        'type' => 'datetime_timestamp_no_default',
        'weight' => 11,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['promoted_start'] = BaseFieldDefinition::create('timestamp')
      ->setLabel(new TranslatableMarkup('Promoted Start'))
      ->setDescription(new TranslatableMarkup('The time that the job starts promoting.'))
      ->setDisplayOptions('view', [
        'label' => 'hidden',
        'type' => 'timestamp',
        'weight' => 99,
      ])
      ->setDisplayOptions('form', [
        'type' => 'datetime_timestamp_no_default',
        'weight' => 12,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE)
      ->setRequired(FALSE);

    $fields['promoted_end'] = BaseFieldDefinition::create('timestamp')
      ->setLabel(new TranslatableMarkup('Promoted End'))
      ->setDescription(new TranslatableMarkup('The time that the job ends promoting.'))
      ->setDisplayOptions('view', [
        'label' => 'hidden',
        'type' => 'timestamp',
        'weight' => 99,
      ])
      ->setDisplayOptions('form', [
        'type' => 'datetime_timestamp_no_default',
        'weight' => 13,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE)
      ->setRequired(FALSE);

    $fields['organisation'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Organisation'))
      ->setSetting('target_type', 'user')
      ->setSetting('handler', 'search_api')
      ->setSetting('handler_settings', [
        'index' => 'contacts_index',
        'conditions' => [['roles', 'crm_org']],
      ])
      ->setRequired(TRUE)
      ->setDisplayOptions('view', [
        'label' => 'hidden',
        'type' => 'author',
        'weight' => 99,
      ])
      ->setDisplayOptions('form', [
        'type' => 'entity_reference_autocomplete',
        'weight' => 19,
        'settings' => [
          'match_operator' => 'CONTAINS',
          'size' => '60',
          'placeholder' => '',
        ],
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['withdrawn'] = BaseFieldDefinition::create('timestamp')
      ->setLabel(new TranslatableMarkup('Withdrawn'))
      ->setDescription(new TranslatableMarkup('The time the job was withdrawn'))
      ->setDisplayConfigurable('form', FALSE)
      ->setDisplayConfigurable('view', FALSE);

    return $fields;
  }

  /**
   * {@inheritdoc}
   */
  public function preSave(EntityStorageInterface $storage) {
    parent::preSave($storage);

    // Ensure we have a published end if we have a published start.
    if (!$this->get('publish_start')->isEmpty()) {
      if ($this->get('publish_end')->isEmpty()) {
        // Use the closing time if not otherwise set.
        $this->set('publish_end', $this->getClosingTime());
      }
    }
    else {
      $this->set('publish_end', NULL);
    }

    // Ensure we have a promoted end if we have a promoted start.
    if (!$this->get('promoted_start')->isEmpty()) {
      if ($this->get('promoted_end')->isEmpty()) {
        // Use the unpublish time if not otherwise set.
        $this->set('promoted_end', $this->getPublishEndTime());
      }
    }
    else {
      $this->set('promoted_end', NULL);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheTagsToInvalidate() {
    $tags = parent::getCacheTagsToInvalidate();
    return Cache::mergeTags($tags, [
      'contacts_job:user:' . $this->getOwnerId(),
    ]);
  }

  /**
   * {@inheritdoc}
   *
   * Include the scheduled changes for the changed time.
   */
  public function getChangedTime() {
    $values = [
      // The last modification of the entity.
      $this->get('changed')->value,
      // The closing date.
      $this->getClosingTime(),
      // The publish start/end.
      $this->getPublishStartTime(),
      $this->getPromotedEndTime(),
      // The promoted start/end.
      $this->getPromotedStartTime(),
      $this->getPromotedEndTime(),
    ];

    // Remove anything empty or in the future.
    $now = \Drupal::time()->getRequestTime();
    $values = array_filter($values, function ($time) use ($now) {
      return $time && $time <= $now;
    });

    // Return the max modification time.
    return max($values);
  }

}
