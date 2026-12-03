<?php

namespace Radarsofthouse\Reepay\Controller\Webhooks;

class Index extends \Magento\Framework\App\Action\Action
{
    const MAX_WEBHOOK_AGE = 259200;
    const MAX_WEBHOOK_CLOCK_SKEW = 300;

    /**
     * @var \Magento\Framework\View\Result\PageFactory
     */
    protected $resultPageFactory;

    /**
     * @var \Radarsofthouse\Reepay\Helper\Logger
     */
    protected $logger;

    /**
     * @var \Radarsofthouse\Reepay\Helper\Invoice
     */
    protected $invoiceHelper;

    /**
     * @var \Magento\Sales\Model\Order
     */
    protected $order;

    /**
     * @var \Magento\Sales\Model\Service\OrderService
     */
    protected $orderService;

    /**
     * @var \Magento\Sales\Api\Data\OrderInterface
     */
    protected $orderInterface;

    /**
     * @var \Magento\Framework\DB\TransactionFactory
     */
    protected $transactionFactory;

    /**
     * @var \Magento\Sales\Model\Service\InvoiceService
     */
    protected $invoiceService;

    /**
     * @var \Radarsofthouse\Reepay\Helper\Data
     */
    protected $reepayHelper;

    /**
     * @var \Magento\Sales\Model\Order\Invoice
     */
    protected $invoice;

    /**
     * @var \Magento\Sales\Model\Order\CreditmemoFactory
     */
    protected $creditmemoFactory;

    /**
     * @var \Magento\Sales\Model\Service\CreditmemoService
     */
    protected $creditmemoService;

    /**
     * @var \Magento\Framework\Controller\Result\JsonFactory
     */
    protected $resultJsonFactory;

    /**
     * @var \Magento\Sales\Api\Data\TransactionSearchResultInterfaceFactory
     */
    protected $transactionSearchResultInterfaceFactory;

    /**
     * @var \Radarsofthouse\Reepay\Model\Status
     */
    protected $reepayStatus;

    /**
     * @var \Radarsofthouse\Reepay\Helper\Charge
     */
    protected $reepayCharge;

    /**
     * @var \Radarsofthouse\Reepay\Helper\SurchargeFee
     */
    protected $reepaySurchargeFee;

    /**
     * @var \Radarsofthouse\Reepay\Helper\Email
     */
    protected $reepayEmail;

    /**
     * @var \Radarsofthouse\Reepay\Helper\Event
     */
    protected $reepayEvent;

    /**
     * @var \Magento\Framework\Registry
     */
    protected $registry;

    /**
     * @var \Magento\Payment\Helper\Data
     */
    protected $paymentHelper;

    /**
     * @var \Radarsofthouse\Reepay\Api\SessionRepositoryInterface
     */
    protected $sessionRepository;

    /**
     * @var \Radarsofthouse\Reepay\Model\ResourceModel\Webhook
     */
    protected $webhookResource;

    /**
     * @var \Radarsofthouse\Reepay\Helper\Customer
     */
    protected $reepayCustomerHelper;

    /**
     * @var array
     */
    protected $webhookSecretResolution = [];

    /**
     * Index constructor
     *
     * @param \Magento\Framework\App\Action\Context $context
     * @param \Magento\Framework\View\Result\PageFactory $resultPageFactory
     * @param \Radarsofthouse\Reepay\Helper\Logger $logger
     * @param \Radarsofthouse\Reepay\Helper\Invoice $invoiceHelper
     * @param \Magento\Sales\Model\Order $order
     * @param \Magento\Sales\Model\Service\OrderService $orderService
     * @param \Magento\Sales\Api\Data\OrderInterface $orderInterface
     * @param \Magento\Framework\DB\TransactionFactory $transactionFactory
     * @param \Magento\Sales\Model\Service\InvoiceService $invoiceService
     * @param \Radarsofthouse\Reepay\Helper\Data $reepayHelper
     * @param \Magento\Sales\Model\Order\CreditmemoFactory $creditmemoFactory
     * @param \Magento\Sales\Model\Order\Invoice $invoice
     * @param \Magento\Sales\Model\Service\CreditmemoService $creditmemoService
     * @param \Magento\Framework\Controller\Result\JsonFactory $resultJsonFactory
     * @param \Magento\Sales\Api\Data\TransactionSearchResultInterfaceFactory $transactionSearchResultInterfaceFactory
     * @param \Radarsofthouse\Reepay\Model\Status $reepayStatus
     * @param \Radarsofthouse\Reepay\Helper\Charge $reepayCharge
     * @param \Radarsofthouse\Reepay\Helper\SurchargeFee $reepaySurchargeFee
     * @param \Radarsofthouse\Reepay\Helper\Email $reepayEmail
     * @param \Radarsofthouse\Reepay\Helper\Event $reepayEvent
     * @param \Magento\Framework\Registry $registry
     * @param \Magento\Payment\Helper\Data $paymentHelper
     * @param \Radarsofthouse\Reepay\Api\SessionRepositoryInterface $sessionRepository
     * @param \Radarsofthouse\Reepay\Model\ResourceModel\Webhook $webhookResource
     * @param \Radarsofthouse\Reepay\Helper\Customer $reepayCustomerHelper
     */
    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        \Magento\Framework\View\Result\PageFactory $resultPageFactory,
        \Radarsofthouse\Reepay\Helper\Logger $logger,
        \Radarsofthouse\Reepay\Helper\Invoice $invoiceHelper,
        \Magento\Sales\Model\Order $order,
        \Magento\Sales\Model\Service\OrderService $orderService,
        \Magento\Sales\Api\Data\OrderInterface $orderInterface,
        \Magento\Framework\DB\TransactionFactory $transactionFactory,
        \Magento\Sales\Model\Service\InvoiceService $invoiceService,
        \Radarsofthouse\Reepay\Helper\Data $reepayHelper,
        \Magento\Sales\Model\Order\CreditmemoFactory $creditmemoFactory,
        \Magento\Sales\Model\Order\Invoice $invoice,
        \Magento\Sales\Model\Service\CreditmemoService $creditmemoService,
        \Magento\Framework\Controller\Result\JsonFactory $resultJsonFactory,
        \Magento\Sales\Api\Data\TransactionSearchResultInterfaceFactory $transactionSearchResultInterfaceFactory,
        \Radarsofthouse\Reepay\Model\Status $reepayStatus,
        \Radarsofthouse\Reepay\Helper\Charge $reepayCharge,
        \Radarsofthouse\Reepay\Helper\SurchargeFee $reepaySurchargeFee,
        \Radarsofthouse\Reepay\Helper\Email $reepayEmail,
        \Radarsofthouse\Reepay\Helper\Event $reepayEvent,
        \Magento\Framework\Registry $registry,
        \Magento\Payment\Helper\Data $paymentHelper,
        \Radarsofthouse\Reepay\Api\SessionRepositoryInterface $sessionRepository,
        \Radarsofthouse\Reepay\Model\ResourceModel\Webhook $webhookResource,
        \Radarsofthouse\Reepay\Helper\Customer $reepayCustomerHelper
    ) {
        $this->resultPageFactory = $resultPageFactory;
        $this->logger = $logger;
        $this->invoiceHelper = $invoiceHelper;
        $this->order = $order;
        $this->orderService = $orderService;
        $this->orderInterface = $orderInterface;
        $this->transactionFactory = $transactionFactory;
        $this->invoiceService = $invoiceService;
        $this->reepayHelper = $reepayHelper;
        $this->invoice = $invoice;
        $this->creditmemoFactory = $creditmemoFactory;
        $this->creditmemoService = $creditmemoService;
        $this->resultJsonFactory = $resultJsonFactory;
        $this->transactionSearchResultInterfaceFactory = $transactionSearchResultInterfaceFactory;
        $this->reepayStatus = $reepayStatus;
        $this->reepayCharge = $reepayCharge;
        $this->reepaySurchargeFee = $reepaySurchargeFee;
        $this->reepayEmail = $reepayEmail;
        $this->reepayEvent = $reepayEvent;
        $this->registry = $registry;
        $this->paymentHelper = $paymentHelper;
        $this->sessionRepository = $sessionRepository;
        $this->webhookResource = $webhookResource;
        $this->reepayCustomerHelper = $reepayCustomerHelper;
        parent::__construct($context);

        // CsrfAwareAction Magento2.3 compatibility
        if (interface_exists("\Magento\Framework\App\CsrfAwareActionInterface")) {
            $request = $this->getRequest();

            if ($request->isPost() && empty($request->getParam('form_key'))) {
                $formKey = $this->_objectManager->get(\Magento\Framework\Data\Form\FormKey::class);
                $request->setParam('form_key', $formKey->getFormKey());
            }
        }
    }

    /**
     * Execute
     *
     * @return \Magento\Framework\App\ResponseInterface|\Magento\Framework\Controller\ResultInterface
     * @throws \Exception
     */
    public function execute()
    {
        if (!$this->getRequest()->isPost()) {
            return $this->createWebhookResponse(405, 'Webhook endpoint accepts POST requests only.');
        }

        $request = $this->getRequest()->getContent();
        $receiveData = json_decode($request, true);
        if (!is_array($receiveData)) {
            return $this->createWebhookResponse(400, 'Invalid webhook request.');
        }

        $validation = $this->validateWebhook($receiveData);
        if (!$validation['valid']) {
            return $this->createWebhookResponse($validation['status'], $validation['message']);
        }

        try {
            $claimStatus = $this->webhookResource->claim(
                $validation['webhook_id'],
                $validation['event_id'],
                $validation['event_type']
            );
        } catch (\Exception $e) {
            $this->logger->addError('Unable to record webhook idempotency state.', [
                'webhook_id' => $validation['webhook_id'],
                'error' => $e->getMessage(),
            ]);

            return $this->createWebhookResponse(503, 'Webhook is temporarily unavailable.');
        }

        if ($claimStatus === \Radarsofthouse\Reepay\Model\ResourceModel\Webhook::CLAIM_PROCESSED) {
            return $this->createWebhookResponse(200, 'Webhook has already been processed.');
        }

        if ($claimStatus !== \Radarsofthouse\Reepay\Model\ResourceModel\Webhook::CLAIM_NEW) {
            return $this->createWebhookResponse(503, 'Webhook is already being processed.');
        }

        $this->logger->addDebug(__METHOD__, [
            'webhook_id' => $validation['webhook_id'],
            'event_id' => $validation['event_id'],
            'event_type' => $validation['event_type'],
            'invoice' => isset($receiveData['invoice']) && is_scalar($receiveData['invoice'])
                ? (string)$receiveData['invoice']
                : null,
        ]);

        try {
            if (!array_key_exists('event_type', $receiveData)) {
                throw new \Exception('This request event_type not found.', 404);
            }
            switch ($receiveData['event_type']) {
                case 'invoice_refund':
                    if (array_key_exists('subscription', $receiveData)) {
                        $response['status'] = 200;
                        $response['message'] = 'This request is not charge invoice.';
                    } else {
                        sleep(5);
                        $response = $this->refund($receiveData);
                    }
                    $log['response'] = $response;

                    $this->logger->addDebug('Refund response', $log);

                    break;
                case 'invoice_settled':
                    if (array_key_exists('subscription', $receiveData)) {
                        $response['status'] = 200;
                        $response['message'] = 'This request is not charge invoice.';
                    } else {
                        sleep(5);
                        $response = $this->settled($receiveData);
                    }
                    $log['response'] = $response;

                    $this->logger->addDebug('Settled response', $log);

                    break;
                case 'invoice_cancelled':
                    if (array_key_exists('subscription', $receiveData)) {
                        $response['status'] = 200;
                        $response['message'] = 'This request is not charge invoice.';
                    } else {
                        sleep(5);
                        $response = $this->cancel($receiveData);
                    }
                    $log['response'] = $response;

                    $this->logger->addDebug('Cancel response', $log);

                    break;
                case 'invoice_authorized':
                    if (array_key_exists('subscription', $receiveData)) {
                        $response['status'] = 200;
                        $response['message'] = 'This request is not charge invoice.';
                    } else {
                        $response = $this->authorize($receiveData);
                    }
                    $log['response'] = $response;

                    $this->logger->addDebug('Authorized response', $log);

                    break;
                default:
                    $response['status'] = 200;
                    $response['message'] = 'The ' . $receiveData['event_type'] . ' event has been ignored by Magento.';
                    $log['response'] = $response;
                    $this->logger->addDebug('default', $log);

                    break;
            }

            if ((int)$response['status'] >= 200 && (int)$response['status'] < 300) {
                try {
                    if (!$this->webhookResource->markProcessed($validation['webhook_id'])) {
                        $this->releaseWebhook($validation['webhook_id']);
                        return $this->createWebhookResponse(503, 'Webhook state could not be recorded.');
                    }
                } catch (\Exception $e) {
                    $this->releaseWebhook($validation['webhook_id']);
                    $this->logger->addError('Unable to mark webhook as processed.', [
                        'webhook_id' => $validation['webhook_id'],
                        'error' => $e->getMessage(),
                    ]);

                    return $this->createWebhookResponse(503, 'Webhook state could not be recorded.');
                }
            } else {
                $this->releaseWebhook($validation['webhook_id']);
            }

            $response['message'] = 'Magento : ' . $response['message'];
            $result = $this->resultJsonFactory->create();
            $result->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0', true);
            $result->setHttpResponseCode($response['status']);
            $result->setData($response);

            return  $result;
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            $this->releaseWebhook($validation['webhook_id']);
            $log['response_error'] = [
                'error_code' => $e->getCode(),
                'message' => $e->getMessage(),
                'trace' => $e->getTrace(),
            ];
            $this->logger->addError(__METHOD__, $log);

            throw new \Exception($e->getMessage(), (!empty($e->getCode()) ? (int)$e->getCode() : 500));
        } catch (\Exception $e) {
            $this->releaseWebhook($validation['webhook_id']);
            $log['response_error'] = [
                'error_code' => $e->getCode(),
                'message' => $e->getMessage(),
                'trace' => $e->getTrace(),
            ];
            $this->logger->addError(__METHOD__, $log);

            throw new \Exception($e->getMessage(), (!empty($e->getCode()) ? (int)$e->getCode() : 500));
        }
    }

    /**
     * Validate the Frisbii webhook signature and timestamp.
     *
     * @param array $data
     * @return array
     */
    private function validateWebhook(array $data)
    {
        $webhookId = isset($data['id']) && is_scalar($data['id']) ? (string)$data['id'] : '';
        $eventId = isset($data['event_id']) && is_scalar($data['event_id']) ? (string)$data['event_id'] : '';
        $eventType = isset($data['event_type']) && is_scalar($data['event_type'])
            ? (string)$data['event_type']
            : '';
        $timestamp = isset($data['timestamp']) && is_scalar($data['timestamp'])
            ? (string)$data['timestamp']
            : '';
        $signature = isset($data['signature']) && is_scalar($data['signature'])
            ? (string)$data['signature']
            : '';
        // Request values are shortened before they are logged
        $logWebhookId = substr($webhookId, 0, 64);
        $logEventType = substr($eventType, 0, 64);
        $logTimestamp = substr($timestamp, 0, 64);

        if (
            trim($webhookId) === '' ||
            trim($eventId) === '' ||
            trim($eventType) === '' ||
            trim($timestamp) === '' ||
            !preg_match('/\A[a-f0-9]{64}\z/i', $signature)
        ) {
            $this->logger->addError('Rejected webhook with missing or malformed authentication fields.', [
                'webhook_id_present' => trim($webhookId) !== '',
                'event_id_present' => trim($eventId) !== '',
                'event_type_present' => trim($eventType) !== '',
                'timestamp_present' => trim($timestamp) !== '',
                'signature_length' => strlen($signature),
            ]);

            return [
                'valid' => false,
                'status' => 401,
                'message' => 'Invalid webhook request.',
            ];
        }

        try {
            $timestampValue = (new \DateTimeImmutable($timestamp))->getTimestamp();
        } catch (\Exception $e) {
            $this->logger->addError('Rejected webhook with invalid timestamp format.', [
                'webhook_id' => $logWebhookId,
                'timestamp' => $logTimestamp,
            ]);

            return [
                'valid' => false,
                'status' => 401,
                'message' => 'Invalid webhook request.',
            ];
        }

        $now = time();
        if (
            $timestampValue > $now + self::MAX_WEBHOOK_CLOCK_SKEW ||
            $timestampValue < $now - self::MAX_WEBHOOK_AGE - self::MAX_WEBHOOK_CLOCK_SKEW
        ) {
            $this->logger->addError('Rejected stale or future webhook.', [
                'webhook_id' => $logWebhookId,
                'timestamp' => $logTimestamp,
                'timestamp_epoch' => $timestampValue,
                'server_time_epoch' => $now,
                'age_seconds' => $now - $timestampValue,
                'max_age_seconds' => self::MAX_WEBHOOK_AGE,
                'clock_skew_seconds' => self::MAX_WEBHOOK_CLOCK_SKEW,
            ]);

            return [
                'valid' => false,
                'status' => 401,
                'message' => 'Invalid webhook request.',
            ];
        }

        $secret = $this->getWebhookSecretForPayload($data);
        if ($secret === '') {
            $this->logger->addError(
                'Webhook secret is not configured.',
                array_merge(['webhook_id' => $logWebhookId, 'event_type' => $logEventType], $this->webhookSecretResolution)
            );

            return [
                'valid' => false,
                'status' => 503,
                'message' => 'Webhook authentication is not configured.',
            ];
        }

        $expectedSignature = hash_hmac('sha256', $timestamp . $webhookId, $secret);
        if (!hash_equals($expectedSignature, strtolower($signature))) {
            $this->logger->addError(
                'Rejected webhook with invalid signature.',
                array_merge([
                    'webhook_id' => $logWebhookId,
                    'event_type' => $logEventType,
                ], $this->webhookSecretResolution)
            );

            return [
                'valid' => false,
                'status' => 401,
                'message' => 'Invalid webhook request.',
            ];
        }

        return [
            'valid' => true,
            'webhook_id' => $webhookId,
            'event_id' => $eventId,
            'event_type' => $eventType,
        ];
    }

    /**
     * Resolve the secret for the store that owns the invoice when possible.
     *
     * @param array $data
     * @return string
     */
    private function getWebhookSecretForPayload(array $data)
    {
        $storeId = null;
        $invoice = isset($data['invoice']) && is_scalar($data['invoice'])
            ? (string)$data['invoice']
            : '';
        $orderFound = false;

        if ($invoice !== '') {
            $order = $this->orderInterface->loadByIncrementId($invoice);
            if ($order->getId()) {
                $orderFound = true;
                $storeId = $order->getStoreId();
            }
        }

        $apiKeyType = $this->reepayHelper->getConfig('api_key_type', $storeId);
        $secretField = (int)$apiKeyType === 1 ? 'webhook_secret' : 'webhook_secret_test';
        $secret = $this->reepayHelper->getWebhookSecret($storeId);
        $this->webhookSecretResolution = [
            'invoice' => $invoice !== '' ? substr($invoice, 0, 64) : null,
            'order_found' => $orderFound,
            'store_id' => $storeId,
            'scope' => $storeId === null ? 'current_store_fallback' : 'order_store',
            'api_key_type' => (string)$apiKeyType,
            'secret_field' => $secretField,
            'secret_configured' => $secret !== '',
        ];

        return $secret;
    }

    /**
     * Create a JSON response for webhook authentication and idempotency failures.
     *
     * @param int $status
     * @param string $message
     * @return \Magento\Framework\Controller\ResultInterface
     */
    private function createWebhookResponse($status, $message)
    {
        $result = $this->resultJsonFactory->create();
        $result->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0', true);
        $result->setHttpResponseCode((int)$status);
        $result->setData([
            'status' => (int)$status,
            'message' => $message,
        ]);

        return $result;
    }

    /**
     * Release the processing lease without masking the original webhook error.
     *
     * @param string $webhookId
     * @return void
     */
    private function releaseWebhook($webhookId)
    {
        try {
            $this->webhookResource->release($webhookId);
        } catch (\Exception $e) {
            $this->logger->addError('Unable to release webhook processing state.', [
                'webhook_id' => $webhookId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Capture from Reepay
     *
     * @param array $data
     * @return array
     * @throws \Magento\Framework\Exception\PaymentException
     */
    protected function settled($data)
    {
        if (
            !\Radarsofthouse\Reepay\Helper\Invoice::isValidIdentifier($data['invoice'] ?? null) ||
            !\Radarsofthouse\Reepay\Helper\Invoice::isValidIdentifier($data['transaction'] ?? null)
        ) {
            $this->logger->addError('settled webhook : invalid invoice or transaction value');

            return [
                'status' => 400,
                'message' => 'Invalid invoice or transaction value.',
            ];
        }
        $order_id = $data['invoice'];
        $this->logger->addDebug(__METHOD__, [$order_id]);
        $order = $this->orderInterface->loadByIncrementId($order_id);
        if (!$order->getId()) {
            $this->logger->addError('The order #' . $order_id . ' no longer exists.');

            return [
                'status' => 200,
                'message' => 'Order #' . $order_id . ' does not exist in Magento. It may have been created from another system.'
            ];
        }
        $apiKey = $this->reepayHelper->getApiKey($order->getStoreId());
        $metadata = $this->invoiceHelper->getMetadata($apiKey, $order_id);
        if (isset($metadata['magento']['module']) && $metadata['magento']['module'] === 'subscription') {
            return [
                'status' => 200,
                'message' => "This order not created from checkout module.",
            ];
        }

        try {
            $apiKey = $this->reepayHelper->getApiKey($order->getStoreId());
            $reepayTransactionData = $this->invoiceHelper->getTransaction($apiKey, $order_id, $data['transaction']);

            $this->processAgeVerification($apiKey, $order);

            $chargeRes = $this->reepayCharge->get(
                $apiKey,
                $order_id
            );

            $updatePaymentMethod = $this->reepayHelper->getConfig('update_order_payment_method', $order->getStoreId());
            if ($updatePaymentMethod && $order->getPayment() && $order->getPayment()->getMethod() == 'reepay_payment') {
                $sourceTypeAndPaymentMethodMapping = \Radarsofthouse\Reepay\Helper\Data::REEPAY_SOURCE_TYPE_AND_PAYMENT_METHOD_MAPPING;
                if (isset($chargeRes['source']['type'])) {
                    $sourceType = $chargeRes['source']['type'];
                    if (isset($sourceTypeAndPaymentMethodMapping[$sourceType])) {
                        $newMethod = $sourceTypeAndPaymentMethodMapping[$sourceType];
                        $currentMethod = $order->getPayment()->getMethod();

                        if ($currentMethod !== $newMethod) {
                            // save new payment method to order
                            $order->getPayment()->setMethod($newMethod);
                            $methodInstance = $this->paymentHelper->getMethodInstance($newMethod);
                            $methodTitle = $methodInstance ? $methodInstance->getConfigData('title', $order->getStoreId()) : null;
                            $order->getPayment()->setAdditionalInformation('method_title', $methodTitle);
                            $order->save();

                            // Add order history comment
                            $comment = sprintf(
                                'Payment method updated from "%s" to "%s" (%s) by Frisbii webhook.',
                                $currentMethod,
                                $newMethod,
                                $methodTitle ?? 'N/A'
                            );
                            $order->addStatusHistoryComment($comment)
                                ->setIsCustomerNotified(false)
                                ->save();
                        }
                    }
                }
            }

            if (
                !empty($reepayTransactionData['id']) &&
                $reepayTransactionData['type'] == "settle" &&
                (!isset($chargeRes['state']) || !in_array($chargeRes['state'], ['settled', 'authorized'], true))
            ) {
                // the charge must exist and be authorized or settled
                $this->logger->addError('settled webhook : unexpected charge state for order #' . $order_id);

                return [
                    'status' => 500,
                    'message' => 'Unexpected charge state for order #' . $order_id,
                ];
            }

            // Also link here: with auto capture the authorized webhook may not be the one that creates the link
            $this->linkMagentoCustomerFromCharge($order, $chargeRes);

            if (!empty($reepayTransactionData['id']) && $reepayTransactionData['type'] == "settle") {
                // Check the currency and the settled amount against the order.
                // "<=" (not "==") on purpose: partial capture is supported, so a settle transaction
                // may be lower than the order total.
                // The limit includes the surcharge fee, which may not be added to the order yet.
                $orderTotalMinor = max(
                    (int) round($order->getGrandTotal() * 100),
                    $this->getExpectedAmounts($order, $chargeRes)['with_fee']
                );
                $chargeCurrency = $chargeRes['currency'] ?? null;
                $settleAmount = $reepayTransactionData['amount'] ?? null;
                if (
                    ($chargeCurrency !== null && $chargeCurrency !== $order->getOrderCurrencyCode()) ||
                    ($settleAmount !== null && $settleAmount > $orderTotalMinor)
                ) {
                    $this->logger->addError('settled webhook : currency or amount mismatch for order #' . $order_id);

                    return [
                        'status' => 500,
                        'message' => 'Currency or amount mismatch for order #' . $order_id,
                    ];
                }

                // check the transaction has been created
                $transactions = $this->transactionSearchResultInterfaceFactory->create()->addOrderIdFilter($order->getId());
                $hasTxn = false;
                $authorizationTxnId = null;
                foreach ($transactions->getItems() as $transaction) {
                    if ($transaction->getTxnId() == $reepayTransactionData['id']) {
                        $hasTxn = true;
                    }
                    if ($transaction->getTxnType() == \Magento\Sales\Model\Order\Payment\Transaction::TYPE_AUTH) {
                        $authorizationTxnId = $transaction->getTxnId();
                    }
                }

                $reepayMethod = isset($chargeRes['source']['type']) ? $chargeRes['source']['type'] : '';

                $_invoiceType = "";
                $_createInvoice = false;
                $paymentMethod = $order->getPayment()->getMethodInstance()->getCode();
                if (
                    $this->reepayHelper->getConfig('auto_capture', $order->getStoreId()) ||
                    $this->reepayHelper->isReepayMethodAutoCapture($paymentMethod, $reepayMethod) ||
                    ($this->reepayHelper->isReepayPaymentMethod($paymentMethod) && $order->getPayment()->getMethodInstance()->isAutoCapture())
                ) {
                    $_invoiceType = 'auto_capture';
                    $_createInvoice = true;
                }

                // Auto capture without a prior authorization must settle the full amount.
                if (
                    $_invoiceType === 'auto_capture' &&
                    $authorizationTxnId === null &&
                    !$this->isAcceptedAmount($order, $chargeRes, $settleAmount)
                ) {
                    return [
                        'status' => 500,
                        'message' => 'Amount mismatch for order #' . $order_id,
                    ];
                }

                if (
                    !$_createInvoice &&
                    $this->reepayHelper->getConfig('auto_create_invoice', $order->getStoreId())
                ) {
                    if (
                        isset($chargeRes['state']) &&
                        $chargeRes['state'] == "settled" &&
                        $chargeRes['amount'] == ($order->getGrandTotal() * 100)
                    ) {
                        $_invoiceType = 'settled_in_reepay';
                        $_createInvoice = true;
                    }
                }

                $this->registry->register('is_reepay_settled_webhook', 1);

                if ($hasTxn) {
                    if ($_createInvoice && $order->canInvoice()) {
                        $invoice = $this->invoiceService->prepareInvoice($order);
                        $invoice->setRequestedCaptureCase(\Magento\Sales\Model\Order\Invoice::CAPTURE_ONLINE);
                        $invoice->register();
                        $invoice->getOrder()->setCustomerNoteNotify(false);
                        $invoice->getOrder()->setIsInProcess(true);
                        $invoice->setState(\Magento\Sales\Model\Order\Invoice::STATE_PAID);
                        $transactionSave = $this->transactionFactory->create()->addObject($invoice)->addObject($invoice->getOrder());
                        $transactionSave->save();

                        $this->logger->addDebug("#1 : Automatic create invoice for the order #" . $order_id . " : Invoice type => " . $_invoiceType);
                    }

                    $this->logger->addDebug("Magento have created the transaction '" . $reepayTransactionData['id'] . "' already.");

                    return [
                        'status' => 200,
                        'message' => "Magento have created the transaction '" . $reepayTransactionData['id'] . "' already.",
                    ];
                }

                $transactionID = $this->reepayHelper->addCaptureTransactionToOrder($order, $reepayTransactionData, $chargeRes, $authorizationTxnId);
                if ($transactionID) {
                    $this->reepayHelper->setReepayPaymentState($order->getPayment(), 'settled');
                    $order->save();

                    $this->surchargeFee($order_id, $chargeRes);

                    if ($_createInvoice && $order->canInvoice()) {
                        $invoice = $this->invoiceService->prepareInvoice($order);
                        $invoice->setRequestedCaptureCase(\Magento\Sales\Model\Order\Invoice::CAPTURE_ONLINE);
                        $invoice->register();
                        $invoice->getOrder()->setCustomerNoteNotify(false);
                        $invoice->getOrder()->setIsInProcess(true);
                        $invoice->setState(\Magento\Sales\Model\Order\Invoice::STATE_PAID);
                        $transactionSave = $this->transactionFactory->create()->addObject($invoice)->addObject($invoice->getOrder());
                        $transactionSave->save();

                        $this->logger->addDebug("#2 : Automatic create invoice for the order #" . $order_id . " : Invoice type => " . $_invoiceType);
                    }

                    $this->logger->addDebug('Settled order #' . $order_id . " , transaction ID : " . $transactionID);

                    return [
                        'status' => 200,
                        'message' => 'Settled order #' . $order_id . " , transaction ID : " . $transactionID,
                    ];
                } else {
                    $this->logger->addError('Cannot create capture transaction for order #' . $order_id . " , transaction : " . $reepayTransactionData['id']);

                    return [
                        'status' => 500,
                        'message' => 'Cannot create capture transaction for order #' . $order_id . " , transaction : " . $reepayTransactionData['id'],
                    ];
                }
            } else {
                $this->logger->addError('Cannot get transaction data from Frisbii : transaction ID = ' . $data['transaction']);

                return [
                    'status' => 500,
                    'message' => 'Cannot get transaction data from Frisbii : transaction ID = ' . $data['transaction']
                ];
            }
        } catch (\Exception $e) {
            $this->logger->addError('settled webhook exception : ' . $e->getMessage());

            return [
                'status' => 500,
                'message' => 'settled webhook exception : ' . $e->getMessage()
            ];
        }
    }

    /**
     * Refund from Reepay
     *
     * @param array $data
     * @return void | array error message
     */
    protected function refund($data)
    {
        if (
            !\Radarsofthouse\Reepay\Helper\Invoice::isValidIdentifier($data['invoice'] ?? null) ||
            !\Radarsofthouse\Reepay\Helper\Invoice::isValidIdentifier($data['transaction'] ?? null)
        ) {
            $this->logger->addError('refund webhook : invalid invoice or transaction value');

            return [
                'status' => 400,
                'message' => 'Invalid invoice or transaction value.',
            ];
        }
        $order_id = $data['invoice'];
        $this->logger->addDebug(__METHOD__, [$order_id]);
        $order = $this->orderInterface->loadByIncrementId($order_id);
        if (!$order->getId()) {
            $this->logger->addError('The order #' . $order_id . ' no longer exists.');

            return [
                'status' => 200,
                'message' => 'Order #' . $order_id . ' does not exist in Magento. It may have been created from another system.'
            ];
        }
        $apiKey = $this->reepayHelper->getApiKey($order->getStoreId());
        $metadata = $this->invoiceHelper->getMetadata($apiKey, $order_id);
        if (isset($metadata['magento']['module']) && $metadata['magento']['module'] === 'subscription') {
            return [
                'status' => 200,
                'message' => "This order not created from checkout module.",
            ];
        }

        try {
            $apiKey = $this->reepayHelper->getApiKey($order->getStoreId());
            $refundData = $this->invoiceHelper->getTransaction($apiKey, $order_id, $data['transaction']);

            if (!empty($refundData['id']) && $refundData['state'] == "refunded") {
                // Check the refund amount against the order total ("<=" because partial refund is supported)
                $refundAmount = $refundData['amount'] ?? null;
                $refundCurrency = $refundData['currency'] ?? null;
                if (
                    ($refundAmount !== null && $refundAmount > (int) round($order->getGrandTotal() * 100)) ||
                    ($refundCurrency !== null && $refundCurrency !== $order->getOrderCurrencyCode())
                ) {
                    $this->logger->addError('refund webhook : currency or amount mismatch for order #' . $order_id);

                    return [
                        'status' => 500,
                        'message' => 'Currency or amount mismatch for order #' . $order_id,
                    ];
                }

                // check the transaction has been created
                $transactions = $this->transactionSearchResultInterfaceFactory->create()->addOrderIdFilter($order->getId());
                $hasTxn = false;
                foreach ($transactions->getItems() as $transaction) {
                    if ($transaction->getTxnId() == $refundData['id']) {
                        $hasTxn = true;
                    }
                }

                if ($hasTxn) {
                    $this->logger->addDebug("Magento have created the transaction '" . $refundData['id'] . "' already.");
                    return [
                        'status' => 200,
                        'message' => "Magento have created the transaction '" . $refundData['id'] . "' already.",
                    ];
                }

                // create refund transaction
                $apiKey = $this->reepayHelper->getApiKey($order->getStoreId());
                $chargeRes = $this->reepayCharge->get(
                    $apiKey,
                    $order_id
                );

                //                $refundAmount = $this->reepayHelper->convertAmount($refundData['amount']);
                $transactionID = $this->reepayHelper->addRefundTransactionToOrder($order, $refundData, $chargeRes);

                if ($transactionID) {
                    $this->reepayHelper->setReepayPaymentState($order->getPayment(), 'refunded');
                    $order->save();

                    $this->logger->addDebug('Refunded order #' . $order_id . " , transaction ID : " . $transactionID);

                    return [
                        'status' => 200,
                        'message' => 'Refunded order #' . $order_id . " , transaction ID : " . $transactionID,
                    ];
                } else {
                    $this->logger->addError('Cannot create refund transaction for order #' . $order_id . " , transaction : " . $refundData['id']);

                    return [
                        'status' => 500,
                        'message' => 'Cannot create refund transaction for order #' . $order_id . " , transaction : " . $refundData['id'],
                    ];
                }
            } else {
                $this->logger->addError('Cannot get refund transaction data from Frisbii : transaction ID = ' . $data['transaction']);

                return [
                    'status' => 500,
                    'message' => 'Cannot get refund transaction data from Frisbii : transaction ID = ' . $data['transaction'],
                ];
            }
        } catch (\Exception $e) {
            $this->logger->addError('refund webhook exception : ' . $e->getMessage());

            return [
                'status' => 500,
                'message' => 'refund webhook exception : ' . $e->getMessage()
            ];
        }
    }

    /**
     * Cancel from Reepay
     *
     * @param array $data
     * @return array
     */
    protected function cancel($data)
    {
        if (!\Radarsofthouse\Reepay\Helper\Invoice::isValidIdentifier($data['invoice'] ?? null)) {
            $this->logger->addError('cancel webhook : invalid invoice value');

            return [
                'status' => 400,
                'message' => 'Invalid invoice value.',
            ];
        }
        $order_id = $data['invoice'];
        $this->logger->addDebug(__METHOD__, [$order_id]);
        $order = $this->orderInterface->loadByIncrementId($order_id);
        if (!$order->getId()) {
            $this->logger->addError('The order #' . $order_id . ' no longer exists.');

            return [
                'status' => 200,
                'message' => 'Order #' . $order_id . ' does not exist in Magento. It may have been created from another system.'
            ];
        }

        $apiKey = $this->reepayHelper->getApiKey($order->getStoreId());
        $metadata = $this->invoiceHelper->getMetadata($apiKey, $data['invoice']);
        if (isset($metadata['magento']['module']) && $metadata['magento']['module'] === 'subscription') {
            return [
                'status' => 200,
                'message' => "This order not created from checkout module.",
            ];
        }

        try {
            $payment = $order->getPayment();
            if (!$payment || !$this->reepayHelper->isReepayPaymentMethod($payment->getMethod())) {
                return [
                    'status' => 200,
                    'message' => 'Order #' . $order_id . ' does not use this payment method.'
                ];
            }

            $invoice = $this->invoiceHelper->get($apiKey, $order_id);
            if (!is_array($invoice) || !isset($invoice['state']) || $invoice['state'] !== 'cancelled') {
                $this->logger->addDebug('cancel webhook ignored, invoice state does not match', [$order_id]);

                return [
                    'status' => 200,
                    'message' => 'Order #' . $order_id . ' was not changed. Invoice state does not match.'
                ];
            }

            $this->processAgeVerification($apiKey, $order);

            if (!$order->canCancel()) {
                $this->logger->addError('Cannot cancel this order');

                if ($order->getState() == \Magento\Sales\Model\Order::STATE_CANCELED) {
                    return [
                        'status' => 200,
                        'message' => 'The order was cancelled in Magento'
                    ];
                }

                return [
                    'status' => 500,
                    'message' => 'Cannot cancel this order'
                ];
            }

            $order->cancel();
            $order->addStatusHistoryComment('Frisbii : order have been cancelled by the webhook');
            $order->save();

            $_payment = $order->getPayment();
            $this->reepayHelper->setReepayPaymentState($_payment, 'cancelled');
            $order->save();

            $this->logger->addDebug('cancelled order #' . $order_id);

            return [
                'status' => 200,
                'message' => 'cancelled order #' . $order_id
            ];
        } catch (\Exception $e) {
            $this->logger->addError('cancel webhook exception : ' . $e->getMessage());

            return [
                'status' => 500,
                'message' => 'cancel webhook exception : ' . $e->getMessage()
            ];
        }
    }

    /**
     * Create authorize transaction if have no the transaction
     *
     * @param array $data
     * @return array
     * @throws \Magento\Framework\Exception\PaymentException
     */
    protected function authorize($data)
    {
        if (!\Radarsofthouse\Reepay\Helper\Invoice::isValidIdentifier($data['invoice'] ?? null)) {
            $this->logger->addError('authorize webhook : invalid invoice value');

            return [
                'status' => 400,
                'message' => 'Invalid invoice value.',
            ];
        }
        $order_id = $data['invoice'];
        $this->logger->addDebug(__METHOD__, [$order_id]);
        $order = $this->orderInterface->loadByIncrementId($order_id);
        if (!$order->getId()) {
            $this->logger->addError('The order #' . $order_id . ' no longer exists.');

            return [
                'status' => 200,
                'message' => 'Order #' . $order_id . ' does not exist in Magento. It may have been created from another system.'
            ];
        }
        $apiKey = $this->reepayHelper->getApiKey($order->getStoreId());
        $metadata = $this->invoiceHelper->getMetadata($apiKey, $order_id);
        if (isset($metadata['magento']['module']) && $metadata['magento']['module'] === 'subscription') {
            return [
                'status' => 200,
                'message' => "This order not created from checkout module.",
            ];
        }

        try {
            // check if has reepay status row for the order, That means the order has been authorized
            $reepayStatus = $this->reepayStatus->load($order_id, 'order_id');
            if ($reepayStatus->getStatusId()) {
                $this->logger->addDebug('order #' . $order_id . ' has been authorized already');

                return [
                    'status' => 200,
                    'message' => 'order #' . $order_id . ' has been authorized already',
                ];
            }

            $apiKey = $this->reepayHelper->getApiKey($order->getStoreId());
            $chargeRes = $this->reepayCharge->get(
                $apiKey,
                $order_id
            );

            // Check the charge state before saving
            if (!is_array($chargeRes) || !isset($chargeRes['state']) || !in_array($chargeRes['state'], ['authorized', 'settled'], true)) {
                $this->logger->addError('authorize webhook : unexpected charge state for order #' . $order_id);

                return [
                    'status' => 500,
                    'message' => 'Unexpected charge state for order #' . $order_id,
                ];
            }
            // Check the charge currency against the order currency.
            if (isset($chargeRes['currency']) && $chargeRes['currency'] !== $order->getOrderCurrencyCode()) {
                $this->logger->addError('authorize webhook : currency mismatch for order #' . $order_id);

                return [
                    'status' => 500,
                    'message' => 'Currency mismatch for order #' . $order_id,
                ];
            }
            // Check the charge amount before saving. "amount" is used when there is no authorized amount.
            $chargeAmount = !empty($chargeRes['authorized_amount'])
                ? $chargeRes['authorized_amount']
                : ($chargeRes['amount'] ?? null);
            // The amount from Frisbii includes the surcharge fee.
            $expectedAmount = $this->getExpectedAmounts($order, $chargeRes)['with_fee'];
            if ($chargeAmount === null || (int)$chargeAmount !== $expectedAmount) {
                $this->logger->addError('authorize webhook : amount mismatch for order #' . $order_id, [
                    'amount' => $chargeAmount,
                    'expected' => $expectedAmount,
                ]);

                return [
                    'status' => 500,
                    'message' => 'Amount mismatch for order #' . $order_id,
                ];
            }

            $updatePaymentMethod = $this->reepayHelper->getConfig('update_order_payment_method', $order->getStoreId());
            if ($updatePaymentMethod && $order->getPayment() && $order->getPayment()->getMethod() == 'reepay_payment') {
                $sourceTypeAndPaymentMethodMapping = \Radarsofthouse\Reepay\Helper\Data::REEPAY_SOURCE_TYPE_AND_PAYMENT_METHOD_MAPPING;
                if (isset($chargeRes['source']['type'])) {
                    $sourceType = $chargeRes['source']['type'];
                    if (isset($sourceTypeAndPaymentMethodMapping[$sourceType])) {
                        $newMethod = $sourceTypeAndPaymentMethodMapping[$sourceType];
                        $currentMethod = $order->getPayment()->getMethod();

                        if ($currentMethod !== $newMethod) {
                            // save new payment method to order
                            $order->getPayment()->setMethod($newMethod);
                            $methodInstance = $this->paymentHelper->getMethodInstance($newMethod);
                            $methodTitle = $methodInstance ? $methodInstance->getConfigData('title', $order->getStoreId()) : null;
                            $order->getPayment()->setAdditionalInformation('method_title', $methodTitle);
                            $order->save();

                            // Add order history comment
                            $comment = sprintf(
                                'Payment method updated from "%s" to "%s" (%s) by Frisbii webhook.',
                                $currentMethod,
                                $newMethod,
                                $methodTitle ?? 'N/A'
                            );
                            $order->addStatusHistoryComment($comment)
                                ->setIsCustomerNotified(false)
                                ->save();
                        }
                    }
                }
            }

            // add Reepay payment data
            $data = [
                'order_id' => $order_id,
                'first_name' => $order->getBillingAddress()->getFirstname(),
                'last_name' => $order->getBillingAddress()->getLastname(),
                'email' => $order->getCustomerEmail(),
                // 'token' => $params['id'],
                'masked_card_number' => isset($chargeRes['source']['masked_card']) ? $chargeRes['source']['masked_card'] : '',
                'fingerprint' => isset($chargeRes['source']['fingerprint']) ? $chargeRes['source']['fingerprint'] : '',
                'card_type' => isset($chargeRes['source']['card_type']) ? $chargeRes['source']['card_type'] : '',
                'status' => $chargeRes['state'],
            ];

            $newReepayStatus = $this->reepayStatus;
            $newReepayStatus->setData($data);
            $newReepayStatus->save();
            $this->logger->addDebug('save reepay status');

            $this->reepayHelper->addTransactionToOrder($order, $chargeRes);
            $this->logger->addDebug('order #' . $order_id . ' has been authorized by the webhook');

            $this->linkMagentoCustomerFromCharge($order, $chargeRes);

            $this->surchargeFee($order_id, $chargeRes);

            $this->processAgeVerification($apiKey, $order);

            return [
                'status' => 200,
                'message' => 'order #' . $order_id . ' has been authorized by the webhook',
            ];
        } catch (\Exception $e) {
            $this->logger->addError('webhook authorize exception : ' . $e->getMessage());

            return [
                'status' => 500,
                'message' => 'webhook authorize error : ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Get the amounts, in minor units, that a charge of this order may have.
     *
     * The surcharge fee may or may not be part of the amount from Frisbii, and may or may not
     * have been added to the order yet.
     *
     * @param \Magento\Sales\Model\Order $order
     * @param array $chargeRes
     * @return array ['without_fee' => int, 'with_fee' => int, 'has_fee' => bool]
     */
    private function getExpectedAmounts($order, $chargeRes)
    {
        $chargeFee = (int)($chargeRes['source']['surcharge_fee'] ?? 0);
        $orderFee = (float)$order->getReepaySurchargeFee();
        $withoutFee = (int)round(($order->getGrandTotal() - $orderFee) * 100);

        return [
            'without_fee' => $withoutFee,
            'with_fee' => $withoutFee + $chargeFee,
            'has_fee' => $chargeFee > 0 || $orderFee > 0,
        ];
    }

    /**
     * Check a full settle amount against the order.
     *
     * A mismatch is rejected for an order without surcharge fee. With a surcharge fee it is only logged.
     *
     * @param \Magento\Sales\Model\Order $order
     * @param array $chargeRes
     * @param int|null $amount Amount in minor units
     * @return bool
     */
    private function isAcceptedAmount($order, $chargeRes, $amount)
    {
        $expected = $this->getExpectedAmounts($order, $chargeRes);
        if ($amount !== null && in_array((int)$amount, [$expected['without_fee'], $expected['with_fee']], true)) {
            return true;
        }

        $this->logger->addError('webhook : amount mismatch for order #' . $order->getIncrementId(), [
            'amount' => $amount,
            'expected_without_fee' => $expected['without_fee'],
            'expected_with_fee' => $expected['with_fee'],
            'rejected' => !$expected['has_fee'],
        ]);

        return $expected['has_fee'];
    }

    /**
     * Link the logged-in Magento customer to the Frisbii customer of this charge (if not linked yet).
     * Only used after the charge is authorized/settled for an order placed by a logged-in customer.
     *
     * @param \Magento\Sales\Model\Order $order
     * @param array $chargeRes
     * @return void
     */
    private function linkMagentoCustomerFromCharge($order, $chargeRes)
    {
        if (
            $order->getCustomerId()
            && isset($chargeRes['state'])
            && in_array($chargeRes['state'], ['authorized', 'settled'], true)
            && !empty($chargeRes['customer'])
            && is_string($chargeRes['customer'])
        ) {
            $this->reepayCustomerHelper->linkMagentoCustomer(
                $order->getCustomerId(),
                $order->getCustomerEmail(),
                $chargeRes['customer']
            );
        }
    }

    /**
     * Surcharge Fee
     *
     * @param string $orderIncrementId
     * @param array $chargeRes
     */
    private function surchargeFee($orderIncrementId, $chargeRes)
    {
        $order = $this->orderInterface->loadByIncrementId($orderIncrementId);
        $storeId = $order->getStoreId();
        $isSurchargeFeeEnable = $this->reepayHelper->isSurchargeFeeEnabled($storeId);
        $this->logger->addDebug(__METHOD__, ['isSurchargeFeeEnable' => $isSurchargeFeeEnable, 'orderIncrementId' => $orderIncrementId]);
        if ($isSurchargeFeeEnable) {
            //to test add 50.00
            //            $chargeRes['source']['surcharge_fee'] = '5100';
            $this->logger->addDebug('updateFeeToOrder', $chargeRes);
            $this->reepaySurchargeFee->updateFeeToOrder($orderIncrementId, $chargeRes);
        } else {
            $this->logger->addDebug('NotupdateFeeToOrder', $chargeRes);
            $this->reepayEmail->sendEmail($orderIncrementId);
        }
    }

    /**
     * Get the Frisbii checkout session ID (handle) associated with an order.
     *
     * @param \Magento\Sales\Model\Order $order
     * @return string|null
     */
    private function getSessionIdFromOrder($order)
    {
        try {
            $searchResults = $this->sessionRepository->getListByOrderNumber($order->getIncrementId());
            $items = $searchResults->getItems();
            if (!empty($items)) {
                $session = $items[0];
                return $session->getHandle();
            }
        } catch (\Exception $e) {
            $this->logger->addError('getSessionIdFromOrder() Exception : ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Process age verification result and update to order payment additional information
     *
     * Fetches events from the Frisbii session and looks for the
     * EXTERNAL_AGE_VERIFICATION_RESULT event to extract the verification result.
     *
     * @param string $apiKey
     * @param \Magento\Sales\Model\Order $order
     */
    private function processAgeVerification($apiKey, $order)
    {
        if ($this->reepayHelper->getConfig('age_verification_enabled', $order->getStoreId())) {
            $payment = $order->getPayment();
            $additionalInfo = $payment->getAdditionalInformation();
            if (!isset($additionalInfo['age_verification_result'])) {
                $sessionId = $this->getSessionIdFromOrder($order);
                if ($sessionId) {
                    try {
                        $events = $this->reepayEvent->get($apiKey, $sessionId);
                        $ageVerificationResult = null;

                        if (is_array($events)) {
                            foreach ($events as $event) {
                                if (
                                    isset($event['name'])
                                    && $event['name'] === 'EXTERNAL_AGE_VERIFICATION_RESULT'
                                    && isset($event['data']['result'])
                                ) {
                                    $ageVerificationResult = $event['data']['result'];
                                    $this->logger->addDebug(
                                        'Age verification result found: ' . $ageVerificationResult
                                    );
                                    break;
                                }
                            }
                        }

                        if ($ageVerificationResult !== null) {
                            $this->reepayHelper->updateAgeVerificationResultToOrderPayment(
                                $payment,
                                $ageVerificationResult
                            );
                        }
                    } catch (\Exception $e) {
                        $this->logger->addError(
                            'Error fetching events for session ' . $sessionId . ': ' . $e->getMessage()
                        );
                    }
                }
            }
        }
    }
}
