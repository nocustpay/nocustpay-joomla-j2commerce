<?php

declare(strict_types=1);

namespace NoCustPayJ2commerce\Plugin\J2Commerce\PaymentNocustpay\Service;

\defined('_JEXEC') or die;

use Joomla\CMS\Uri\Uri;
use NoCustPay\Site;

final class Endpoints
{
    public const ELEMENT = 'payment_nocustpay';
    public const PLATFORM = 'j2commerce';

    public static function siteFingerprint(): string
    {
        return Site::fingerprint(Uri::root());
    }

    public static function webhook(): string
    {
        return self::ajax(['task' => 'webhook']);
    }

    public static function returnFor(string $orderId, string $token): string
    {
        return self::ajax(['task' => 'return', 'order_id' => $orderId, 'token' => $token]);
    }

    public static function checkout(): string
    {
        return Uri::root() . 'index.php?option=com_j2commerce&view=checkout';
    }

    public static function confirmation(string $orderId, string $token): string
    {
        return Uri::root() . 'index.php?' . http_build_query(['option' => 'com_j2commerce', 'view' => 'confirmation', 'order_id' => $orderId, 'token' => $token]);
    }

    /**
     * @param array<string, string> $query
     */
    private static function ajax(array $query): string
    {
        return Uri::root() . 'index.php?' . http_build_query(['option' => 'com_ajax', 'group' => 'j2commerce', 'plugin' => self::ELEMENT, 'format' => 'raw'] + $query);
    }
}
