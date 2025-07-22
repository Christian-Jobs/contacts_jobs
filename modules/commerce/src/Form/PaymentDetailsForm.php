<?php

namespace Drupal\contacts_jobs_commerce\Form;

use CommerceGuys\Intl\Formatter\CurrencyFormatterInterface;
use Drupal\commerce\InlineFormManager;
use Drupal\commerce_order\Entity\OrderInterface;
use Drupal\commerce_payment\Entity\PaymentGatewayInterface;
use Drupal\commerce_payment\PaymentOption;
use Drupal\commerce_payment\Plugin\Commerce\PaymentGateway\SupportsCreatingPaymentMethodsInterface;
use Drupal\commerce_payment\PaymentOptionsBuilderInterface;
use Drupal\commerce_payment\Plugin\Commerce\PaymentGateway\SupportsStoredPaymentMethodsInterface;
use Drupal\commerce_price\MinorUnitsConverterInterface;
use Drupal\commerce_stripe\ErrorHelper;
use Drupal\commerce_stripe\Plugin\Commerce\PaymentGateway\StripeInterface;
use Drupal\Component\Render\FormattableMarkup;
use Drupal\Component\Utility\NestedArray;
use Drupal\contacts_jobs\Entity\JobInterface;
use Drupal\contacts_jobs\Form\JobPostingFlowFormTrait;
use Drupal\contacts_jobs_commerce\Event\JobProductVariationEvent;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\user\UserInterface;
use Stripe\Customer;
use Stripe\Exception\ApiErrorException;
use Stripe\PaymentIntent;
use Stripe\PaymentMethod;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * Form controller for Job payment forms.
 *
 * @ingroup contacts_jobs
 */
class PaymentDetailsForm extends FormBase {

  use JobPostingFlowFormTrait;

  /**
   * The job we are editing the employer for.
   *
   * @var \Drupal\contacts_jobs\Entity\JobInterface
   */
  protected $job;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * The currency formatter.
   *
   * @var \CommerceGuys\Intl\Formatter\CurrencyFormatterInterface
   */
  protected CurrencyFormatterInterface $currencyFormatter;

  /**
   * The payment options builder.
   *
   * @var \Drupal\commerce_payment\PaymentOptionsBuilderInterface
   */
  protected PaymentOptionsBuilderInterface $paymentOptionsBuilder;

  /**
   * The inline form manager.
   *
   * @var \Drupal\commerce\InlineFormManager
   */
  protected InlineFormManager $inlineFormManager;

  /**
   * The event dispatcher.
   *
   * @var \Symfony\Component\EventDispatcher\EventDispatcherInterface
   */
  protected EventDispatcherInterface $eventDispatcher;

  /**
   * The job board commerce config.
   *
   * @var \Drupal\Core\Config\ImmutableConfig
   */
  protected ImmutableConfig $config;

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  protected $currentUser;

  /**
   * The order.
   *
   * @var \Drupal\commerce_order\Entity\OrderInterface|bool
   */
  protected OrderInterface|bool $order = FALSE;

  /**
   * The minor units converter.
   *
   * @var \Drupal\commerce_price\MinorUnitsConverterInterface
   */
  protected MinorUnitsConverterInterface $minorUnitsConverter;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $form = parent::create($container);
    $form->entityTypeManager = $container->get('entity_type.manager');
    $form->currencyFormatter = $container->get('commerce_price.currency_formatter');
    $form->paymentOptionsBuilder = $container->get('commerce_payment.options_builder');
    $form->inlineFormManager = $container->get('plugin.manager.commerce_inline_form');
    $form->eventDispatcher = $container->get('event_dispatcher');
    $form->config = $container->get('config.factory')->get('contacts_jobs_commerce.settings');
    $form->flowManager = $container->get('contacts_jobs.job_posting_flow_manager');
    $form->currentUser = $container->get('current_user');
    $form->minorUnitsConverter = $container->get('commerce_price.minor_units_converter');
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'contacts_jobs_commerce_payment';
  }

  /**
   * {@inheritdoc}
   */
  protected function getActiveStep(): string {
    return 'pay';
  }

  /**
   * Helper to get the related order.
   *
   * @return \Drupal\commerce_order\Entity\OrderInterface
   *   Returns the related order.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function getOrder(): OrderInterface {
    if (!$this->order) {
      $this->getOrderForJob($this->job);
    }
    return $this->order;
  }

  /**
   * Form constructor.
   *
   * @param array $form
   *   An associative array containing the structure of the form.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current state of the form.
   * @param \Drupal\contacts_jobs\Entity\JobInterface|null $contacts_job
   *   The job we are paying form.
   * @param \Drupal\Core\Routing\RouteMatchInterface|null $route_match
   *   The current route match.
   *
   * @return array
   *   The form structure.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Core\TypedData\Exception\MissingDataException
   * @throws \Drupal\Component\Plugin\Exception\PluginException
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?JobInterface $contacts_job = NULL, ?RouteMatchInterface $route_match = NULL): array {
    $form['#id'] = 'job-payment-form';
    $form['#parents'] = [];
    $form['actions'] = [
      '#type' => 'actions',
      'submit' => [
        '#type' => 'submit',
        '#submit' => ['::submitForm'],
        '#button_type' => 'primary',
      ],
    ];

    if (!$contacts_job) {
      throw new \InvalidArgumentException('Job is required for the payment form.');
    }
    $this->job = $contacts_job;

    if ($redirect = $this->buildSteps($form, $this->job)) {
      return $redirect;
    }

    $this->getOrderForJob($contacts_job);

    // The only reason we cant get an order is if the no product can be found.
    if (!$this->order) {
      $this->logger('contacts_jobs_commerce')
        ->error('Unable to determine product for %job [@id].', [
          '%job' => $contacts_job->label(),
          '@id' => $contacts_job->id(),
        ]);

      $this->messenger()->addError($this->t('Sorry, something unexpected went wrong. Please try again later.'));
      return [];
    }

    $price = $this->order->getTotalPrice();
    $form['order_description'] = [
      '#type' => 'item',
      '#title' => $this->t('You are buying'),
      '#markup' => new FormattableMarkup('@label - @price', [
        '@label' => $this->order->get('order_items')->first()->entity->label(),
        '@price' => $this->currencyFormatter->format($price->getNumber(), $price->getCurrencyCode()),
      ]),
    ];

    if (!$this->order->getBalance()->isPositive()) {
      $this->flowManager->actions($form['actions'], $form, $form_state, $this->steps, $this->job);
      // Overwrite the main action.
      $form['actions']['submit']['#button_type'] = 'primary';
      $form['actions']['submit']['#submit'] = ['::submitForm'];
      return $form;
    }

    /** @var \Drupal\commerce_payment\PaymentGatewayStorageInterface $payment_gateway_storage */
    $payment_gateway_storage = $this->entityTypeManager->getStorage('commerce_payment_gateway');
    // Load the payment gateways. This fires an event for filtering the
    // available gateways, and then evaluates conditions on all remaining ones.
    $payment_gateways = $payment_gateway_storage->loadMultipleForOrder($this->order);
    // Can't proceed without any payment gateways.
    if (empty($payment_gateways)) {
      $this->messenger()->addError($this->t('There are no payment gateways available for this order. Please try again later.'));
      return $form;
    }

    // Core bug #1988968 doesn't allow the payment method add form JS to depend
    // on an external library, so the libraries need to be preloaded here.
    foreach ($payment_gateways as $payment_gateway) {
      $plugin = $payment_gateway->getPlugin();
      // Use the new getLibraries method if available, otherwise use the old one.
      if (is_callable([$plugin, 'getLibraries'])) {
        foreach ($plugin->getLibraries() as $library) {
          $form['#attached']['library'][] = $library;
        }
      }
      else if ($library = $plugin->getJsLibrary()) {
        $form['#attached']['library'][] = $library;
      }
    }

    $options = $this->paymentOptionsBuilder->buildOptions($this->order, $payment_gateways);
    $option_labels = array_map(function (PaymentOption $option) {
      return $option->getLabel();
    }, $options);
    $default_option_id = NestedArray::getValue($form_state->getUserInput(), ['payment_method']);
    if ($default_option_id && isset($options[$default_option_id])) {
      $default_option = $options[$default_option_id];
    }
    else {
      $default_option = $this->paymentOptionsBuilder->selectDefaultOption($this->order, $options);
    }

    $form['payment_method'] = [
      '#type' => 'radios',
      '#title' => $this->t('Payment method'),
      '#options' => $option_labels,
      '#default_value' => $default_option->getId(),
      '#ajax' => [
        'callback' => [get_class($this), 'ajaxRefresh'],
        'wrapper' => $form['#id'],
      ],
      '#access' => count($options) > 1,
    ];
    // Add a class to each individual radio, to help themers.
    foreach ($options as $option) {
      $class_name = $option->getPaymentMethodId() ? 'stored' : 'new';
      $form['payment_method'][$option->getId()]['#attributes']['class'][] = "payment-method--$class_name";
    }
    // Store the options for submitPaneForm().
    $form['#payment_options'] = $options;

    $default_payment_gateway_id = $default_option->getPaymentGatewayId();
    $payment_gateway = $payment_gateways[$default_payment_gateway_id];
    $payment_gateway_plugin = $payment_gateway->getPlugin();
    if ($payment_gateway_plugin instanceof SupportsStoredPaymentMethodsInterface) {
      $form = $this->buildPaymentMethodForm($form, $form_state, $default_option);
    }
    elseif ($payment_gateway_plugin->collectsBillingInformation()) {
      $form = $this->buildBillingProfileForm($form, $form_state);
    }

    $this->flowManager->actions($form['actions'], $form, $form_state, $this->steps, $this->job);
    // Overwrite the main action label and submit handlers as job publishing
    // is handled by the order paid event..
    $form['actions']['submit']['#value'] = $this->t('Make payment');
    $form['actions']['submit']['#submit'] = ['::submitForm'];

    return $form;
  }

  /**
   * Builds the payment method form for the selected payment option.
   *
   * @param array $form
   *   The pane form.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state of the parent form.
   * @param \Drupal\commerce_payment\PaymentOption $payment_option
   *   The payment option.
   *
   * @return array
   *   The modified pane form.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  protected function buildPaymentMethodForm(array $form, FormStateInterface $form_state, PaymentOption $payment_option): array {
    if ($payment_option->getPaymentMethodId() && !$payment_option->getPaymentMethodTypeId()) {
      /** @var \Drupal\commerce_payment\Entity\PaymentMethodInterface $payment_method */
      $payment_method = $this->entityTypeManager
        ->getStorage('commerce_payment_method')
        ->load($payment_option->getPaymentMethodId());

      $gateway = $payment_method->getPaymentGateway();
      $gateway_plugin = $gateway->getPlugin();
      if ($gateway_plugin instanceof StripeInterface) {
        // Get or set up a payment intent to be validated.
        if ($intent_id = $this->order->getData('stripe_intent')) {
          $intent = PaymentIntent::retrieve($intent_id);
        }

        if (empty($intent)) {
          $this->order->set('payment_method', $payment_method);
          $intent = $gateway_plugin->createPaymentIntent($this->order, FALSE);
        }
        elseif ($payment_method->getRemoteId() !== $intent->payment_method) {
          $this->order->set('payment_method', $payment_method);
          PaymentIntent::update($intent->id, [
            'payment_method' => $payment_method->getRemoteId(),
          ]);
          $intent->refresh();
        }
        $form['#attached']['library'][] = 'commerce_stripe/stripe';
        $form['#attached']['library'][] = 'commerce_stripe/checkout_review';
        $form['#attached']['drupalSettings']['commerceStripe'] = [
          'publishableKey' => $gateway_plugin->getPublishableKey(),
          'clientSecret' => $intent->client_secret,
          'buttonId' => 'edit-submit',
          'orderId' => $this->order->id(),
          'paymentMethod' => $intent->payment_method,
        ];
      }

      // Editing payment methods at checkout is not supported.
      return $form;
    }

    // Clear the stripe button ID as the form and review js clash.
    $form['#attached']['drupalSettings']['commerceStripe']['buttonId'] = NULL;

    /** @var \Drupal\commerce_payment\PaymentMethodStorageInterface $payment_method_storage */
    $payment_method_storage = $this->entityTypeManager->getStorage('commerce_payment_method');
    $payment_method = $payment_method_storage->create([
      'type' => $payment_option->getPaymentMethodTypeId(),
      'payment_gateway' => $payment_option->getPaymentGatewayId(),
      'uid' => $this->order->getCustomerId(),
      'billing_profile' => $this->order->getBillingProfile(),
      'reusable' => FALSE,
    ]);
    $inline_form = $this->inlineFormManager->createInstance('payment_gateway_form', [
      'operation' => 'add-payment-method',
    ], $payment_method);

    $form['add_payment_method'] = [
      '#parents' => array_merge($form['#parents'], ['add_payment_method']),
      '#inline_form' => $inline_form,
      '#allow_reusable' => TRUE,
      '#always_save' => FALSE,
      '#free_orders' => TRUE,
    ];
    $form['add_payment_method'] = $inline_form->buildInlineForm($form['add_payment_method'], $form_state);

    /** @var \Drupal\commerce_payment\Entity\PaymentGatewayInterface $gateway */
    $gateway = $this->entityTypeManager
      ->getStorage('commerce_payment_gateway')
      ->load($payment_option->getPaymentGatewayId());
    $gateway_plugin = $gateway->getPlugin();
    if ($gateway_plugin instanceof StripeInterface) {
      try {
        if ($intent_id = $this->order->getData('stripe_intent')) {
          $intent = PaymentIntent::retrieve($intent_id);
        }
        else {
          $amount = $this->order->getBalance();
          $intent_array = [
            'amount' => $this->minorUnitsConverter->toMinorUnits($amount),
            'currency' => $amount->getCurrencyCode(),
            'payment_method_types' => ['card'],
            'metadata' => [
              'order_id' => $this->order->id(),
              'store_id' => $this->order->getStoreId(),
            ],
            'capture_method' => 'manual',
            'customer' => $this->getRemoteCustomerId($this->order->getCustomer(), $gateway),
          ];
          $intent = PaymentIntent::create($intent_array);
          $this->order->setData('stripe_intent', $intent->id)->save();
        }
        $form['add_payment_method']['payment_details']['#attached']['drupalSettings']['commerceStripe']['clientSecret'] = $intent->client_secret;
      }
      catch (ApiErrorException $e) {
        ErrorHelper::handleException($e);
      }
    }

    return $form;
  }

  /**
   * Builds the billing profile form.
   *
   * @param array $form
   *   The pane form.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state of the parent form.
   *
   * @return array
   *   The modified pane form.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  protected function buildBillingProfileForm(array $form, FormStateInterface $form_state) {
    $billing_profile = $this->order->getBillingProfile();
    if (!$billing_profile) {
      $billing_profile = $this->entityTypeManager->getStorage('profile')->create([
        'uid' => $this->order->getCustomerId(),
        'type' => 'customer',
      ]);
    }
    $inline_form = $this->inlineFormManager->createInstance('customer_profile', [
      'profile_scope' => 'billing',
      'available_countries' => $this->order->getStore()->getBillingCountries(),
    ], $billing_profile);

    $form['billing_information'] = [
      '#parents' => array_merge($form['#parents'] ?? [], ['billing_information']),
      '#inline_form' => $inline_form,
    ];
    $form['billing_information'] = $inline_form->buildInlineForm($form['billing_information'], $form_state);

    return $form;
  }

  /**
   * Ajax callback.
   */
  public static function ajaxRefresh(array $form, FormStateInterface $form_state) {
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    if ($this->order->isPaid() || $this->order->getTotalPrice()->isZero()) {
      return;
    }

    $values = $form_state->getValue($form['#parents']);
    if (!isset($values['payment_method'])) {
      $form_state->setError($form, $this->t('There are no payment gateways available for this order. Please try again later.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Set the job on form state for the workflow manager.
    $form_state->set('job', $this->job);
    // Ensure the same object is set against the order for any transition events
    // or hooks that modify the job.
    $this->order->set('contacts_job', $this->job);

    $billing_profile = NULL;
    if (isset($form['billing_information'])) {
      /** @var \Drupal\commerce\Plugin\Commerce\InlineForm\EntityInlineFormInterface $inline_form */
      $inline_form = $form['billing_information']['#inline_form'];
      /** @var \Drupal\profile\Entity\ProfileInterface $billing_profile */
      $billing_profile = $inline_form->getEntity();
      $this->order->setBillingProfile($billing_profile);
    }

    // If there is no balance to pay, we don't need to do anything payment
    // related, so place the order and return early.
    if ($this->order->isPaid() || $this->order->getTotalPrice()->isZero()) {
      $this->order->getState()->applyTransitionById('place');
      $this->order->save();

      /** @var \Drupal\contacts_jobs\Entity\JobInterface $job */
      $job = $this->order->get('contacts_job')->entity;
      $form_state->setRedirectUrl($job->toUrl());

      $this->messenger()->addMessage(new TranslatableMarkup('Thank you for posting your job vacancy %job.', ['%job' => $job->label()]));

      return;
    }

    $values = $form_state->getValues();
    /** @var \Drupal\commerce_payment\PaymentOption $selected_option */
    $selected_option = $form['#payment_options'][$values['payment_method']];
    /** @var \Drupal\commerce_payment\PaymentGatewayStorageInterface $payment_gateway_storage */
    $payment_gateway_storage = $this->entityTypeManager->getStorage('commerce_payment_gateway');
    /** @var \Drupal\commerce_payment\Entity\PaymentGatewayInterface $payment_gateway */
    $payment_gateway = $payment_gateway_storage->load($selected_option->getPaymentGatewayId());
    if (!$payment_gateway) {
      return;
    }

    $payment_gateway_plugin = $payment_gateway->getPlugin();
    if ($payment_gateway_plugin instanceof SupportsCreatingPaymentMethodsInterface) {
      if (!empty($selected_option->getPaymentMethodTypeId())) {
        /** @var \Drupal\commerce\Plugin\Commerce\InlineForm\EntityInlineFormInterface $inline_form */
        $inline_form = $form['add_payment_method']['#inline_form'];
        // The payment method was just created.
        $payment_method = $inline_form->getEntity();

        if ($payment_gateway_plugin instanceof StripeInterface) {
          $method = PaymentMethod::retrieve($payment_method->getRemoteId());
          $customer_id = $this->getRemoteCustomerId($this->order->getCustomer(), $payment_gateway);
          $method->attach(['customer' => $customer_id]);
        }
      }
      else {
        /** @var \Drupal\commerce_payment\PaymentMethodStorageInterface $payment_method_storage */
        $payment_method_storage = $this->entityTypeManager->getStorage('commerce_payment_method');
        $payment_method = $payment_method_storage->load($selected_option->getPaymentMethodId());
      }

      /** @var \Drupal\commerce_payment\Entity\PaymentMethodInterface $payment_method */
      $this->order->set('payment_gateway', $payment_method->getPaymentGateway());
      $this->order->set('payment_method', $payment_method);
      // Copy the billing information to the order.
      $payment_method_profile = $payment_method->getBillingProfile();
      if ($payment_method_profile) {
        $billing_profile = $this->order->getBillingProfile();
        if (!$billing_profile) {
          $billing_profile = $this->entityTypeManager->getStorage('profile')->create([
            'type' => 'customer',
            'uid' => 0,
          ]);
        }
        $billing_profile->populateFromProfile($payment_method_profile);
        // The data field is not copied by default but needs to be.
        // For example, both profiles need to have an address_book_profile_id.
        $billing_profile->populateFromProfile($payment_method_profile, ['data']);
        $billing_profile->save();
        $this->order->setBillingProfile($billing_profile);
      }
    }
    elseif ($payment_gateway_plugin instanceof SupportsStoredPaymentMethodsInterface) {
      if (!empty($selected_option->getPaymentMethodTypeId())) {
        /** @var \Drupal\commerce\Plugin\Commerce\InlineForm\EntityInlineFormInterface $inline_form */
        $inline_form = $form['add_payment_method']['#inline_form'];
        // The payment method was just created.
        $payment_method = $inline_form->getEntity();
      }
      else {
        /** @var \Drupal\commerce_payment\PaymentMethodStorageInterface $payment_method_storage */
        $payment_method_storage = $this->entityTypeManager->getStorage('commerce_payment_method');
        $payment_method = $payment_method_storage->load($selected_option->getPaymentMethodId());
      }

      /** @var \Drupal\commerce_payment\Entity\PaymentMethodInterface $payment_method */
      $this->order->set('payment_gateway', $payment_method->getPaymentGateway());
      $this->order->set('payment_method', $payment_method);
      $this->order->setBillingProfile($payment_method->getBillingProfile());
    }
    else {
      $this->order->set('payment_gateway', $payment_gateway);
      $this->order->set('payment_method', NULL);
      $this->order->setBillingProfile($billing_profile);
    }

    $this->order->save();
    $form_state->setRedirect('contacts_jobs_commerce.contacts_job.payment_process', [
      'contacts_job' => $this->job->id(),
      'workflow' => $this->flowManager->getActiveWorkflow(),
    ]);
  }

  /**
   * Get the job this form is form.
   *
   * @return \Drupal\contacts_jobs\Entity\JobInterface
   *   The job entity.
   */
  public function getJob(): JobInterface {
    return $this->job;
  }

  /**
   * Get the order for the job.
   *
   * @param \Drupal\contacts_jobs\Entity\JobInterface $job
   *   The job.
   *
   * @return \Drupal\commerce_order\Entity\OrderInterface|null
   *   The order.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function getOrderForJob(JobInterface $job): ?OrderInterface {
    if ($this->order) {
      return $this->order;
    }

    $storage = $this->entityTypeManager
      ->getStorage('commerce_order');
    $orders = $storage
      ->loadByProperties([
        'type' => 'contacts_job',
        'contacts_job' => $job->id(),
        'state' => 'draft',
      ]);
    /** @var \Drupal\commerce_order\Entity\OrderInterface|false $this->order */
    $this->order = reset($orders);

    // Trigger the product variation event to determine what to use.
    $event = new JobProductVariationEvent(
      $job,
      $this->flowManager->getActiveWorkflow(),
      $this->entityTypeManager->getStorage('commerce_product')
    );
    $this->eventDispatcher->dispatch($event, $event::NAME);;
    $variation = $event->getProductVariation();
    // Don't create the order if there isn't a variation.
    if (!$variation) {
      return NULL;
    }

    if (!$this->order) {
      $this->order = $storage->create([
        'type' => 'contacts_job',
        'store_id' => $this->getStoreId(),
        'contacts_job' => $job->id(),
        'state' => 'draft',
        'uid' => $job->get('organisation')->target_id,
      ]);
      $this->order->save();

      /** @var \Drupal\commerce_order\Entity\OrderItemInterface $order_item */
      $order_item = $this->entityTypeManager
        ->getStorage('commerce_order_item')
        ->create([
          'type' => $variation->getOrderItemTypeId(),
          'purchased_entity' => $variation->id(),
          'quantity' => 1,
          'order_id' => $this->order->id(),
        ]);
      $order_item->setTitle($variation->getOrderItemTitle());
      if ($price = $variation->getPrice()) {
        $order_item->setUnitPrice($price);
      }
      $order_item->save();
      $this->order->addItem($order_item);
      $this->order->save();
    }
    else {
      $order_item = $this->order->get('order_items')->get(0)->entity;
      if ($order_item->getPurchasedEntityId() != $variation->id()) {
        $order_item->set('purchased_entity', $variation->id());
        if ($price = $variation->getPrice()) {
          $order_item->setUnitPrice($price);
        }
        $order_item->save();
        $this->order->recalculateTotalPrice()->save();
      }
    }

    // Ensure the current user is set correctly as it could have been created
    // and abandoned by another user.
    $this->order->set('cj_placed_by', $this->currentUser->id());

    return $this->order;
  }

  /**
   * Helper to check if the order balance is positive.
   *
   * @return bool
   *   Whether the order balance is positive.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function isBalancePositive(): bool {
    if (!$this->order) {
      $this->getOrderForJob($this->job);
    }

    return $this->order->getBalance()->isPositive();
  }

  /**
   * Get the store ID for the job order.
   *
   * @return int|null
   *   The store ID, if there is one.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  protected function getStoreId(): ?int {
    // Check our config.
    if ($store_id = $this->config->get('store_id')) {
      return $store_id;
    }

    // Get the default.
    /** @var \Drupal\commerce_store\StoreStorageInterface $store_storage */
    $store_storage = $this->entityTypeManager->getStorage('commerce_store');
    if ($store = $store_storage->loadDefault()) {
      return $store->id();
    }

    return NULL;
  }

  /**
   * Gets the remote customer ID for the given user.
   *
   * The remote customer ID is specific to a payment gateway instance
   * in the configured mode. This allows the gateway to skip test customers
   * after the gateway has been switched to live mode.
   *
   * @param \Drupal\user\UserInterface $account
   *   The user account.
   * @param \Drupal\commerce_payment\Entity\PaymentGatewayInterface $gateway
   *   The gateway entity.
   *
   * @return string
   *   The remote customer ID, or NULL if none found.
   */
  protected function getRemoteCustomerId(UserInterface $account, PaymentGatewayInterface $gateway) {
    $gateway_plugin = $gateway->getPlugin();
    $remote_id = NULL;

    if (!$account->isAnonymous()) {
      $provider = $gateway->id() . '|' . $gateway_plugin->getMode();
      /** @var \Drupal\commerce\Plugin\Field\FieldType\RemoteIdFieldItemListInterface $remote_ids */
      $remote_ids = $account->get('commerce_remote_id');
      $remote_id = $remote_ids->getByProvider($provider);
      // Gateways used to key customer IDs by module name, migrate that data.
      if (!$remote_id) {
        $remote_id = $remote_ids->getByProvider($gateway_plugin->getPluginDefinition()['provider']);
        if ($remote_id) {
          $remote_ids->setByProvider($gateway_plugin->getPluginDefinition()['provider'], NULL);
          $remote_ids->setByProvider($provider, $remote_id);
          $account->save();
        }
        // If we haven't got a remote ID, create a customer.
        elseif ($gateway_plugin instanceof StripeInterface) {
          $email = $account->getEmail();
          $customer = Customer::create([
            'email' => $email,
            'description' => $account->label(),
          ]);
          $remote_id = $customer->id;
          $account->get('commerce_remote_id')->setByProvider($gateway->id() . '|' . $gateway_plugin->getMode(), $remote_id);
          $account->save();
        }
      }
    }

    return $remote_id;
  }

}
