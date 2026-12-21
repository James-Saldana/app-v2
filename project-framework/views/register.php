<?php

declare(strict_types=1);
ob_start();
?>
<h1>Create an account</h1>
<form method="post" action="/register">
    <input type="hidden" name="_token" value="<?= \App\Framework\View::e($csrf_token ?? '') ?>">
    <label for="name">Name</label>
    <input id="name" name="name" type="text" value="<?= \App\Framework\View::e($old['name'] ?? '') ?>" autocomplete="name" required>
    <label for="email">Email address</label>
    <input id="email" name="email" type="email" value="<?= \App\Framework\View::e($old['email'] ?? '') ?>" autocomplete="email" required>
    <label for="password">Password</label>
    <input id="password" name="password" type="password" autocomplete="new-password" required>
    <label for="password_confirmation">Confirm password</label>
    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
    <button type="submit">Create account</button>
</form>
<p class="muted">Already registered? <a href="/login">Log in</a>.</p>
<?php
$content = ob_get_clean();
require __DIR__ . '/layouts/login.php';
