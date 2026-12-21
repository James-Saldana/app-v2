<?php

declare(strict_types=1);
ob_start();
?>
<h1>Log in</h1>
<form method="post" action="/login">
    <input type="hidden" name="_token" value="<?= \App\Framework\View::e($csrf_token ?? '') ?>">
    <label for="email">Email address</label>
    <input id="email" name="email" type="email" value="<?= \App\Framework\View::e($old['email'] ?? '') ?>" autocomplete="email" required>
    <label for="password">Password</label>
    <input id="password" name="password" type="password" autocomplete="current-password" required>
    <label>
        <input name="remember" type="checkbox" value="1">
        Remember me
    </label>
    <button type="submit">Log in</button>
</form>
<p class="muted">Need an account? <a href="/register">Register</a>.</p>
<?php
$content = ob_get_clean();
require __DIR__ . '/layouts/login.php';
