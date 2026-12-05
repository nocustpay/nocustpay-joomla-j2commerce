<?php

declare(strict_types=1);

namespace NoCustPayJ2commerce\Plugin\J2Commerce\PaymentNocustpay\Service;

\defined('_JEXEC') or die;

use J2Commerce\Component\J2commerce\Administrator\Helper\OrderHistoryHelper;
use J2Commerce\Component\J2commerce\Administrator\Table\OrderTable;
use Joomla\CMS\Language\Text;
use NoCustPay\Exception\ValidationError;
use Throwable;

final readonly class CheckoutProcessor
{
    public function __construct(
        private Orders $orders,
        private OrderStatuses $statuses,
        private PaymentStarter $starter,
        private Logger $logger
    ) {
    }

    public function process(string $orderId): CheckoutReply
    {
        $order = $this->orders->find($orderId);
        if ($order === null || $order->orderpayment_type !== Endpoints::ELEMENT || $this->statuses->isPaid((int) $order->order_state_id)) {
            return CheckoutReply::failed(Text::_('PLG_J2COMMERCE_PAYMENT_NOCUSTPAY_UNAVAILABLE'));
        }

        try {
            $session = $this->starter->start($order);
        } catch (ValidationError $exception) {
            $this->logger->error(sprintf('Order %s rejected by NoCustPay: %s', $orderId, $exception->getMessage()));

            return CheckoutReply::failed($exception->getMessage());
        } catch (Throwable $throwable) {
            $this->logger->error(sprintf('Order %s payment failed (%s): %s', $orderId, $throwable::class, $throwable->getMessage()));

            return CheckoutReply::failed(Text::_('PLG_J2COMMERCE_PAYMENT_NOCUSTPAY_UNAVAILABLE'));
        }

        if (! $session->isPending()) {
            return CheckoutReply::redirectTo(Endpoints::returnFor($orderId, (string) $order->token) . '&session_id=' . rawurlencode($session->id()));
        }

        $this->awaitPayment($order, $session->id());

        return CheckoutReply::redirectTo($session->url());
    }

    private function awaitPayment(OrderTable $order, string $sessionId): void
    {
        $pendingStatusId = $this->statuses->pending();
        if ($pendingStatusId > 0) {
            $order->order_state_id = $pendingStatusId;
            $order->store();
        }

        OrderHistoryHelper::add(
            (string) $order->order_id,
            Text::sprintf('PLG_J2COMMERCE_PAYMENT_NOCUSTPAY_HISTORY_AWAITING', $sessionId),
            0,
            false,
            0,
            OrderHistoryHelper::ADMIN_NOTE_PARAMS
        );
    }
}
