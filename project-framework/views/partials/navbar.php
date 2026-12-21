<?php

declare(strict_types=1);
$currentUser = $user ?? null;
?>
<nav aria-label="Main navigation">
    <strong><?= \App\Framework\View::e($title ?? 'Project Framework') ?></strong>
    <?php if ($currentUser instanceof \App\Framework\Model): ?>
        <a href="/dashboard">Dashboard</a>
        <a href="/profile">Profile</a>
        <form method="post" action="/logout">
            <input type="hidden" name="_token" value="<?= \App\Framework\View::e($csrf_token ?? '') ?>">
            <button type="submit">Log out</button>
        </form>
    <?php else: ?>
        <a href="/login">Log in</a>
        <a href="/register">Register</a>
    <?php endif; ?>
</nav>
