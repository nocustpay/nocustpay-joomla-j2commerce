<?php

declare(strict_types=1);

namespace NoCustPayJ2commerce\Plugin\J2Commerce\PaymentNocustpay\Field;

\defined('_JEXEC') or die;

use Joomla\CMS\Form\FormField;
use NoCustPayJ2commerce\Plugin\J2Commerce\PaymentNocustpay\Service\Endpoints;

class WebhookurlField extends FormField
{
    protected $type = 'Webhookurl';

    protected function getInput(): string
    {
        $id = htmlspecialchars($this->id, ENT_QUOTES, 'UTF-8');
        $describedBy = $this->description ? ' aria-describedby="' . $id . '-desc"' : '';

        return '<input type="text" class="form-control font-monospace" id="' . $id . '" value="'
            . htmlspecialchars(Endpoints::webhook(), ENT_QUOTES, 'UTF-8') . '"' . $describedBy . ' readonly>';
    }
}
