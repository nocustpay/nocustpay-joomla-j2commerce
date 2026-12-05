<?php

declare(strict_types=1);

namespace NoCustPayJ2commerce\Plugin\J2Commerce\PaymentNocustpay\Service;

\defined('_JEXEC') or die;

use J2Commerce\Component\J2commerce\Administrator\Table\OrderTable;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use NoCustPay\CheckoutSession;
use Throwable;

final readonly class ReturnHandler
{
    public function __construct(
        private Settings $settings,
        private Orders $orders,
        private OrderConfirmer $confirmer,
        private Logger $logger
    ) {
    }

    public function redirectUrl(string $orderId, string $token, string $sessionId): string
    {
        $order = $this->orders->find($orderId);
        if ($order === null || $token === '' || ! hash_equals((string) $order->token, $token)) {
            return Uri::root();
        }

        $session = $sessionId === '' ? null : $this->confirmSession($order, $sessionId);

        if ($session !== null && ($session->isExpired() || $session->isCancelled())) {
            Factory::getApplication()->enqueueMessage(Text::_('PLG_J2COMMERCE_PAYMENT_NOCUSTPAY_CANCELLED'), 'warning');

            return Endpoints::checkout();
        }

        if ($session !== null && $session->isPending()) {
            Factory::getApplication()->enqueueMessage(Text::_('PLG_J2COMMERCE_PAYMENT_NOCUSTPAY_DISPLAY'));
        }

        return Endpoints::confirmation((string) $order->order_id, (string) $order->token);
    }

    private function confirmSession(OrderTable $order, string $sessionId): ?CheckoutSession
    {
        try {
            $session = $this->settings->client()->checkoutSessions->retrieve($sessionId);
            if (! $this->belongsTo($session, $order)) {
                return null;
            }

            if ($this->confirmer->confirm((string) $order->order_id, $session)) {
                return $session;
            }

            Factory::getApplication()->enqueueMessage(Text::_('PLG_J2COMMERCE_PAYMENT_NOCUSTPAY_DISPLAY'));

            return null;
        } catch (Throwable $throwable) {
            $this->logger->error(sprintf('Return for order %s failed: %s', $order->order_id, $throwable->getMessage()));

            return null;
        }
    }

    private function belongsTo(CheckoutSession $session, OrderTable $order): bool
    {
        $metadata = $session->metadata();

        return ($metadata['platform'] ?? null) === Endpoints::PLATFORM
            && ($metadata['site'] ?? null) === Endpoints::siteFingerprint()
            && (string) ($metadata['order_id'] ?? '') === (string) $order->order_id;
    }
}
