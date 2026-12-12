<?php

declare(strict_types=1);

function tasks_next_due_date(string $dueDate, string $recurrence, ?int $monthlyDay): ?string
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate);
    $errors = DateTimeImmutable::getLastErrors();
    if (
        $date === false
        || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
        || $date->format('Y-m-d') !== $dueDate
    ) {
        throw new RuntimeException('A recurring task has an invalid due date.');
    }

    $today = new DateTimeImmutable('today');
    if ($recurrence === 'daily' || $recurrence === 'weekly') {
        $intervalDays = $recurrence === 'daily' ? 1 : 7;
        $steps = $date <= $today
            ? intdiv((int) $date->diff($today)->format('%a'), $intervalDays) + 1
            : 1;
        $nextDate = $date->modify('+' . ($steps * $intervalDays) . ' days');
        if ($nextDate === false) {
            return null;
        }

        return $nextDate->format('Y-m-d');
    }

    if ($recurrence !== 'monthly') {
        return null;
    }

    $dayOfMonth = $monthlyDay ?? (int) $date->format('j');
    if ($dayOfMonth < 1 || $dayOfMonth > 31) {
        throw new RuntimeException('A recurring task has an invalid monthly schedule.');
    }

    $monthsBetween = ((int) $today->format('Y') - (int) $date->format('Y')) * 12
        + (int) $today->format('n') - (int) $date->format('n');
    $monthsAhead = max(1, $monthsBetween);
    $nextDate = tasks_monthly_occurrence($date, $monthsAhead, $dayOfMonth);
    if ($nextDate === null) {
        return null;
    }
    if ($nextDate <= $today) {
        $nextDate = tasks_monthly_occurrence($date, $monthsAhead + 1, $dayOfMonth);
    }

    return $nextDate?->format('Y-m-d');
}

function tasks_monthly_occurrence(DateTimeImmutable $date, int $monthsAhead, int $dayOfMonth): ?DateTimeImmutable
{
    $monthStart = $date->modify('first day of this month');
    $monthStart = $monthStart === false ? false : $monthStart->modify('+' . $monthsAhead . ' months');
    if ($monthStart === false) {
        return null;
    }

    return $monthStart->setDate(
        (int) $monthStart->format('Y'),
        (int) $monthStart->format('n'),
        min($dayOfMonth, (int) $monthStart->format('t'))
    );
}

function tasks_view(PDO $pdo, int $userId, string $view, string $search, string $sort): array
{
    $where = ['tasks.user_id = :user_id'];
    $parameters = ['user_id' => $userId];
    $today = date('Y-m-d');

    if ($view === 'today') {
        $where[] = "tasks.status = 'pending' AND tasks.due_date = :today";
        $parameters['today'] = $today;
    } elseif ($view === 'upcoming') {
        $where[] = "tasks.status = 'pending' AND tasks.due_date >= :today";
        $parameters['today'] = $today;
    } elseif ($view === 'completed') {
        $where[] = "tasks.status = 'completed'";
    } elseif ($view === 'all') {
        $where[] = "tasks.status = 'pending'";
    } else {
        $view = 'all';
        $where[] = "tasks.status = 'pending'";
    }

    if ($search !== '') {
        $where[] = '(tasks.title LIKE :search_title OR tasks.description LIKE :search_description)';
        $parameters['search_title'] = '%' . $search . '%';
        $parameters['search_description'] = '%' . $search . '%';
    }

    $orderBy = match ($sort) {
        'created' => 'tasks.created_at DESC, tasks.id DESC',
        'priority' => "FIELD(tasks.priority, 'high', 'medium', 'low'), tasks.due_date IS NULL, tasks.due_date ASC, tasks.id DESC",
        default => 'tasks.due_date IS NULL, tasks.due_date ASC, tasks.id DESC',
    };

    $statement = $pdo->prepare(
        'SELECT tasks.id, tasks.title, tasks.description, tasks.due_date,
                tasks.priority, tasks.status, tasks.category_id, tasks.recurrence,
                task_categories.name AS category_name
         FROM tasks
         LEFT JOIN task_categories
            ON task_categories.id = tasks.category_id
            AND task_categories.user_id = tasks.user_id
         WHERE ' . implode(' AND ', $where) . '
         ORDER BY ' . $orderBy . '
         LIMIT 200'
    );
    $statement->execute($parameters);

    $countsStatement = $pdo->prepare(
        "SELECT
            COUNT(CASE WHEN status = 'pending' THEN 1 END) AS pending_count,
            COUNT(CASE WHEN status = 'pending' AND due_date = :today_due THEN 1 END) AS today_count,
            COUNT(CASE WHEN status = 'pending' AND due_date >= :upcoming_due THEN 1 END) AS upcoming_count,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) AS completed_count
         FROM tasks
         WHERE user_id = :user_id"
    );
    $countsStatement->execute([
        'today_due' => $today,
        'upcoming_due' => $today,
        'user_id' => $userId,
    ]);

    return [
        'tasks' => $statement->fetchAll(),
        'counts' => $countsStatement->fetch(),
        'view' => $view,
        'sort' => in_array($sort, ['due', 'created', 'priority'], true) ? $sort : 'due',
        'search' => $search,
    ];
}

function handle_tasks(PDO $pdo, ?array $user, string $method, string $path): void
{
    if ($user === null) {
        redirect('/login');
    }

    if ($path === '/tasks' && $method === 'GET') {
        $view = post_string_from_query('view');
        $search = trim(post_string_from_query('q'));
        $sort = post_string_from_query('sort');
        $editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        $editingTask = null;
        $categoriesStatement = $pdo->prepare(
            'SELECT id, name FROM task_categories WHERE user_id = :user_id ORDER BY name'
        );
        $categoriesStatement->execute(['user_id' => $user['id']]);
        $categories = $categoriesStatement->fetchAll();

        if ($editId !== false && $editId !== null) {
            $editStatement = $pdo->prepare(
                'SELECT id, title, description, due_date, priority, category_id,
                        recurrence, recurrence_day_of_month
                 FROM tasks WHERE id = :id AND user_id = :user_id'
            );
            $editStatement->execute(['id' => $editId, 'user_id' => $user['id']]);
            $editingTask = $editStatement->fetch();
            if ($editingTask === false) {
                http_response_code(404);
                render_view('not-found.php', [], $user);
                return;
            }
        }

        render_view(
            'tasks.php',
            tasks_view($pdo, (int) $user['id'], $view, $search, $sort)
                + ['categories' => $categories, 'editingTask' => $editingTask],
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

    $userId = (int) $user['id'];
    $action = post_string('action');

    if ($action === 'save') {
        $rawTaskId = post_string('task_id');
        $taskId = $rawTaskId === '' ? null : filter_var($rawTaskId, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        $title = trim(post_string('title'));
        $description = trim(post_string('description'));
        $dueDate = trim(post_string('due_date'));
        $priority = post_string('priority');
        $recurrence = post_string('recurrence');
        $categoryId = post_string('category_id');
        $errors = [];

        if ($title === '' || mb_strlen($title) > 180) {
            $errors[] = 'Enter a task title of 1 to 180 characters.';
        }
        if (mb_strlen($description) > 5000) {
            $errors[] = 'The description must be 5,000 characters or fewer.';
        }
        if (!in_array($priority, ['low', 'medium', 'high'], true)) {
            $errors[] = 'Choose a valid priority.';
        }
        if (!in_array($recurrence, ['none', 'daily', 'weekly', 'monthly'], true)) {
            $errors[] = 'Choose a valid task repetition schedule.';
        } elseif ($recurrence !== 'none' && $dueDate === '') {
            $errors[] = 'Recurring tasks need a due date.';
        }
        if ($dueDate !== '') {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate);
            $dateErrors = DateTimeImmutable::getLastErrors();
            if (
                $date === false
                || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
                || $date->format('Y-m-d') !== $dueDate
            ) {
                $errors[] = 'Choose a valid due date.';
            }
        }
        if ($categoryId !== '' && filter_var($categoryId, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]) === false) {
            $errors[] = 'Choose a valid category.';
        } elseif ($categoryId !== '') {
            $categoryCheck = $pdo->prepare(
                'SELECT id FROM task_categories WHERE id = :id AND user_id = :user_id'
            );
            $categoryCheck->execute(['id' => $categoryId, 'user_id' => $userId]);
            if ($categoryCheck->fetchColumn() === false) {
                $errors[] = 'Choose one of your task categories.';
            }
        }

        $existingTask = null;
        if ($taskId === false) {
            $errors[] = 'This task could not be identified.';
        } elseif ($taskId !== null) {
            $taskCheck = $pdo->prepare(
                'SELECT id, due_date, recurrence, recurrence_day_of_month
                 FROM tasks WHERE id = :id AND user_id = :user_id'
            );
            $taskCheck->execute(['id' => $taskId, 'user_id' => $userId]);
            $existingTask = $taskCheck->fetch();
            if ($existingTask === false) {
                http_response_code(404);
                render_view('not-found.php', [], $user);
                return;
            }
        }

        if ($errors !== []) {
            set_flash('error', implode(' ', $errors));
            redirect('/tasks' . ($taskId !== null && $taskId !== false ? '?edit=' . $taskId : ''));
        }

        $recurrenceDayOfMonth = null;
        if ($recurrence === 'monthly' && $dueDate !== '') {
            $recurrenceDayOfMonth = (int) substr($dueDate, 8, 2);
            if (
                $existingTask !== null
                && $existingTask['recurrence'] === 'monthly'
                && $existingTask['due_date'] === $dueDate
                && $existingTask['recurrence_day_of_month'] !== null
            ) {
                $recurrenceDayOfMonth = (int) $existingTask['recurrence_day_of_month'];
            }
        }

        $values = [
            'user_id' => $userId,
            'category_id' => $categoryId === '' ? null : (int) $categoryId,
            'title' => $title,
            'description' => $description,
            'due_date' => $dueDate === '' ? null : $dueDate,
            'priority' => $priority,
            'recurrence' => $recurrence,
            'recurrence_day_of_month' => $recurrenceDayOfMonth,
        ];

        if ($taskId === null) {
            $saveStatement = $pdo->prepare(
                'INSERT INTO tasks
                    (user_id, category_id, title, description, due_date, priority,
                     recurrence, recurrence_day_of_month)
                 VALUES
                    (:user_id, :category_id, :title, :description, :due_date, :priority,
                     :recurrence, :recurrence_day_of_month)'
            );
            $saveStatement->execute($values);
            set_flash('success', 'Task created.');
        } else {
            $values['id'] = $taskId;
            $saveStatement = $pdo->prepare(
                'UPDATE tasks
                 SET category_id = :category_id, title = :title, description = :description,
                     due_date = :due_date, priority = :priority, recurrence = :recurrence,
                     recurrence_day_of_month = :recurrence_day_of_month
                 WHERE id = :id AND user_id = :user_id'
            );
            $saveStatement->execute($values);
            set_flash('success', 'Task updated.');
        }

        redirect('/tasks');
    }

    if ($action === 'toggle' || $action === 'delete') {
        $taskId = filter_var(post_string('task_id'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($taskId === false) {
            http_response_code(422);
            exit('A valid task is required.');
        }

        if ($action === 'toggle') {
            $pdo->beginTransaction();
            try {
                $currentStatement = $pdo->prepare(
                    'SELECT id, title, description, category_id, status, due_date, priority,
                            recurrence, recurrence_day_of_month, recurrence_next_created_at
                     FROM tasks WHERE id = :id AND user_id = :user_id FOR UPDATE'
                );
                $currentStatement->execute(['id' => $taskId, 'user_id' => $userId]);
                $currentTask = $currentStatement->fetch();
                if ($currentTask === false) {
                    $pdo->rollBack();
                    http_response_code(404);
                    render_view('not-found.php', [], $user);
                    return;
                }

                $nextStatus = $currentTask['status'] === 'completed' ? 'pending' : 'completed';
                $toggleStatement = $pdo->prepare(
                    'UPDATE tasks SET status = :status, completed_at = :completed_at
                     WHERE id = :id AND user_id = :user_id'
                );
                $toggleStatement->execute([
                    'status' => $nextStatus,
                    'completed_at' => $nextStatus === 'completed' ? date('Y-m-d H:i:s') : null,
                    'id' => $taskId,
                    'user_id' => $userId,
                ]);
                $nextOccurrenceDate = null;
                if (
                    $nextStatus === 'completed'
                    && $currentTask['recurrence'] !== 'none'
                    && $currentTask['recurrence_next_created_at'] === null
                ) {
                    if (!is_string($currentTask['due_date'])) {
                        throw new RuntimeException('A recurring task is missing its due date.');
                    }
                    $nextOccurrenceDate = tasks_next_due_date(
                        $currentTask['due_date'],
                        $currentTask['recurrence'],
                        $currentTask['recurrence_day_of_month'] === null
                            ? null
                            : (int) $currentTask['recurrence_day_of_month']
                    );
                    if ($nextOccurrenceDate !== null) {
                        $createNext = $pdo->prepare(
                            'INSERT INTO tasks
                                (user_id, category_id, title, description, due_date, priority,
                                 recurrence, recurrence_day_of_month)
                             VALUES
                                (:user_id, :category_id, :title, :description, :due_date, :priority,
                                 :recurrence, :recurrence_day_of_month)'
                        );
                        $createNext->execute([
                            'user_id' => $userId,
                            'category_id' => $currentTask['category_id'],
                            'title' => $currentTask['title'],
                            'description' => $currentTask['description'],
                            'due_date' => $nextOccurrenceDate,
                            'priority' => $currentTask['priority'],
                            'recurrence' => $currentTask['recurrence'],
                            'recurrence_day_of_month' => $currentTask['recurrence_day_of_month'],
                        ]);
                        $markRecurrence = $pdo->prepare(
                            'UPDATE tasks SET recurrence_next_created_at = NOW()
                             WHERE id = :id AND user_id = :user_id'
                        );
                        $markRecurrence->execute(['id' => $taskId, 'user_id' => $userId]);
                    }
                }
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }

            if ($nextStatus === 'completed' && $nextOccurrenceDate !== null) {
                set_flash('success', 'Task completed. Next occurrence scheduled for ' . date('M j, Y', strtotime($nextOccurrenceDate)) . '.');
            } else {
                set_flash('success', $nextStatus === 'completed' ? 'Task completed.' : 'Task reopened.');
            }
        } else {
            $deleteStatement = $pdo->prepare('DELETE FROM tasks WHERE id = :id AND user_id = :user_id');
            $deleteStatement->execute(['id' => $taskId, 'user_id' => $userId]);
            if ($deleteStatement->rowCount() === 0) {
                http_response_code(404);
                render_view('not-found.php', [], $user);
                return;
            }
            set_flash('success', 'Task deleted.');
        }

        redirect('/tasks');
    }

    http_response_code(400);
    exit('Unknown task action.');
}

function post_string_from_query(string $key): string
{
    $value = $_GET[$key] ?? '';

    return is_string($value) ? $value : '';
}
