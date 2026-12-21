<?php

declare(strict_types=1);
$flashErrors = $errors ?? [];
?>
<?php if ($flashErrors !== []): ?>
    <div class="errors" role="alert">
        <strong>Please correct the following errors:</strong>
        <ul>
            <?php foreach ($flashErrors as $fieldErrors): ?>
                <?php foreach ((array) $fieldErrors as $message): ?>
                    <li><?= \App\Framework\View::e($message) ?></li>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
