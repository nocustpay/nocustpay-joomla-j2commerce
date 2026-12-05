<?php

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var array $displayData */
$vars = $displayData['vars'];
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>

<form action="<?php echo Route::_('index.php?option=com_j2commerce&view=checkout'); ?>"
      method="post"
      name="nocustpay_form"
      id="nocustpay_form"
      enctype="multipart/form-data">

    <div class="j2commerce-payment-nocustpay note note-<?php echo $escape($vars->orderpayment_type); ?>">
        <p class="j2commerce-payment-display-name">
            <strong><?php echo $escape($vars->title); ?></strong>
        </p>
        <p class="j2commerce-on-before-payment-text"><?php echo $escape($vars->description); ?></p>
    </div>

    <button type="button"
            id="nocustpay-submit-button"
            class="j2commerce-cart-button button btn btn-primary">
        <?php echo $escape(Text::_('PLG_J2COMMERCE_PAYMENT_NOCUSTPAY_BUTTON')); ?>
    </button>

    <input type="hidden" name="order_id" value="<?php echo $escape($vars->order_id); ?>" />
    <input type="hidden" name="orderpayment_type" value="<?php echo $escape($vars->orderpayment_type); ?>" />
    <input type="hidden" name="orderpayment_id" value="<?php echo (int) $vars->orderpayment_id; ?>" />
    <input type="hidden" name="option" value="com_j2commerce" />
    <input type="hidden" name="view" value="checkout" />
    <input type="hidden" name="task" value="confirmPayment" />
    <input type="hidden" name="paction" value="process" />

    <div class="plugin_error_div">
        <span class="plugin_error"></span>
        <span class="plugin_error_instruction"></span>
    </div>

    <?php echo HTMLHelper::_('form.token'); ?>
</form>
