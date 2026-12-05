<?php

declare(strict_types=1);

namespace NoCustPayJ2commerce\Plugin\J2Commerce\PaymentNocustpay\Service;

\defined('_JEXEC') or die;

use J2Commerce\Component\J2commerce\Administrator\Helper\CurrencyHelper;
use J2Commerce\Component\J2commerce\Administrator\Model\OrderModel;
use J2Commerce\Component\J2commerce\Administrator\Table\OrderTable;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use NoCustPay\Amount;
use RuntimeException;

final readonly class Orders
{
    public function __construct(private DatabaseInterface $database)
    {
    }

    public function find(string $orderId): ?OrderTable
    {
        if ($orderId === '') {
            return null;
        }

        $table = Factory::getApplication()->bootComponent('com_j2commerce')->getMVCFactory()->createTable('Order', 'Administrator');

        return $table instanceof OrderTable && $table->load(['order_id' => $orderId]) ? $table : null;
    }

    public function amountDueOf(OrderTable $order): string
    {
        return Amount::format(CurrencyHelper::gatewayAmount($order), (string) $order->currency_code);
    }

    public function billingNameOf(OrderTable $order): string
    {
        $orderId = (string) $order->order_id;
        $query = $this->database->getQuery(true)
            ->select($this->database->quoteName(['billing_first_name', 'billing_last_name']))
            ->from($this->database->quoteName('#__j2commerce_orderinfos'))
            ->where($this->database->quoteName('order_id') . ' = :orderId')
            ->bind(':orderId', $orderId);

        $info = $this->database->setQuery($query)->loadObject();

        return $info === null ? '' : trim($info->billing_first_name . ' ' . $info->billing_last_name);
    }

    public function statusIdOf(OrderTable $order): int
    {
        $primaryKey = (int) $order->j2commerce_order_id;
        $query = $this->database->getQuery(true)
            ->select($this->database->quoteName('order_state_id'))
            ->from($this->database->quoteName('#__j2commerce_orders'))
            ->where($this->database->quoteName('j2commerce_order_id') . ' = :primaryKey')
            ->bind(':primaryKey', $primaryKey, ParameterType::INTEGER);

        return (int) $this->database->setQuery($query)->loadResult();
    }

    public function moveTo(OrderTable $order, int $statusId, bool $notifyCustomer = false): void
    {
        $model = Factory::getApplication()->bootComponent('com_j2commerce')->getMVCFactory()
            ->createModel('Order', 'Administrator', ['ignore_request' => true]);

        if (! $model instanceof OrderModel) {
            throw new RuntimeException('J2Commerce order model is unavailable');
        }

        $model->updateOrderStatus((int) $order->j2commerce_order_id, $statusId, $notifyCustomer);
    }

    public function recordTransaction(OrderTable $order, string $transactionId, string $transactionStatus): void
    {
        $primaryKey = (int) $order->j2commerce_order_id;
        $query = $this->database->getQuery(true)
            ->update($this->database->quoteName('#__j2commerce_orders'))
            ->set($this->database->quoteName('transaction_id') . ' = :transactionId')
            ->set($this->database->quoteName('transaction_status') . ' = :transactionStatus')
            ->where($this->database->quoteName('j2commerce_order_id') . ' = :primaryKey')
            ->bind(':transactionId', $transactionId)
            ->bind(':transactionStatus', $transactionStatus)
            ->bind(':primaryKey', $primaryKey, ParameterType::INTEGER);

        $this->database->setQuery($query)->execute();
    }
}
