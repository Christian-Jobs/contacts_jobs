<?php

namespace Drupal\contacts_jobs\Plugin\Block;

use Drupal\contacts_jobs\JobAccessControlHandler;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Link;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides 'Post a job' block.
 *
 * @Block(
 *   id = "post_job",
 *   admin_label = @Translation("Post job"),
 *   category = @Translation("Contacts")
 * )
 */
class PostJob extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * The current user service.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected $currentUser;

  /**
   * {@inheritdoc}
   *
   * @param array $configuration
   *   The plugin configuration, i.e. an array with configuration values keyed
   *   by configuration option name. The special key 'context' may be used to
   *   initialize the defined contexts by setting it to an array of context
   *   values keyed by context names.
   * @param string $plugin_id
   *   The plugin_id for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\Core\Session\AccountInterface $current_user
   *   The current user service.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, AccountInterface $current_user) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->currentUser = $current_user;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('current_user')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'button_text' => '',
      'button_link' => '',
      'message' => ['value' => NULL, 'format' => NULL],
      'error' => ['value' => NULL, 'format' => NULL],
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $form['button_text'] = [
      '#title' => $this->t('Button text'),
      '#description' => $this->t('The text to be displayed on the button'),
      '#type' => 'textfield',
      '#default_value' => $this->configuration['button_text'],
    ];

    $form['button_link'] = [
      '#title' => $this->t('Button link'),
      '#description' => $this->t('The path to send the post job form. Access to the page will be checked.'),
      '#type' => 'textfield',
      '#default_value' => $this->configuration['button_link'],
    ];

    $form['message'] = [
      '#title' => $this->t('Message'),
      '#description' => $this->t('The visible text after the Post Job link for visitors who can post jobs.'),
      '#type' => 'text_format',
      '#default_value' => $this->configuration['message']['value'],
      '#format' => $this->configuration['message']['format'],
    ];

    $form['error'] = [
      '#title' => $this->t('Error message'),
      '#description' => $this->t('The visible text for users who cannot post jobs.'),
      '#type' => 'text_format',
      '#default_value' => $this->configuration['error']['value'],
      '#format' => $this->configuration['error']['format'],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    $this->configuration['button_text'] = $form_state->getValue('button_text');
    $this->configuration['button_link'] = $form_state->getValue('button_link');
    $this->configuration['message'] = $form_state->getValue('message');
    $this->configuration['error'] = $form_state->getValue('error');
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $output = [];

    /** @var \Drupal\Core\Access\AccessResult $access */
    $access = JobAccessControlHandler::checkPostAccess($this->currentUser);
    if (!$access->isAllowed()) {
      $output['message'] = [
        '#type' => 'processed_text',
        '#text' => $this->configuration['error']['value'],
        '#format' => $this->configuration['error']['format'],
      ];
      return $output;
    }

    $output['message'] = [
      '#type' => 'processed_text',
      '#text' => $this->configuration['message']['value'],
      '#format' => $this->configuration['message']['format'],
    ];

    $post_link_options = [
      'attributes' => [
        'class' => [
          'btn',
          'btn-secondary',
        ],
      ],
    ];
    $post_url = Url::fromUserInput($this->configuration['button_link'], $post_link_options);
    $output['link'] = Link::fromTextAndUrl($this->configuration['button_text'], $post_url)->toRenderable();
    $output['link']['#attributes']['class'][] = 'mb-3';

    return $output;
  }

}
