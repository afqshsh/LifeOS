<?php
$title = 'Settings';
$timezone = (string) ($preferences['timezone'] ?? '');
$currency = (string) ($preferences['currency_code'] ?? 'MYR');
$theme = (string) ($preferences['theme'] ?? 'light');
$sectionDetails = [
    'account' => [
        'eyebrow' => 'Account',
        'title' => 'Account Information',
        'description' => 'Update your name, email address, and password.',
    ],
    'preferences' => [
        'eyebrow' => 'Preferences',
        'title' => 'Preferences',
        'description' => 'Choose the time zone and main currency used by LifeOS.',
    ],
    'appearance' => [
        'eyebrow' => 'Appearance',
        'title' => 'Appearance',
        'description' => 'Choose a light or dark theme for LifeOS.',
    ],
    'data' => [
        'eyebrow' => 'Data & tools',
        'title' => 'Data & tools',
        'description' => 'Export a backup, enable browser reminders, or install LifeOS on this device.',
    ],
];
?>
<section class="page-heading settings-heading">
    <p class="eyebrow">Your account, your preferences</p>
    <h1>Settings</h1>
    <p class="page-intro"><?= $section !== '' ? e($sectionDetails[$section]['description']) : 'Manage your account and personalize your LifeOS experience.' ?></p>
</section>

<?php if ($section === ''): ?>
    <nav class="settings-menu" aria-label="Settings sections">
        <?php foreach ($sectionDetails as $sectionKey => $details): ?>
            <a class="settings-menu-card" href="<?= e(app_url('/settings?' . http_build_query(['section' => $sectionKey]))) ?>">
                <span class="settings-menu-icon" aria-hidden="true"><?= e(mb_substr($details['title'], 0, 1)) ?></span>
                <span class="settings-menu-copy">
                    <strong><?= e($details['title']) ?></strong>
                    <span><?= e($details['description']) ?></span>
                </span>
                <span class="settings-menu-arrow" aria-hidden="true">›</span>
            </a>
        <?php endforeach; ?>
    </nav>
<?php else: ?>
    <a class="settings-back-link" href="<?= e(app_url('/settings')) ?>">‹ <span>All settings</span></a>
    <section class="settings-section" aria-labelledby="settings-section-title">
        <div class="settings-section-heading">
            <p class="eyebrow"><?= e($sectionDetails[$section]['eyebrow']) ?></p>
            <h2 id="settings-section-title"><?= e($sectionDetails[$section]['title']) ?></h2>
        </div>
<div class="settings-grid">
    <?php if ($section === 'account'): ?>
    <section class="settings-card" aria-labelledby="profile-settings-title">
        <p class="eyebrow">Account</p>
        <h2 id="profile-settings-title">Profile details</h2>
        <p class="settings-description">Your name and email address are used for your LifeOS account.</p>
        <form class="form-stack settings-form" action="<?= e(app_url('/settings')) ?>" method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="update_profile">
            <label for="settings-name">Name</label>
            <input id="settings-name" name="name" type="text" maxlength="100" autocomplete="name" required value="<?= e($user['name']) ?>">
            <label for="settings-email">Email address</label>
            <input id="settings-email" name="email" type="email" maxlength="254" autocomplete="email" required value="<?= e($user['email']) ?>">
            <label for="profile-current-password">Current password <span class="optional-label">Required to save</span></label>
            <input id="profile-current-password" name="current_password" type="password" autocomplete="current-password" required>
            <button class="button button-primary" type="submit">Save profile</button>
        </form>
    </section>
    <?php endif; ?>

    <?php if ($section === 'preferences'): ?>
    <section class="settings-card" aria-labelledby="timezone-settings-title">
        <p class="eyebrow">Preferences</p>
        <h2 id="timezone-settings-title">Time zone</h2>
        <p class="settings-description">Calendar times and date-based summaries use your selected time zone.</p>
        <form class="form-stack settings-form" action="<?= e(app_url('/settings')) ?>" method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="update_timezone">
            <label for="settings-timezone">Your time zone</label>
            <select id="settings-timezone" name="timezone" required>
                <?php foreach ($timezones as $timezoneOption): ?>
                    <option value="<?= e($timezoneOption) ?>" <?= $timezone === $timezoneOption ? 'selected' : '' ?>><?= e(str_replace('_', ' ', $timezoneOption)) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="button button-primary" type="submit">Save time zone</button>
        </form>
    </section>
    <section class="settings-card" aria-labelledby="currency-settings-title">
        <p class="eyebrow">Finance</p>
        <h2 id="currency-settings-title">Main currency</h2>
        <p class="settings-description">Choose the currency used for Finance amounts and as the starting currency in the converter.</p>
        <form class="form-stack settings-form" action="<?= e(app_url('/settings')) ?>" method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="update_currency">
            <label for="settings-currency">Your main currency</label>
            <select id="settings-currency" name="currency_code" required>
                <?php foreach ($currencies as $code => $label): ?>
                    <option value="<?= e($code) ?>" <?= $currency === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="button button-primary" type="submit">Save main currency</button>
        </form>
        <p class="settings-footnote">Changing this preference does not convert existing Finance amounts.</p>
    </section>
    <?php endif; ?>

    <?php if ($section === 'appearance'): ?>
    <section class="settings-card" aria-labelledby="theme-settings-title">
        <p class="eyebrow">Appearance</p>
        <h2 id="theme-settings-title">Theme</h2>
        <p class="settings-description">Choose the look that feels comfortable. Your choice applies across LifeOS.</p>
        <form class="form-stack settings-form" action="<?= e(app_url('/settings')) ?>" method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="update_theme">
            <label for="settings-theme">Color theme</label>
            <select id="settings-theme" name="theme" required>
                <option value="light" <?= $theme === 'light' ? 'selected' : '' ?>>Light mode</option>
                <option value="dark" <?= $theme === 'dark' ? 'selected' : '' ?>>Dark mode</option>
            </select>
            <button class="button button-primary" type="submit">Save theme</button>
        </form>
    </section>
    <?php endif; ?>

    <?php if ($section === 'data'): ?>
    <section class="settings-card" aria-labelledby="export-settings-title">
        <p class="eyebrow">Backup</p>
        <h2 id="export-settings-title">Export your data</h2>
        <p class="settings-description">Download a JSON backup of your LifeOS records. Password hashes and session data are never included.</p>
        <a class="button button-primary" href="<?= e(app_url('/export')) ?>">Download JSON backup</a>
    </section>
    <section class="settings-card" aria-labelledby="reminder-settings-title">
        <p class="eyebrow">Notifications</p>
        <h2 id="reminder-settings-title">Browser reminders</h2>
        <p class="settings-description">While LifeOS is open, get a notification for tasks due today and calendar events starting within 15 minutes. Reminders do not run while the app is closed.</p>
        <button class="button button-primary" type="button" data-reminders-enable>Enable browser reminders</button>
        <p class="settings-footnote" data-reminders-status role="status">Reminders are off on this browser.</p>
    </section>
    <section class="settings-card" aria-labelledby="install-settings-title">
        <p class="eyebrow">This device</p>
        <h2 id="install-settings-title">Install LifeOS</h2>
        <p class="settings-description">Install LifeOS for an app-like shortcut on this device. Your private records still require an internet connection.</p>
        <button class="button button-primary" type="button" data-pwa-install hidden>Install LifeOS</button>
        <p class="settings-footnote" data-pwa-status role="status">Use your browser’s Install or Add to Home Screen option when available.</p>
    </section>
    <?php endif; ?>

    <?php if ($section === 'account'): ?>
    <section class="settings-card settings-password-card" aria-labelledby="password-settings-title">
        <p class="eyebrow">Security</p>
        <h2 id="password-settings-title">Change password</h2>
        <p class="settings-description">Use at least 12 characters. You’ll stay signed in after changing it.</p>
        <form class="form-stack settings-form" action="<?= e(app_url('/settings')) ?>" method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="change_password">
            <label for="password-current">Current password</label>
            <input id="password-current" name="current_password" type="password" autocomplete="current-password" required>
            <label for="password-new">New password</label>
            <input id="password-new" name="new_password" type="password" minlength="12" maxlength="4096" autocomplete="new-password" required>
            <label for="password-confirmation">Confirm new password</label>
            <input id="password-confirmation" name="password_confirmation" type="password" minlength="12" maxlength="4096" autocomplete="new-password" required>
            <button class="button button-primary" type="submit">Change password</button>
        </form>
    </section>
    <?php endif; ?>
</div>
    </section>
<?php endif; ?>
