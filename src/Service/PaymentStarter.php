<?php

declare(strict_types=1);

namespace NoCustPayJ2commerce\Plugin\J2Commerce\PaymentNocustpay\Service;

\defined('_JEXEC') or die;

use J2Commerce\Component\J2commerce\Administrator\Table\OrderTable;
use Joomla\CMS\Factory;
use NoCustPay\Amount;
use NoCustPay\CheckoutSession;
use NoCustPay\Data\CreateCheckoutSessionData;

final readonly class PaymentStarter
{
    public const PLUGIN_VERSION = '1.0.0';

    public function __construct(private Settings $settings, private Orders $orders)
    {
    }

    public function start(OrderTable $order): CheckoutSession
    {
        $currency = strtoupper((string) $order->currency_code);
        $amount = Amount::format($this->orders->amountDueOf($order), $currency);
        $externalId = sprintf('%s-%s-%s-%s-%s', Endpoints::PLATFORM, Endpoints::siteFingerprint(), $order->order_id, $amount, $currency);
        $data = $this->sessionDataFor($order, $amount, $currency);
        $client = $this->settings->client();

        $session = $client->checkoutSessions->create($data->withExternalId($externalId));
        $orderCreatedAt = strtotime((string) $order->created_on . ' UTC');
        $predatesOrder = $orderCreatedAt !== false && $session->createdAt() !== null && strtotime($session->createdAt()) < $orderCreatedAt;

        if ($session->isExpired() || $session->isCancelled() || $predatesOrder) {
            return $client->checkoutSessions->create($data->withExternalId($externalId . '-' . time()));
        }

        return $session;
    }

    private function sessionDataFor(OrderTable $order, string $amount, string $currency): CreateCheckoutSessionData
    {
        $name = $this->orders->billingNameOf($order);
        $orderId = (string) $order->order_id;
        $returnUrl = Endpoints::returnFor($orderId, (string) $order->token);

        return CreateCheckoutSessionData::make(
            $name !== '' ? $name : (string) $order->user_email,
            (string) $order->user_email,
            $amount,
            $currency
        )
            ->withDescription(sprintf('Order #%s – %s', $orderId, (string) Factory::getApplication()->get('sitename')))
            ->withSuccessUrl($returnUrl)
            ->withCancelUrl($returnUrl)
            ->withWebhookUrl(Endpoints::webhook())
            ->withMetadata([
                'platform' => Endpoints::PLATFORM,
                'order_id' => $orderId,
                'plugin_version' => self::PLUGIN_VERSION,
                'site' => Endpoints::siteFingerprint(),
            ]);
    }
}
