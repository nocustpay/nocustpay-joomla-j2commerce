<?php

declare(strict_types=1);

namespace NoCustPayJ2commerce\Plugin\J2Commerce\PaymentNocustpay\Service;

\defined('_JEXEC') or die;

use J2Commerce\Component\J2commerce\Administrator\Helper\OrderStatusHelper;

final class OrderStatuses
{
    public function pending(): int
    {
        return OrderStatusHelper::idOfType(OrderStatusHelper::TYPE_OPEN, 'J2COMMERCE_PENDING');
    }

    public function confirmed(): int
    {
        return OrderStatusHelper::idOfType(OrderStatusHelper::TYPE_COMPLETE, 'J2COMMERCE_CONFIRMED');
    }

    public function failed(): int
    {
        return OrderStatusHelper::idOfType(OrderStatusHelper::TYPE_FAILED, 'J2COMMERCE_FAILED');
    }

    public function isPaid(int $statusId): bool
    {
        return OrderStatusHelper::isFinalized(OrderStatusHelper::getType($statusId));
    }

    public function isAwaitingPayment(int $statusId): bool
    {
        return in_array(OrderStatusHelper::getType($statusId), [OrderStatusHelper::TYPE_NEW, OrderStatusHelper::TYPE_OPEN], true);
    }

    public function labelOf(int $statusId): string
    {
        return OrderStatusHelper::getType($statusId) ?? (string) $statusId;
    }
}
