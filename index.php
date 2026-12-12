<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require_once dirname(__DIR__) . '/app/Controllers/TasksController.php';
require_once dirname(__DIR__) . '/app/Controllers/CalendarController.php';
require_once dirname(__DIR__) . '/app/Controllers/LearningController.php';
require_once dirname(__DIR__) . '/app/Controllers/CareerController.php';
require_once dirname(__DIR__) . '/app/Controllers/FinanceController.php';
require_once dirname(__DIR__) . '/app/Controllers/ReportsController.php';
require_once dirname(__DIR__) . '/app/Controllers/SettingsController.php';
require_once dirname(__DIR__) . '/app/Controllers/SearchController.php';
require_once dirname(__DIR__) . '/app/Controllers/DataController.php';

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$requestPath = is_string($requestPath) ? $requestPath : '/';
$basePath = app_base_path();

if ($basePath !== '') {
    if ($requestPath !== $basePath && !str_starts_with($requestPath, $basePath . '/')) {
        $requestPath = '';
    } else {
        $requestPath = substr($requestPath, strlen($basePath));
    }
}

$path = rtrim($requestPath, '/');
$path = $path === '' ? '/' : $path;
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';
$user = current_user($pdo);
$timezoneName = null;
$userTimezone = null;
$userCurrency = null;
$userTheme = null;
if ($user !== null) {
    $timezoneStatement = $pdo->prepare(
        'SELECT timezone, currency_code, theme FROM user_preferences WHERE user_id = :user_id'
    );
    $timezoneStatement->execute(['user_id' => $user['id']]);
    $preferences = $timezoneStatement->fetch();
    $timezoneName = $preferences['timezone'];
    $userCurrency = $preferences['currency_code'];
    $userTheme = $preferences['theme'];
    $user['theme'] = $userTheme;
    if (!is_string($timezoneName) || !in_array($timezoneName, timezone_identifiers_list(), true)) {
        throw new RuntimeException('Your saved time zone is invalid. Update your calendar time zone and try again.');
    }

    $userTimezone = new DateTimeZone($timezoneName);
    date_default_timezone_set($timezoneName);
}

if ($path === '/setup') {
    if (!in_array($remoteAddress, ['127.0.0.1', '::1'], true)) {
        http_response_code(404);
        render_view('not-found.php', [], $user);
        exit;
    }

    $setupStatement = $pdo->query('SELECT setup_complete FROM app_setup WHERE id = 1');
    $setupComplete = (bool) $setupStatement->fetchColumn();
    if ($setupComplete) {
        redirect('/login');
    }

    if ($method === 'POST') {
        $name = trim(post_string('name'));
        $email = strtolower(trim(post_string('email')));
        $password = post_string('password');
        $confirmation = post_string('password_confirmation');

        if (!verify_csrf_token()) {
            http_response_code(403);
            render_view('setup.php', [
                'error' => 'This form expired. Reload the page and try again.',
                'name' => $name,
                'email' => $email,
            ]);
            exit;
        }

        if ($name === '' || mb_strlen($name) > 100) {
            $error = 'Enter a name of 1 to 100 characters.';
        } elseif (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $error = 'Enter a valid email address.';
        } elseif (mb_strlen($password) < 12) {
            $error = 'Your password must be at least 12 characters.';
        } elseif (!hash_equals($password, $confirmation)) {
            $error = 'The passwords do not match.';
        }

        if (isset($error)) {
            http_response_code(422);
            render_view('setup.php', [
                'error' => $error,
                'name' => $name,
                'email' => $email,
            ]);
            exit;
        }

        $pdo->beginTransaction();
        try {
            $lockStatement = $pdo->query('SELECT setup_complete FROM app_setup WHERE id = 1 FOR UPDATE');
            if ((bool) $lockStatement->fetchColumn()) {
                $pdo->rollBack();
                redirect('/login');
            }

            $createUser = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash) VALUES (:name, :email, :password_hash)'
            );
            $createUser->execute([
                'name' => $name,
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            $userId = (int) $pdo->lastInsertId();

            $createPreferences = $pdo->prepare(
                'INSERT INTO user_preferences (user_id) VALUES (:user_id)'
            );
            $createPreferences->execute(['user_id' => $userId]);
            $pdo->exec('UPDATE app_setup SET setup_complete = 1 WHERE id = 1');
            $pdo->commit();
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($exception->getCode() === '23000') {
                http_response_code(422);
                render_view('setup.php', [
                    'error' => 'An account with that email address already exists.',
                    'name' => $name,
                    'email' => $email,
                ]);
                exit;
            }

            throw $exception;
        }

        set_flash('success', 'Your account is ready. Sign in to continue.');
        redirect('/login');
    }

    if ($method !== 'GET') {
        http_response_code(405);
        header('Allow: GET, POST');
        exit;
    }

    render_view('setup.php');
    exit;
}

if ($path === '/register') {
    if ($user !== null) {
        redirect('/');
    }

    if ($method === 'POST') {
        $name = trim(post_string('name'));
        $email = strtolower(trim(post_string('email')));
        $password = post_string('password');
        $confirmation = post_string('password_confirmation');

        if (!verify_csrf_token()) {
            http_response_code(403);
            render_view('register.php', [
                'error' => 'This form expired. Reload the page and try again.',
                'name' => $name,
                'email' => $email,
            ]);
            exit;
        }

        if ($name === '' || mb_strlen($name) > 100) {
            $error = 'Enter a name of 1 to 100 characters.';
        } elseif (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $error = 'Enter a valid email address.';
        } elseif (mb_strlen($password) < 12) {
            $error = 'Your password must be at least 12 characters.';
        } elseif (!hash_equals($password, $confirmation)) {
            $error = 'The passwords do not match.';
        }

        if (isset($error)) {
            http_response_code(422);
            render_view('register.php', ['error' => $error, 'name' => $name, 'email' => $email]);
            exit;
        }

        $pdo->beginTransaction();
        try {
            $createUser = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash) VALUES (:name, :email, :password_hash)'
            );
            $createUser->execute([
                'name' => $name,
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            $userId = (int) $pdo->lastInsertId();
            $createPreferences = $pdo->prepare(
                'INSERT INTO user_preferences (user_id) VALUES (:user_id)'
            );
            $createPreferences->execute(['user_id' => $userId]);
            $pdo->commit();
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($exception->getCode() === '23000') {
                http_response_code(422);
                render_view('register.php', [
                    'error' => 'An account with that email address already exists.',
                    'name' => $name,
                    'email' => $email,
                ]);
                exit;
            }
            throw $exception;
        }

        set_flash('success', 'Your account is ready. Sign in to continue.');
        redirect('/login');
    }

    if ($method !== 'GET') {
        http_response_code(405);
        header('Allow: GET, POST');
        exit;
    }

    render_view('register.php');
    exit;
}

if ($path === '/login') {
    if ($user !== null) {
        redirect('/');
    }

    if ($method === 'POST') {
        $email = strtolower(trim(post_string('email')));
        $password = post_string('password');

        if (!verify_csrf_token()) {
            http_response_code(403);
            render_view('login.php', [
                'error' => 'This form expired. Reload the page and try again.',
                'email' => $email,
            ]);
            exit;
        }

        $account = false;
        if (strlen($email) <= 254) {
            $statement = $pdo->prepare(
                'SELECT id, password_hash FROM users WHERE email = :email AND is_active = 1'
            );
            $statement->execute(['email' => $email]);
            $account = $statement->fetch();
        }

        if ($account === false || !password_verify($password, $account['password_hash'])) {
            http_response_code(422);
            render_view('login.php', [
                'error' => 'The email or password is incorrect.',
                'email' => $email,
            ]);
            exit;
        }

        $updateLogin = $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
        $updateLogin->execute(['id' => $account['id']]);
        session_regenerate_id(true);
        $_SESSION = [
            'user_id' => (int) $account['id'],
            'csrf_token' => bin2hex(random_bytes(32)),
        ];
        redirect('/');
    }

    if ($method !== 'GET') {
        http_response_code(405);
        header('Allow: GET, POST');
        exit;
    }

    render_view('login.php', [], null, take_flash());
    exit;
}

if ($path === '/logout') {
    if ($method !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit;
    }

    if (!verify_csrf_token()) {
        http_response_code(403);
        exit('The sign-out form expired. Return to the app and try again.');
    }

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'],
        ]);
    }
    session_destroy();
    redirect('/');
}

if ($path === '/tasks') {
    handle_tasks($pdo, $user, $method, $path);
    exit;
}

if ($path === '/calendar') {
    handle_calendar($pdo, $user, $method);
    exit;
}

if ($path === '/learning') {
    handle_learning($pdo, $user, $method);
    exit;
}

if ($path === '/career') {
    handle_career($pdo, $user, $method);
    exit;
}

if ($path === '/finance') {
    handle_finance($pdo, $user, $method);
    exit;
}

if ($path === '/reports') {
    handle_reports($pdo, $user, $method);
    exit;
}

if ($path === '/settings') {
    handle_settings($pdo, $user, $method);
    exit;
}

if ($path === '/search') {
    handle_search($pdo, $user, $method, $userTimezone);
    exit;
}

if ($path === '/export') {
    handle_data_export($pdo, $user, $method);
    exit;
}

if ($path === '/api/reminders') {
    handle_reminders($pdo, $user, $method, $userTimezone);
    exit;
}

if ($path === '/' && $method === 'GET') {
    if ($user === null) {
        $setupComplete = (bool) $pdo->query(
            'SELECT setup_complete FROM app_setup WHERE id = 1'
        )->fetchColumn();
        $canCreateAccount = !$setupComplete
            && in_array($remoteAddress, ['127.0.0.1', '::1'], true);
        render_view(
            'landing.php',
            ['landingPage' => true, 'canCreateAccount' => $canCreateAccount],
            null,
            take_flash()
        );
        exit;
    }

    $userId = (int) $user['id'];
    $today = date('Y-m-d');
    $todayStatement = $pdo->prepare(
        "SELECT id, title, due_date, priority
         FROM tasks
         WHERE user_id = :user_id AND status = 'pending' AND due_date = :today
         ORDER BY FIELD(priority, 'high', 'medium', 'low'), id DESC
         LIMIT 5"
    );
    $todayStatement->execute(['user_id' => $userId, 'today' => $today]);
    $upcomingStatement = $pdo->prepare(
        "SELECT id, title, due_date, priority
         FROM tasks
         WHERE user_id = :user_id AND status = 'pending' AND due_date > :today
         ORDER BY due_date ASC, FIELD(priority, 'high', 'medium', 'low')
         LIMIT 5"
    );
    $upcomingStatement->execute(['user_id' => $userId, 'today' => $today]);
    $upcomingCountStatement = $pdo->prepare(
        "SELECT COUNT(*) FROM tasks
         WHERE user_id = :user_id AND status = 'pending' AND due_date > :today"
    );
    $upcomingCountStatement->execute(['user_id' => $userId, 'today' => $today]);
    $pendingCountStatement = $pdo->prepare(
        "SELECT COUNT(*) FROM tasks WHERE user_id = :user_id AND status = 'pending'"
    );
    $pendingCountStatement->execute(['user_id' => $userId]);
    $todayCountStatement = $pdo->prepare(
        "SELECT COUNT(*) FROM tasks
         WHERE user_id = :user_id AND status = 'pending' AND due_date = :today"
    );
    $todayCountStatement->execute(['user_id' => $userId, 'today' => $today]);
    $localNow = new DateTimeImmutable('now', $userTimezone);
    $upcomingEventsStatement = $pdo->prepare(
        'SELECT id, title, all_day, start_at_utc, end_at_utc, start_date, end_date
         FROM events
         WHERE user_id = :user_id
           AND (
                (all_day = 1 AND end_date >= :local_today)
                OR
                (all_day = 0 AND end_at_utc > :utc_now)
           )
         ORDER BY
            CASE WHEN all_day = 1 THEN CONCAT(start_date, \' 00:00:00\') ELSE start_at_utc END ASC
         LIMIT 5'
    );
    $upcomingEventsStatement->execute([
        'user_id' => $userId,
        'local_today' => $localNow->format('Y-m-d'),
        'utc_now' => $localNow->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
    ]);
    $upcomingEventsCountStatement = $pdo->prepare(
        'SELECT COUNT(*) FROM events
         WHERE user_id = :user_id
           AND (
                (all_day = 1 AND end_date >= :local_today)
                OR
                (all_day = 0 AND end_at_utc > :utc_now)
           )'
    );
    $upcomingEventsCountStatement->execute([
        'user_id' => $userId,
        'local_today' => $localNow->format('Y-m-d'),
        'utc_now' => $localNow->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
    ]);
    $upcomingEvents = [];
    foreach ($upcomingEventsStatement->fetchAll() as $event) {
        $event['display_start'] = (bool) $event['all_day']
            ? 'All day'
            : (new DateTimeImmutable($event['start_at_utc'], new DateTimeZone('UTC')))
                ->setTimezone($userTimezone)
                ->format('M j · H:i');
        $upcomingEvents[] = $event;
    }
    $learningSummaryStatement = $pdo->prepare(
        "SELECT COUNT(*) AS active_goals,
                COALESCE(ROUND(AVG(progress)), 0) AS average_progress
         FROM learning_goals
         WHERE user_id = :user_id AND status = 'active'"
    );
    $learningSummaryStatement->execute(['user_id' => $userId]);
    $learningSummary = $learningSummaryStatement->fetch();
    $learningSessionsStatement = $pdo->prepare(
        'SELECT COALESCE(SUM(duration_minutes), 0)
         FROM learning_sessions
         WHERE user_id = :user_id
           AND session_date >= :month_start
           AND session_date <= :today'
    );
    $learningSessionsStatement->execute([
        'user_id' => $userId,
        'month_start' => $localNow->modify('first day of this month')->format('Y-m-d'),
        'today' => $localNow->format('Y-m-d'),
    ]);
    $careerSummaryStatement = $pdo->prepare(
        "SELECT SUM(status IN ('saved', 'applied', 'interview', 'offer')) AS active_count,
                SUM(status = 'interview') AS interview_count,
                SUM(status = 'offer') AS offer_count,
                SUM(status IN ('saved', 'applied', 'interview', 'offer')
                    AND follow_up_date IS NOT NULL AND follow_up_date <= :today) AS follow_up_count
         FROM career_opportunities
         WHERE user_id = :user_id"
    );
    $careerSummaryStatement->execute(['user_id' => $userId, 'today' => $localNow->format('Y-m-d')]);
    $careerSummary = $careerSummaryStatement->fetch();
    $careerFollowUpsStatement = $pdo->prepare(
        "SELECT id, company, role_title, follow_up_date
         FROM career_opportunities
         WHERE user_id = :user_id
           AND status IN ('saved', 'applied', 'interview', 'offer')
           AND follow_up_date IS NOT NULL
           AND follow_up_date <= :through_date
         ORDER BY follow_up_date ASC
         LIMIT 4"
    );
    $careerFollowUpsStatement->execute([
        'user_id' => $userId,
        'through_date' => $localNow->modify('+7 days')->format('Y-m-d'),
    ]);
    $financeSummaryStatement = $pdo->prepare(
        "SELECT COALESCE(SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END), 0.00) AS income_total,
                COALESCE(SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END), 0.00) AS expense_total
         FROM finance_transactions
         WHERE user_id = :user_id
           AND transaction_date >= :month_start AND transaction_date <= :today"
    );
    $financeSummaryStatement->execute([
        'user_id' => $userId,
        'month_start' => $localNow->modify('first day of this month')->format('Y-m-d'),
        'today' => $localNow->format('Y-m-d'),
    ]);
    $financeSummary = $financeSummaryStatement->fetch();

    render_view('dashboard.php', [
        'todayTasks' => $todayStatement->fetchAll(),
        'upcomingTasks' => $upcomingStatement->fetchAll(),
        'upcomingCount' => (int) $upcomingCountStatement->fetchColumn(),
        'upcomingEvents' => $upcomingEvents,
        'upcomingEventsCount' => (int) $upcomingEventsCountStatement->fetchColumn(),
        'learningSummary' => $learningSummary,
        'learningMinutesThisMonth' => (int) $learningSessionsStatement->fetchColumn(),
        'careerSummary' => $careerSummary,
        'careerFollowUps' => $careerFollowUpsStatement->fetchAll(),
        'financeSummary' => $financeSummary,
        'userCurrency' => $userCurrency,
        'pendingCount' => (int) $pendingCountStatement->fetchColumn(),
        'todayCount' => (int) $todayCountStatement->fetchColumn(),
        'userTimezone' => $userTimezone,
    ], $user, take_flash());
    exit;
}

http_response_code(404);
render_view('not-found.php', [], $user);
