<?php

declare(strict_types=1);
$pageTitle = $title ?? 'Project Framework';
$bodyClass = $bodyClass ?? '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= \App\Framework\View::e($pageTitle) ?></title>
    <style>
        :root { color-scheme: light dark; font-family: system-ui, sans-serif; }
        body { margin: 0; line-height: 1.5; }
        nav { display: flex; gap: 1rem; align-items: center; padding: 1rem; border-bottom: 1px solid #8886; }
        nav form { margin: 0; }
        main { max-width: 60rem; margin: 2rem auto; padding: 0 1rem; }
        label { display: block; margin-top: 1rem; }
        input { display: block; width: 100%; max-width: 28rem; padding: .55rem; }
        button { margin-top: 1rem; padding: .55rem 1rem; cursor: pointer; }
        .errors { color: #b91c1c; }
        .success { color: #15803d; }
        .muted { opacity: .75; }
    </style>
</head>
<body class="<?= \App\Framework\View::e($bodyClass) ?>">
<?php require __DIR__ . '/../partials/navbar.php'; ?>
<main>
    <?php require __DIR__ . '/../partials/flash_errors.php'; ?>
    <?php if (!empty($success)): ?>
        <p class="success"><?= \App\Framework\View::e($success) ?></p>
    <?php endif; ?>
    <?= $content ?? '' ?>
</main>
</body>
</html>
