<?php

declare(strict_types=1);
$profileMode = $profileMode ?? false;
ob_start();
?>
<?php if ($profileMode): ?>
    <h1>Your profile</h1>
    <p>Signed in as <?= \App\Framework\View::e($user->getAttribute('email')) ?>.</p>
    <form method="post" action="/profile">
        <input type="hidden" name="_token" value="<?= \App\Framework\View::e($csrf_token ?? '') ?>">
        <input type="hidden" name="_method" value="PATCH">
        <label for="name">Name</label>
        <input id="name" name="name" type="text" value="<?= \App\Framework\View::e($old['name'] ?? $user->getAttribute('name')) ?>" required>
        <button type="submit">Save changes</button>
    </form>
<?php else: ?>
    <h1>Dashboard</h1>
    <p>Welcome, <?= \App\Framework\View::e($user->getAttribute('name')) ?>.</p>
    <p>You are authenticated and can manage your <a href="/profile">profile</a>.</p>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/layouts/admin.php';
