<?php

declare(strict_types=1);

namespace NoCustPayJ2commerce\Plugin\J2Commerce\PaymentNocustpay\Service;

\defined('_JEXEC') or die;

final readonly class CheckoutReply
{
    private function __construct(private ?string $redirect, private ?string $error)
    {
    }

    public static function redirectTo(string $url): self
    {
        return new self($url, null);
    }

    public static function failed(string $message): self
    {
        return new self(null, $message);
    }

    public function toJson(): string
    {
        return (string) json_encode($this->error !== null ? ['error' => $this->error] : ['success' => true, 'redirect' => $this->redirect]);
    }
}
