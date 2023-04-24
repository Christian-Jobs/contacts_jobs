<?php

namespace Drupal\contacts_jobs;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Helper for calculating job cacheability.
 */
class CacheabilityHelper {

  /**
   * Prefix for the cache key.
   */
  const CACHE_KEY_PREFIX = 'contacts_job.cacheability:';

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The time service.
   *
   * @var \Drupal\Component\Datetime\TimeInterface
   */
  protected $time;

  /**
   * The cache for storing computed values.
   *
   * @var \Drupal\Core\Cache\CacheBackendInterface
   */
  protected $cache;

  /**
   * Constructs the cacheability helper service.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Component\Datetime\TimeInterface $time
   *   The time service.
   * @param \Drupal\Core\Cache\CacheBackendInterface $cache
   *   The cache for storing computed values.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, TimeInterface $time, CacheBackendInterface $cache) {
    $this->entityTypeManager = $entity_type_manager;
    $this->time = $time;
    $this->cache = $cache;
  }

  /**
   * Get the expiry based on the next transitioning job.
   *
   * @param bool $promoted
   *   Whether promoted transitions should be included.
   * @param bool $age
   *   Whether age should be returned, rather than the expiry date.
   *
   * @return int
   *   The timestamp of the next transition/max age depending on $age, or
   *   CacheBackendInterface::CACHE_PERMANENT if the cache can be permanent.
   */
  public function getNextTransition(bool $promoted = TRUE, bool $age = FALSE): int {
    $cache_key = static::CACHE_KEY_PREFIX . 'next_transition:' . ($promoted ? 'promoted' : 'published');
    $cache = $this->cache->get($cache_key);
    $now = $this->time->getRequestTime();
    if ($cache) {
      return $age && $cache->data !== CacheBackendInterface::CACHE_PERMANENT ?
        $cache->data - $now :
        $cache->data;
    }

    // We don't have a cached value, so query for it.
    $query = $this->entityTypeManager
      ->getStorage('contacts_job')
      ->getAggregateQuery('OR');

    $query->aggregate('id', 'COUNT');

    $fields = [
      'closing',
      'publish_start',
      'publish_end',
    ];
    if ($promoted) {
      $fields[] = 'promoted_start';
      $fields[] = 'promoted_end';
    }

    // Add the minimum and filter to future for each field. The whole query is
    // using the OR conjunction.
    foreach ($fields as $field) {
      $query->aggregate($field, 'MIN');
      $query->condition($field, $now, '>');
    }

    $query->accessCheck(TRUE);

    $result = $query->execute()[0] ?? FALSE;

    // If we have no results, we can cache permanently and tags will be
    // invalidated when the data changes.
    if ($result === FALSE || $result['id_count'] == 0) {
      $this->cache->set($cache_key, CacheBackendInterface::CACHE_PERMANENT);
      return CacheBackendInterface::CACHE_PERMANENT;
    }

    // Otherwise, use the first future value for our relevant fields.
    $times = [];
    foreach ($fields as $field) {
      $value = $result["{$field}_min"] ?: 0;
      if ($value > $now) {
        $times[] = $value;
      }
    }
    $time = $times ? min($times) : CacheBackendInterface::CACHE_PERMANENT;

    // Cache and return the time.
    $this->cache->set($cache_key, $time, $time, ['contacts_job_list']);
    return $age && $time !== CacheBackendInterface::CACHE_PERMANENT ?
      $time - $now :
      $time;
  }

}
