<?php

declare(strict_types=1);

namespace NoCustPayJ2commerce\Plugin\J2Commerce\PaymentNocustpay\Service;

\defined('_JEXEC') or die;

use Joomla\CMS\Log\Log;

final class Logger
{
    private const CATEGORY = 'nocustpay';

    private static bool $registered = false;

    public function __construct(private readonly Settings $settings)
    {
    }

    public function error(string $message): void
    {
        $this->write($message, Log::ERROR);
    }

    public function debug(string $message): void
    {
        if (! $this->settings->isDebug()) {
            return;
        }

        $this->write($message, Log::DEBUG);
    }

    private function write(string $message, int $priority): void
    {
        if (! self::$registered) {
            Log::addLogger(['text_file' => 'nocustpay.php'], Log::ALL, [self::CATEGORY]);
            self::$registered = true;
        }

        Log::add(str_replace(["\r", "\n"], ' ', $message), $priority, self::CATEGORY);
    }
}
