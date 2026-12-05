<?php

declare(strict_types=1);

namespace NoCustPayJ2commerce\Plugin\J2Commerce\PaymentNocustpay\Service;

\defined('_JEXEC') or die;

use Closure;
use Joomla\Database\DatabaseInterface;

final readonly class OrderLock
{
    private const TIMEOUT_SECONDS = 10;

    public function __construct(private DatabaseInterface $database)
    {
    }

    /**
     * @param Closure(): void $work
     */
    public function holding(string $orderId, Closure $work): bool
    {
        $name = $this->database->quote('nocustpay_' . Endpoints::PLATFORM . '_' . $orderId);

        if ((int) $this->database->setQuery('SELECT GET_LOCK(' . $name . ', ' . self::TIMEOUT_SECONDS . ')')->loadResult() !== 1) {
            return false;
        }

        try {
            $work();
        } finally {
            $this->database->setQuery('SELECT RELEASE_LOCK(' . $name . ')')->loadResult();
        }

        return true;
    }
}
