<?php

declare(strict_types=1);

namespace NoCustPayJ2commerce\Plugin\J2Commerce\PaymentNocustpay\Service;

\defined('_JEXEC') or die;

use NoCustPay\Exception\InvalidSignature;
use NoCustPay\Webhook;
use Throwable;

final readonly class IncomingWebhook
{
    public function __construct(
        private Settings $settings,
        private Orders $orders,
        private OrderConfirmer $confirmer,
        private Logger $logger
    ) {
    }

    public function handle(string $rawBody, ?string $signature): WebhookResponse
    {
        try {
            $event = Webhook::verify($rawBody, $signature, $this->settings->webhookSecret());
        } catch (InvalidSignature) {
            return new WebhookResponse(401, 'Invalid signature');
        }

        $payment = $event->payment();
        $orderId = $payment->orderReference(Endpoints::PLATFORM, 'order_id', Endpoints::siteFingerprint());
        if ($orderId === null) {
            return new WebhookResponse(200, 'Ignored');
        }

        if ($this->orders->find($orderId) === null) {
            return new WebhookResponse(404, 'Order not found');
        }

        try {
            $handled = $this->confirmer->confirm($orderId, $payment);
        } catch (Throwable $throwable) {
            $this->logger->error(sprintf('Webhook for order %s failed: %s', $orderId, $throwable->getMessage()));

            return new WebhookResponse(500, 'Error');
        }

        return $handled ? new WebhookResponse(200, 'OK') : new WebhookResponse(503, 'Order is locked, retry later');
    }
}
