<?php

declare(strict_types=1);

function handle_data_export(PDO $pdo, ?array $user, string $method): void
{
    if ($user === null) {
        redirect('/login');
    }

    if ($method !== 'GET') {
        http_response_code(405);
        header('Allow: GET');
        return;
    }

    $userId = (int) $user['id'];
    $export = [
        'format' => 'LifeOS JSON export',
        'version' => 1,
        'exported_at' => date(DATE_ATOM),
        'account' => [
            'name' => $user['name'],
            'email' => $user['email'],
        ],
    ];

    $preferences = $pdo->prepare(
        'SELECT timezone, locale, currency_code, theme
         FROM user_preferences WHERE user_id = :user_id'
    );
    $preferences->execute(['user_id' => $userId]);
    $export['preferences'] = $preferences->fetch();

    $queries = [
        'task_categories' => 'SELECT id, name, created_at
                              FROM task_categories WHERE user_id = :user_id ORDER BY id',
        'tasks' => 'SELECT id, category_id, title, description, due_date, priority, status,
                           completed_at, recurrence, recurrence_day_of_month, created_at, updated_at
                    FROM tasks WHERE user_id = :user_id ORDER BY id',
        'events' => 'SELECT id, task_id, title, description, all_day, start_at_utc, end_at_utc,
                            start_date, end_date, created_at, updated_at
                     FROM events WHERE user_id = :user_id ORDER BY id',
        'learning_goals' => 'SELECT id, subject, title, description, target_date, progress,
                                    status, completed_at, created_at, updated_at
                             FROM learning_goals WHERE user_id = :user_id ORDER BY id',
        'learning_sessions' => 'SELECT id, goal_id, session_date, duration_minutes, notes, created_at
                                FROM learning_sessions WHERE user_id = :user_id ORDER BY id',
        'career_opportunities' => 'SELECT id, company, role_title, opportunity_type, location, status,
                                          date_applied, follow_up_date, url, notes, created_at, updated_at
                                   FROM career_opportunities WHERE user_id = :user_id ORDER BY id',
        'finance_transactions' => 'SELECT id, transaction_type, category, title, amount,
                                          transaction_date, notes, created_at, updated_at
                                   FROM finance_transactions WHERE user_id = :user_id ORDER BY id',
    ];

    foreach ($queries as $key => $sql) {
        $statement = $pdo->prepare($sql);
        $statement->execute(['user_id' => $userId]);
        $export[$key] = $statement->fetchAll();
    }

    $json = json_encode(
        $export,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
    );
    header('Content-Type: application/json; charset=UTF-8');
    header('Content-Disposition: attachment; filename="lifeos-backup-' . date('Y-m-d') . '.json"');
    header('Content-Length: ' . strlen($json));
    echo $json;
}

function handle_reminders(PDO $pdo, ?array $user, string $method, ?DateTimeZone $timezone): void
{
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');

    if ($user === null) {
        http_response_code(401);
        echo json_encode(['error' => 'Sign in to check reminders.'], JSON_THROW_ON_ERROR);
        return;
    }

    if ($method !== 'GET') {
        http_response_code(405);
        header('Allow: GET');
        echo json_encode(['error' => 'This endpoint only accepts GET requests.'], JSON_THROW_ON_ERROR);
        return;
    }

    if ($timezone === null) {
        throw new RuntimeException('Your time zone could not be loaded for reminders.');
    }

    $now = new DateTimeImmutable('now', $timezone);
    $utc = new DateTimeZone('UTC');
    $utcNow = $now->setTimezone($utc);
    $utcWindowEnd = $now->modify('+15 minutes')->setTimezone($utc);
    $userId = (int) $user['id'];
    $items = [];

    $tasks = $pdo->prepare(
        "SELECT id, title FROM tasks
         WHERE user_id = :user_id AND status = 'pending' AND due_date = :today
         ORDER BY FIELD(priority, 'high', 'medium', 'low'), id DESC
         LIMIT 50"
    );
    $tasks->execute(['user_id' => $userId, 'today' => $now->format('Y-m-d')]);
    foreach ($tasks->fetchAll() as $task) {
        $items[] = [
            'id' => 'task-' . (int) $task['id'] . '-' . $now->format('Y-m-d'),
            'title' => 'Task due today',
            'body' => $task['title'],
        ];
    }

    $events = $pdo->prepare(
        'SELECT id, title, start_at_utc
         FROM events
         WHERE user_id = :user_id AND all_day = 0
           AND start_at_utc >= :utc_now AND start_at_utc <= :utc_window_end
         ORDER BY start_at_utc ASC
         LIMIT 50'
    );
    $events->execute([
        'user_id' => $userId,
        'utc_now' => $utcNow->format('Y-m-d H:i:s'),
        'utc_window_end' => $utcWindowEnd->format('Y-m-d H:i:s'),
    ]);
    foreach ($events->fetchAll() as $event) {
        $eventStart = (new DateTimeImmutable($event['start_at_utc'], $utc))->setTimezone($timezone);
        $items[] = [
            'id' => 'event-' . (int) $event['id'],
            'title' => 'Upcoming event',
            'body' => $event['title'] . ' · Starts at ' . $eventStart->format('g:i A'),
        ];
    }

    echo json_encode(['items' => $items], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}
