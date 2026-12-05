<?php

\defined('_JEXEC') or die;

/** @var array $displayData */
$vars = $displayData['vars'];
?>

<div class="alert alert-info">
    <?php echo htmlspecialchars($vars->message, ENT_QUOTES, 'UTF-8'); ?>
</div>
