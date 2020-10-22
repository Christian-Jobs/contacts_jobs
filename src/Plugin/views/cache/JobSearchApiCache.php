<?php

namespace Drupal\contacts_jobs\Plugin\views\cache;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\search_api\Plugin\views\cache\SearchApiTagCache;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Defines a cache plugin for jobs within Search API views.
 *
 * Extends Search API's tag cache, but adds a max age for the next job close,
 * (un)publish or (un-)promote times.
 *
 * @ingroup views_cache_plugins
 *
 * @ViewsCache(
 *   id = "search_api_contacts_jobs",
 *   title = @Translation("Jobs (Search API)"),
 * )
 */
class JobSearchApiCache extends SearchApiTagCache {

  /**
   * The cacheability helper.
   *
   * @var \Drupal\contacts_jobs\CacheabilityHelper
   */
  protected $cacheabilityHelper;

  /**
   * The time service.
   *
   * @var \Drupal\Component\Datetime\TimeInterface
   */
  protected $time;

  /**
   * The looked up expiration time, or NULl if not checked.
   *
   * @var int|null
   */
  protected $expires;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $plugin = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    $plugin->cacheabilityHelper = $container->get('contacts_jobs.cacheability_helper');
    $plugin->time = $container->get('datetime.time');
    return $plugin;
  }

  /**
   * Look up the expiration time.
   */
  protected function getExpires(): void {
    if ($this->expires === NULL) {
      $this->expires = $this->cacheabilityHelper->getNextTransition();
    }
  }

  /**
   * {@inheritdoc}
   */
  protected function cacheExpire($type) {
    $this->getExpires();
    return $this->expires === CacheBackendInterface::CACHE_PERMANENT ? NULL : $this->expires;
  }

  /**
   * {@inheritdoc}
   */
  protected function getDefaultCacheMaxAge() {
    $this->getExpires();
    if ($this->expires === CacheBackendInterface::CACHE_PERMANENT) {
      return $this->expires;
    }
    else {
      return $this->expires - $this->time->getRequestTime();
    }
  }

}
