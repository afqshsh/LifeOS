<?php

declare(strict_types=1);

function settings_redirect(string $section): never
{
    redirect('/settings?' . http_build_query(['section' => $section]));
}

function handle_settings(PDO $pdo, ?array $user, string $method): void
{
    if ($user === null) {
        redirect('/login');
    }

    $userId = (int) $user['id'];
    $sections = ['account', 'preferences', 'appearance', 'data'];
    if ($method === 'GET') {
        $section = post_string_from_query('section');
        if (!in_array($section, $sections, true)) {
            $section = '';
        }

        $preferencesQuery = $pdo->prepare(
            'SELECT timezone, theme, currency_code FROM user_preferences WHERE user_id = :user_id'
        );
        $preferencesQuery->execute(['user_id' => $userId]);

        render_view(
            'settings.php',
            [
                'preferences' => $preferencesQuery->fetch(),
                'timezones' => timezone_identifiers_list(),
                'currencies' => finance_currencies(),
                'section' => $section,
            ],
            $user,
            take_flash()
        );
        return;
    }

    if ($method !== 'POST') {
        http_response_code(405);
        header('Allow: GET, POST');
        return;
    }

    if (!verify_csrf_token()) {
        http_response_code(403);
        exit('This form expired. Reload the page and try again.');
    }

    $action = post_string('action');
    if ($action === 'update_profile') {
        $name = trim(post_string('name'));
        $email = strtolower(trim(post_string('email')));
        $currentPassword = post_string('current_password');

        if ($name === '' || mb_strlen($name) > 100) {
            set_flash('error', 'Enter a name of 1 to 100 characters.');
            settings_redirect('account');
        }
        if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            set_flash('error', 'Enter a valid email address.');
            settings_redirect('account');
        }
        if ($currentPassword === '') {
            set_flash('error', 'Enter your current password to confirm profile changes.');
            settings_redirect('account');
        }

        $passwordQuery = $pdo->prepare('SELECT password_hash FROM users WHERE id = :user_id');
        $passwordQuery->execute(['user_id' => $userId]);
        $passwordHash = $passwordQuery->fetchColumn();
        if (!is_string($passwordHash) || !password_verify($currentPassword, $passwordHash)) {
            set_flash('error', 'Your current password is incorrect.');
            settings_redirect('account');
        }

        try {
            $updateProfile = $pdo->prepare(
                'UPDATE users SET name = :name, email = :email WHERE id = :user_id'
            );
            $updateProfile->execute(['name' => $name, 'email' => $email, 'user_id' => $userId]);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                set_flash('error', 'That email address is already associated with an account.');
                settings_redirect('account');
            }

            throw $exception;
        }

        set_flash('success', 'Profile updated.');
        settings_redirect('account');
    }

    if ($action === 'update_timezone') {
        $timezone = post_string('timezone');
        if (!in_array($timezone, timezone_identifiers_list(), true)) {
            set_flash('error', 'Choose a valid time zone.');
            settings_redirect('preferences');
        }

        $updateTimezone = $pdo->prepare(
            'UPDATE user_preferences SET timezone = :timezone WHERE user_id = :user_id'
        );
        $updateTimezone->execute(['timezone' => $timezone, 'user_id' => $userId]);
        set_flash('success', 'Time zone updated.');
        settings_redirect('preferences');
    }

    if ($action === 'update_currency') {
        $currency = post_string('currency_code');
        if (!array_key_exists($currency, finance_currencies())) {
            set_flash('error', 'Choose a supported currency.');
            settings_redirect('preferences');
        }

        $updateCurrency = $pdo->prepare(
            'UPDATE user_preferences SET currency_code = :currency_code WHERE user_id = :user_id'
        );
        $updateCurrency->execute(['currency_code' => $currency, 'user_id' => $userId]);
        if ($updateCurrency->rowCount() === 0) {
            $checkPreference = $pdo->prepare(
                'SELECT user_id FROM user_preferences WHERE user_id = :user_id'
            );
            $checkPreference->execute(['user_id' => $userId]);
            if ($checkPreference->fetchColumn() === false) {
                throw new RuntimeException('Your main currency preference could not be saved.');
            }
        }
        set_flash('success', 'Main currency updated.');
        settings_redirect('preferences');
    }

    if ($action === 'update_theme') {
        $theme = post_string('theme');
        if (!in_array($theme, ['light', 'dark'], true)) {
            set_flash('error', 'Choose either light mode or dark mode.');
            settings_redirect('appearance');
        }

        $updateTheme = $pdo->prepare(
            'UPDATE user_preferences SET theme = :theme WHERE user_id = :user_id'
        );
        $updateTheme->execute(['theme' => $theme, 'user_id' => $userId]);
        set_flash('success', ucfirst($theme) . ' mode saved.');
        settings_redirect('appearance');
    }

    if ($action === 'change_password') {
        $currentPassword = post_string('current_password');
        $newPassword = post_string('new_password');
        $confirmation = post_string('password_confirmation');

        if ($currentPassword === '') {
            set_flash('error', 'Enter your current password.');
            settings_redirect('account');
        }
        if (mb_strlen($newPassword) < 12 || strlen($newPassword) > 4096) {
            set_flash('error', 'Your new password must be at least 12 characters.');
            settings_redirect('account');
        }
        if (!hash_equals($newPassword, $confirmation)) {
            set_flash('error', 'The new passwords do not match.');
            settings_redirect('account');
        }

        $passwordQuery = $pdo->prepare('SELECT password_hash FROM users WHERE id = :user_id');
        $passwordQuery->execute(['user_id' => $userId]);
        $passwordHash = $passwordQuery->fetchColumn();
        if (!is_string($passwordHash) || !password_verify($currentPassword, $passwordHash)) {
            set_flash('error', 'Your current password is incorrect.');
            settings_redirect('account');
        }

        $updatePassword = $pdo->prepare(
            'UPDATE users SET password_hash = :password_hash WHERE id = :user_id'
        );
        $updatePassword->execute([
            'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
            'user_id' => $userId,
        ]);
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        set_flash('success', 'Password changed successfully.');
        settings_redirect('account');
    }

    http_response_code(400);
    exit('The requested settings action is not supported.');
}
