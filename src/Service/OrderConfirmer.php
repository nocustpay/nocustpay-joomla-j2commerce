<?php

declare(strict_types=1);

namespace NoCustPayJ2commerce\Plugin\J2Commerce\PaymentNocustpay\Service;

\defined('_JEXEC') or die;

use J2Commerce\Component\J2commerce\Administrator\Helper\J2CommerceHelper;
use J2Commerce\Component\J2commerce\Administrator\Helper\OrderHistoryHelper;
use J2Commerce\Component\J2commerce\Administrator\Table\OrderTable;
use Joomla\CMS\Language\Text;
use NoCustPay\Amount;
use NoCustPay\CheckoutSession;
use NoCustPay\Payment;
use Throwable;

final readonly class OrderConfirmer
{
    private const COMPLETED = 'Completed';

    public function __construct(
        private Orders $orders,
        private OrderStatuses $statuses,
        private OrderLock $lock,
        private Logger $logger
    ) {
    }

    public function confirm(string $orderId, CheckoutSession|Payment $payment): bool
    {
        return $this->lock->holding($orderId, function () use ($orderId, $payment): void {
            $order = $this->orders->find($orderId);
            if ($order !== null) {
                $this->apply($order, $payment);
            }
        });
    }

    private function apply(OrderTable $order, CheckoutSession|Payment $payment): void
    {
        $this->logger->debug(sprintf('Order %s, payment %s: %s', $order->order_id, $payment->id(), $payment->status()));

        if ($payment->isPending() || $this->isRecorded($order, $payment)) {
            return;
        }

        $note = $this->noteFor($payment);

        if ($this->statuses->isPaid((int) $order->order_state_id)) {
            $this->addNote($order, $payment->isPaid() || $payment->isOverpaid() ? $note . ' The order is already paid; refund this payment manually if needed.' : $note);

            return;
        }

        if ($payment->isPaid() || $payment->isOverpaid()) {
            $this->settle($order, $payment, $note);

            return;
        }

        if ($payment->isUnderpaid()) {
            $this->recordAndMove($order, $payment, $this->statuses->pending(), $note . ' Less than the order total arrived; the order is on hold for review.');

            return;
        }

        if ($payment->isExpired() || $payment->isCancelled()) {
            $this->recordAndMove($order, $payment, $this->statuses->isAwaitingPayment((int) $order->order_state_id) ? $this->statuses->failed() : 0, $note);
        }
    }

    private function settle(OrderTable $order, CheckoutSession|Payment $payment, string $note): void
    {
        $currency = (string) $order->currency_code;
        if (strcasecmp($payment->currency(), $currency) !== 0 || ! Amount::equals($payment->amount(), $this->orders->amountDueOf($order), $currency)) {
            $this->recordAndMove($order, $payment, 0, $note . ' The amount or currency does not match the order; not marked paid.');

            return;
        }

        $confirmedStatusId = $this->statuses->confirmed();
        if ($confirmedStatusId === 0) {
            $this->addNote($order, $this->unappliedNote($payment, $this->orders->statusIdOf($order)));

            return;
        }

        $previousTransactionId = (string) $order->transaction_id;
        $previousTransactionStatus = (string) $order->transaction_status;

        $this->orders->recordTransaction($order, $payment->id(), self::COMPLETED);

        try {
            $this->orders->moveTo($order, $confirmedStatusId, true);
        } catch (Throwable $throwable) {
            $this->logger->error(sprintf('Order %s status update for payment %s failed: %s', $order->order_id, $payment->id(), $throwable->getMessage()));
        }

        $statusId = $this->currentStatusIdOf($order);
        if (! $this->statuses->isPaid($statusId)) {
            $this->logger->error(sprintf('Order %s not marked paid by payment %s; status %s', $order->order_id, $payment->id(), $this->statuses->labelOf($statusId)));
            $this->orders->recordTransaction($order, $previousTransactionId, $previousTransactionStatus);
            $this->addNote($order, $this->unappliedNote($payment, $statusId));

            return;
        }

        $this->addNote($order, $payment->isOverpaid() ? $note . ' More than the order total arrived.' : $note);
        $this->dispatchAfterPayment($order);
    }

    private function recordAndMove(OrderTable $order, CheckoutSession|Payment $payment, int $statusId, string $note): void
    {
        $this->orders->recordTransaction($order, $payment->id(), $payment->status());

        if ($statusId > 0) {
            $this->orders->moveTo($order, $statusId);
        }

        $this->addNote($order, $note);
    }

    private function isRecorded(OrderTable $order, CheckoutSession|Payment $payment): bool
    {
        return (string) $order->transaction_id === $payment->id()
            && in_array((string) $order->transaction_status, [self::COMPLETED, $payment->status()], true);
    }

    private function currentStatusIdOf(OrderTable $order): int
    {
        try {
            return $this->orders->statusIdOf($order);
        } catch (Throwable $throwable) {
            $this->logger->error(sprintf('Order %s status read failed: %s', $order->order_id, $throwable->getMessage()));

            return 0;
        }
    }

    private function addNote(OrderTable $order, string $note): void
    {
        OrderHistoryHelper::add((string) $order->order_id, $note, 0, false, 0, OrderHistoryHelper::ADMIN_NOTE_PARAMS);
    }

    private function noteFor(CheckoutSession|Payment $payment): string
    {
        $note = sprintf('NoCustPay payment %s: %s.', $payment->id(), $payment->status());
        if (! $payment instanceof Payment) {
            return $note;
        }

        $received = trim($payment->receivedAmount() . ' ' . $payment->coin());
        if ($received !== '') {
            $note .= ' Received ' . $received . ($payment->network() !== null ? ' on ' . $payment->network() : '') . '.';
        }

        $transaction = trim($payment->txHash() . ' ' . $payment->explorerUrl());

        return $transaction !== '' ? $note . ' Tx ' . $transaction . '.' : $note;
    }

    private function unappliedNote(CheckoutSession|Payment $payment, int $statusId): string
    {
        return Text::sprintf('PLG_J2COMMERCE_PAYMENT_NOCUSTPAY_NOTE_UNAPPLIED', $payment->id(), $this->statuses->labelOf($statusId));
    }

    private function dispatchAfterPayment(OrderTable $order): void
    {
        $fresh = $this->orders->find((string) $order->order_id);
        if ($fresh === null) {
            return;
        }

        try {
            J2CommerceHelper::plugin()->eventWithArray('AfterPayment', [$fresh]);
        } catch (Throwable $throwable) {
            $this->logger->error(sprintf('AfterPayment listener failed for order %s: %s', $order->order_id, $throwable->getMessage()));
        }
    }
}
