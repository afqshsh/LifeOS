<?php

$title = isset($title) && is_string($title) ? $title : 'LifeOS';
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$currentPath = is_string($currentPath) ? $currentPath : '/';
$basePath = app_base_path();
if ($basePath !== '' && str_starts_with($currentPath, $basePath)) {
    $currentPath = substr($currentPath, strlen($basePath));
}
$isTasksPage = $currentPath === '/tasks' || str_starts_with($currentPath, '/tasks/');
$isCalendarPage = $currentPath === '/calendar' || str_starts_with($currentPath, '/calendar/');
$isLearningPage = $currentPath === '/learning' || str_starts_with($currentPath, '/learning/');
$isCareerPage = $currentPath === '/career' || str_starts_with($currentPath, '/career/');
$isFinancePage = $currentPath === '/finance' || str_starts_with($currentPath, '/finance/');
$isReportsPage = $currentPath === '/reports' || str_starts_with($currentPath, '/reports/');
$isSettingsPage = $currentPath === '/settings' || str_starts_with($currentPath, '/settings/');
$isDashboardPage = $currentPath === '' || $currentPath === '/';
$isLandingPage = $user === null && ($landingPage ?? false) === true;
$moduleClass = $user === null
    ? ($isLandingPage ? 'landing-page' : 'auth-page')
    : ($isSettingsPage
        ? 'app-page module-settings'
        : ($isReportsPage
            ? 'app-page module-reports'
            : ($isFinancePage
                ? 'app-page module-finance'
                : ($isCareerPage
                    ? 'app-page module-career'
                    : ($isLearningPage
                        ? 'app-page module-learning'
                        : ($isCalendarPage
                            ? 'app-page module-calendar'
                            : ($isTasksPage ? 'app-page module-tasks' : 'app-page module-dashboard')))))));
$theme = $user !== null && ($user['theme'] ?? 'light') === 'dark' ? 'dark' : 'light';
$themeClass = $theme === 'dark' ? ' theme-dark' : '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="<?= e($theme) ?>">
    <meta name="theme-color" content="#526c61">
    <title><?= e($title) ?> · LifeOS</title>
    <link rel="manifest" href="<?= e(app_url('/manifest.webmanifest')) ?>">
    <link rel="icon" href="<?= e(app_url('/assets/icons/icon-192.png')) ?>" type="image/png">
    <link rel="apple-touch-icon" href="<?= e(app_url('/assets/icons/icon-192.png')) ?>">
    <link rel="stylesheet" href="<?= e(app_url('/assets/css/app.css?v=' . filemtime(__DIR__ . '/../../public/assets/css/app.css'))) ?>">
</head>
<body class="<?= e($moduleClass . $themeClass) ?>">
<?php if ($user !== null): ?>
    <div class="app-shell">
        <aside class="sidebar" aria-label="Main navigation">
            <a class="brand" href="<?= e(app_url('/')) ?>" aria-label="LifeOS home">
                <span class="brand-mark" aria-hidden="true">L</span>
                <span>LifeOS</span>
            </a>
            <button
                class="sidebar-toggle"
                type="button"
                aria-label="Open navigation"
                aria-expanded="false"
                aria-controls="primary-navigation"
                data-sidebar-toggle="mobile"
            >
                <svg class="sidebar-toggle-open" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                </svg>
                <svg class="sidebar-toggle-close" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                </svg>
            </button>
            <nav class="primary-nav" id="primary-navigation">
                <a class="nav-link<?= $isDashboardPage ? ' is-active' : '' ?>" href="<?= e(app_url('/')) ?>" <?= $isDashboardPage ? 'aria-current="page"' : '' ?>>
                    <span class="nav-indicator" aria-hidden="true"></span>
                    Dashboard
                </a>
                <a class="nav-link<?= $isTasksPage ? ' is-active' : '' ?>" href="<?= e(app_url('/tasks')) ?>" <?= $isTasksPage ? 'aria-current="page"' : '' ?>>
                    <span class="nav-indicator" aria-hidden="true"></span>
                    Tasks
                </a>
                <a class="nav-link<?= $isCalendarPage ? ' is-active' : '' ?>" href="<?= e(app_url('/calendar')) ?>" <?= $isCalendarPage ? 'aria-current="page"' : '' ?>>
                    <span class="nav-indicator" aria-hidden="true"></span>
                    Calendar
                </a>
                <a class="nav-link<?= $isLearningPage ? ' is-active' : '' ?>" href="<?= e(app_url('/learning')) ?>" <?= $isLearningPage ? 'aria-current="page"' : '' ?>>
                    <span class="nav-indicator" aria-hidden="true"></span>
                    Learning
                </a>
                <a class="nav-link<?= $isCareerPage ? ' is-active' : '' ?>" href="<?= e(app_url('/career')) ?>" <?= $isCareerPage ? 'aria-current="page"' : '' ?>>
                    <span class="nav-indicator" aria-hidden="true"></span>
                    Career
                </a>
                <a class="nav-link<?= $isFinancePage ? ' is-active' : '' ?>" href="<?= e(app_url('/finance')) ?>" <?= $isFinancePage ? 'aria-current="page"' : '' ?>>
                    <span class="nav-indicator" aria-hidden="true"></span>
                    Finance
                </a>
                <a class="nav-link<?= $isReportsPage ? ' is-active' : '' ?>" href="<?= e(app_url('/reports')) ?>" <?= $isReportsPage ? 'aria-current="page"' : '' ?>>
                    <span class="nav-indicator" aria-hidden="true"></span>
                    Reports
                </a>
                <a class="nav-link<?= $isSettingsPage ? ' is-active' : '' ?>" href="<?= e(app_url('/settings')) ?>" <?= $isSettingsPage ? 'aria-current="page"' : '' ?>>
                    <span class="nav-indicator" aria-hidden="true"></span>
                    Settings
                </a>
            </nav>
            <div class="sidebar-footer">
                <span class="user-avatar" aria-hidden="true"><?= e(mb_substr($user['name'], 0, 1)) ?></span>
                <span class="user-name"><?= e($user['name']) ?></span>
                <form action="<?= e(app_url('/logout')) ?>" method="post">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <button class="text-button" type="submit">Sign out</button>
                </form>
            </div>
        </aside>
        <div class="app-main">
            <header class="topbar">
                <button
                    class="sidebar-toggle desktop-sidebar-toggle"
                    type="button"
                    aria-label="Collapse sidebar"
                    aria-expanded="true"
                    aria-controls="primary-navigation"
                    data-sidebar-toggle="desktop"
                >
                    <svg class="sidebar-toggle-open" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                    <svg class="sidebar-toggle-close" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                </button>
                <a class="brand mobile-brand" href="<?= e(app_url('/')) ?>">LifeOS</a>
                <span class="topbar-date"><?= e(date('D, M j')) ?></span>
            </header>
            <main class="main-content">
                <?php if ($flash !== null): ?>
                    <div class="notice notice-<?= e((string) ($flash['type'] ?? 'info')) ?>" role="status">
                        <?= e((string) ($flash['message'] ?? '')) ?>
                    </div>
                <?php endif; ?>
                <?= $content ?>
            </main>
        </div>
    </div>
<?php else: ?>
    <?php if ($isLandingPage): ?>
    <main class="landing-shell">
        <?php if ($flash !== null): ?>
            <div class="notice notice-<?= e((string) ($flash['type'] ?? 'info')) ?>" role="status">
                <?= e((string) ($flash['message'] ?? '')) ?>
            </div>
        <?php endif; ?>
        <?= $content ?>
    </main>
    <?php else: ?>
    <main class="auth-shell">
        <a class="brand auth-brand" href="<?= e(app_url('/')) ?>" aria-label="LifeOS home">
            <span class="brand-mark" aria-hidden="true">L</span>
            <span>LifeOS</span>
        </a>
        <?php if ($flash !== null): ?>
            <div class="notice notice-<?= e((string) ($flash['type'] ?? 'info')) ?>" role="status">
                <?= e((string) ($flash['message'] ?? '')) ?>
            </div>
        <?php endif; ?>
        <?= $content ?>
        <p class="auth-footnote">A quieter place to organise your day.</p>
    </main>
    <?php endif; ?>
<?php endif; ?>
<script src="<?= e(app_url('/assets/js/app.js?v=' . filemtime(__DIR__ . '/../../public/assets/js/app.js'))) ?>" defer></script>
</body>
</html>
