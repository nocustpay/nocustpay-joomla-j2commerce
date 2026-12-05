<?php

declare(strict_types=1);

namespace NoCustPayJ2commerce\Plugin\J2Commerce\PaymentNocustpay\Service;

\defined('_JEXEC') or die;

final readonly class WebhookResponse
{
    public function __construct(public int $status, public string $message)
    {
    }

    /**
     * @return array{status: int, message: string}
     */
    public function toEventResult(): array
    {
        return ['status' => $this->status, 'message' => $this->message];
    }
}
