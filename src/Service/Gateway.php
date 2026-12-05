<?php

declare(strict_types=1);

namespace NoCustPayJ2commerce\Plugin\J2Commerce\PaymentNocustpay\Service;

\defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

final readonly class Gateway
{
    public Settings $settings;

    private Orders $orders;

    private OrderStatuses $statuses;

    private Logger $logger;

    private OrderConfirmer $confirmer;

    public function __construct(Registry $params, DatabaseInterface $database)
    {
        $this->settings = new Settings($params);
        $this->orders = new Orders($database);
        $this->statuses = new OrderStatuses();
        $this->logger = new Logger($this->settings);
        $this->confirmer = new OrderConfirmer($this->orders, $this->statuses, new OrderLock($database), $this->logger);
    }

    public function checkoutProcessor(): CheckoutProcessor
    {
        return new CheckoutProcessor($this->orders, $this->statuses, new PaymentStarter($this->settings, $this->orders), $this->logger);
    }

    public function incomingWebhook(): IncomingWebhook
    {
        return new IncomingWebhook($this->settings, $this->orders, $this->confirmer, $this->logger);
    }

    public function returnHandler(): ReturnHandler
    {
        return new ReturnHandler($this->settings, $this->orders, $this->confirmer, $this->logger);
    }
}
