<?php

declare(strict_types=1);

namespace NoCustPayJ2commerce\Plugin\J2Commerce\PaymentNocustpay\Service;

\defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use NoCustPay\Client;

final readonly class Settings
{
    public const DEFAULT_TITLE = 'Crypto (USDT, USDC, ETH, BTC)';
    public const DEFAULT_DESCRIPTION = 'Pay with crypto through NoCustPay.';
    public const SECRET_KEYS = ['api_key', 'webhook_secret'];

    public function __construct(private Registry $params)
    {
    }

    public static function keepingSavedSecrets(string $submittedJson, string $savedJson): string
    {
        $submitted = new Registry($submittedJson);
        $saved = new Registry($savedJson);

        foreach (self::SECRET_KEYS as $key) {
            if (trim((string) $submitted->get($key, '')) === '') {
                $submitted->set($key, (string) $saved->get($key, ''));
            }
        }

        return $submitted->toString();
    }

    public function title(): string
    {
        return $this->text('display_name') ?: self::DEFAULT_TITLE;
    }

    public function description(): string
    {
        return $this->text('description') ?: self::DEFAULT_DESCRIPTION;
    }

    public function webhookSecret(): string
    {
        return $this->text('webhook_secret');
    }

    public function isSandbox(): bool
    {
        return (int) $this->params->get('sandbox', 0) === 1;
    }

    public function isDebug(): bool
    {
        return (int) $this->params->get('debug', 0) === 1;
    }

    public function client(): Client
    {
        return Client::make($this->text('api_key'), $this->isSandbox());
    }

    private function text(string $key): string
    {
        return trim((string) $this->params->get($key, ''));
    }
}
