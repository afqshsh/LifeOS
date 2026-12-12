<?php
$title = 'Sign in';
?>
<section class="auth-card" aria-labelledby="page-title">
    <p class="eyebrow">Welcome back</p>
    <h1 id="page-title">Sign in to LifeOS</h1>
    <p class="auth-description">Use the account you created on this device.</p>
    <?php if (isset($error)): ?>
        <div class="notice notice-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>
    <form class="form-stack" action="<?= e(app_url('/login')) ?>" method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" autocomplete="username" maxlength="254" required value="<?= e($email ?? '') ?>">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <button class="button button-primary" type="submit">Sign in</button>
    </form>
    <p class="auth-description">New to LifeOS? <a href="<?= e(app_url('/register')) ?>">Create an account</a></p>
</section>
