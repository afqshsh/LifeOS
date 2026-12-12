<?php
$title = 'Create your account';
?>
<section class="auth-card" aria-labelledby="page-title">
    <p class="eyebrow">Get started</p>
    <h1 id="page-title">Create your LifeOS account</h1>
    <p class="auth-description">Set up your private workspace and keep your plans in one place.</p>
    <?php if (isset($error)): ?>
        <div class="notice notice-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>
    <form class="form-stack" action="<?= e(app_url('/register')) ?>" method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label for="name">Your name</label>
        <input id="name" name="name" type="text" autocomplete="name" maxlength="100" required value="<?= e($name ?? '') ?>">
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" autocomplete="email" maxlength="254" required value="<?= e($email ?? '') ?>">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required>
        <p class="field-hint">Use at least 12 characters.</p>
        <label for="password_confirmation">Confirm password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
        <button class="button button-primary" type="submit">Create account</button>
    </form>
    <p class="auth-description">Already have an account? <a href="<?= e(app_url('/login')) ?>">Sign in</a></p>
</section>
