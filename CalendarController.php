<?php

declare(strict_types=1);

function calendar_timezone(PDO $pdo, int $userId): DateTimeZone
{
    $statement = $pdo->prepare(
        'SELECT timezone FROM user_preferences WHERE user_id = :user_id'
    );
    $statement->execute(['user_id' => $userId]);
    $timezoneName = $statement->fetchColumn();

    if (!is_string($timezoneName) || !in_array($timezoneName, timezone_identifiers_list(), true)) {
        throw new RuntimeException('Your saved time zone is invalid. Update your calendar time zone and try again.');
    }

    return new DateTimeZone($timezoneName);
}

function calendar_valid_date(string $value, DateTimeZone $timezone): ?DateTimeImmutable
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $timezone);
    $errors = DateTimeImmutable::getLastErrors();

    if (
        $date === false
        || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
        || $date->format('Y-m-d') !== $value
    ) {
        return null;
    }

    return $date;
}

function calendar_datetime_local(string $value, DateTimeZone $timezone): ?DateTimeImmutable
{
    $dateTime = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, $timezone);
    $errors = DateTimeImmutable::getLastErrors();

    if (
        $dateTime === false
        || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
        || $dateTime->format('Y-m-d\TH:i') !== $value
    ) {
        return null;
    }

    return $dateTime;
}

function calendar_view_data(
    PDO $pdo,
    int $userId,
    string $view,
    DateTimeImmutable $selectedDate,
    DateTimeZone $timezone
): array {
    $localStart = match ($view) {
        'week' => $selectedDate->modify('monday this week')->setTime(0, 0),
        'day' => $selectedDate->setTime(0, 0),
        default => $selectedDate->modify('first day of this month')->modify('monday this week')->setTime(0, 0),
    };

    if ($view === 'month') {
        $monthEnd = $selectedDate->modify('first day of next month')->setTime(0, 0);
        $daysAfterStart = (int) $localStart->diff($monthEnd)->format('%a');
        $gridDays = (int) (ceil($daysAfterStart / 7) * 7);
        $localEnd = $localStart->modify('+' . $gridDays . ' days');
    } elseif ($view === 'week') {
        $localEnd = $localStart->modify('+7 days');
    } else {
        $localEnd = $localStart->modify('+1 day');
    }

    $utc = new DateTimeZone('UTC');
    $utcStart = $localStart->setTimezone($utc)->format('Y-m-d H:i:s');
    $utcEnd = $localEnd->setTimezone($utc)->format('Y-m-d H:i:s');
    $eventStatement = $pdo->prepare(
        'SELECT events.id, events.task_id, events.title, events.description,
                events.all_day, events.start_at_utc, events.end_at_utc,
                events.start_date, events.end_date, tasks.title AS task_title
         FROM events
         LEFT JOIN tasks ON tasks.id = events.task_id AND tasks.user_id = events.user_id
         WHERE events.user_id = :user_id
           AND (
                (events.all_day = 1 AND events.start_date < :all_day_end
                    AND events.end_date >= :all_day_start)
                OR
                (events.all_day = 0 AND events.start_at_utc < :timed_end
                    AND events.end_at_utc > :timed_start)
           )
         ORDER BY events.all_day DESC, events.start_at_utc ASC, events.title ASC
         LIMIT 500'
    );
    $eventStatement->execute([
        'user_id' => $userId,
        'all_day_end' => $localEnd->format('Y-m-d'),
        'all_day_start' => $localStart->format('Y-m-d'),
        'timed_end' => $utcEnd,
        'timed_start' => $utcStart,
    ]);

    $eventsByDate = [];
    foreach ($eventStatement->fetchAll() as $event) {
        $eventStart = $event['all_day']
            ? calendar_valid_date($event['start_date'], $timezone)
            : (new DateTimeImmutable($event['start_at_utc'], $utc))->setTimezone($timezone);
        $eventEnd = $event['all_day']
            ? calendar_valid_date($event['end_date'], $timezone)
            : (new DateTimeImmutable($event['end_at_utc'], $utc))->setTimezone($timezone);

        if ($eventStart === null || $eventEnd === null) {
            throw new RuntimeException('A saved calendar event contains an invalid date.');
        }

        $event['display_start'] = $eventStart->format('H:i');
        $event['display_end'] = $eventEnd->format('H:i');
        $event['display_date'] = $eventStart->format('Y-m-d');

        for ($day = $localStart; $day < $localEnd; $day = $day->modify('+1 day')) {
            $nextDay = $day->modify('+1 day');
            $overlapsDay = (bool) $event['all_day']
                ? $eventStart <= $day && $eventEnd >= $day
                : $eventStart < $nextDay && $eventEnd > $day;

            if ($overlapsDay) {
                $eventsByDate[$day->format('Y-m-d')][] = $event;
            }
        }
    }

    $calendarDays = [];
    $today = new DateTimeImmutable('today', $timezone);
    for ($day = $localStart; $day < $localEnd; $day = $day->modify('+1 day')) {
        $dateKey = $day->format('Y-m-d');
        $calendarDays[] = [
            'date' => $day,
            'date_key' => $dateKey,
            'is_today' => $day->format('Y-m-d') === $today->format('Y-m-d'),
            'in_selected_month' => $day->format('Y-m') === $selectedDate->format('Y-m'),
            'events' => $eventsByDate[$dateKey] ?? [],
        ];
    }

    $tasksStatement = $pdo->prepare(
        "SELECT id, title, due_date FROM tasks
         WHERE user_id = :user_id AND status = 'pending'
         ORDER BY due_date IS NULL, due_date ASC, title ASC
         LIMIT 200"
    );
    $tasksStatement->execute(['user_id' => $userId]);
    $tasks = $tasksStatement->fetchAll();

    return [
        'view' => $view,
        'selectedDate' => $selectedDate,
        'todayDate' => new DateTimeImmutable('today', $timezone),
        'localStart' => $localStart,
        'localEnd' => $localEnd,
        'calendarDays' => $calendarDays,
        'tasks' => $tasks,
        'timezoneName' => $timezone->getName(),
    ];
}

function calendar_redirect(string $view, string $date, ?int $editId = null): never
{
    $query = ['view' => $view, 'date' => $date];
    if ($editId !== null) {
        $query['edit'] = $editId;
    }

    redirect('/calendar?' . http_build_query($query));
}

function handle_calendar(PDO $pdo, ?array $user, string $method): void
{
    if ($user === null) {
        redirect('/login');
    }

    $userId = (int) $user['id'];
    $timezone = calendar_timezone($pdo, $userId);

    if ($method === 'POST' && post_string('action') === 'sync_timezone') {
        header('Content-Type: application/json; charset=UTF-8');
        if (!verify_csrf_token()) {
            http_response_code(403);
            echo json_encode(['error' => 'The time zone update expired. Refresh the page and try again.']);
            return;
        }

        $timezoneName = post_string('timezone');
        if (!in_array($timezoneName, timezone_identifiers_list(), true)) {
            http_response_code(422);
            echo json_encode(['error' => 'The browser reported an invalid time zone.']);
            return;
        }

        $updateTimezone = $pdo->prepare(
            'UPDATE user_preferences SET timezone = :timezone WHERE user_id = :user_id'
        );
        $updateTimezone->execute(['timezone' => $timezoneName, 'user_id' => $userId]);
        echo json_encode(['updated' => $timezoneName !== $timezone->getName()]);
        return;
    }

    $view = post_string_from_query('view');
    if (!in_array($view, ['month', 'week', 'day'], true)) {
        $view = 'month';
    }

    $selectedDate = calendar_valid_date(post_string_from_query('date'), $timezone)
        ?? new DateTimeImmutable('today', $timezone);
    $dateKey = $selectedDate->format('Y-m-d');

    if ($method === 'GET') {
        $data = calendar_view_data($pdo, $userId, $view, $selectedDate, $timezone);
        $editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        $editingEvent = null;
        if ($editId !== false && $editId !== null) {
            $editStatement = $pdo->prepare(
                'SELECT id, task_id, title, description, all_day,
                        start_at_utc, end_at_utc, start_date, end_date
                 FROM events WHERE id = :id AND user_id = :user_id'
            );
            $editStatement->execute(['id' => $editId, 'user_id' => $userId]);
            $editingEvent = $editStatement->fetch();
            if ($editingEvent === false) {
                http_response_code(404);
                render_view('not-found.php', [], $user);
                return;
            }

            if (!(bool) $editingEvent['all_day']) {
                $utc = new DateTimeZone('UTC');
                $editingEvent['start_local'] = (new DateTimeImmutable($editingEvent['start_at_utc'], $utc))
                    ->setTimezone($timezone)->format('Y-m-d\TH:i');
                $editingEvent['end_local'] = (new DateTimeImmutable($editingEvent['end_at_utc'], $utc))
                    ->setTimezone($timezone)->format('Y-m-d\TH:i');
            }
        }

        render_view(
            'calendar.php',
            $data + ['editingEvent' => $editingEvent],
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

    if (post_string('action') === 'sync_timezone') {
        return;
    }

    if (!verify_csrf_token()) {
        http_response_code(403);
        exit('This form expired. Reload the page and try again.');
    }

    $action = post_string('action');
    if ($action === 'delete') {
        $eventId = filter_var(post_string('event_id'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($eventId === false) {
            http_response_code(422);
            exit('A valid event is required.');
        }

        $delete = $pdo->prepare('DELETE FROM events WHERE id = :id AND user_id = :user_id');
        $delete->execute(['id' => $eventId, 'user_id' => $userId]);
        if ($delete->rowCount() === 0) {
            http_response_code(404);
            render_view('not-found.php', [], $user);
            return;
        }

        set_flash('success', 'Event deleted.');
        calendar_redirect($view, $dateKey);
    }

    if ($action !== 'save') {
        http_response_code(400);
        exit('Unknown calendar action.');
    }

    $eventIdRaw = post_string('event_id');
    $eventId = $eventIdRaw === '' ? null : filter_var($eventIdRaw, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);
    $title = trim(post_string('title'));
    $description = trim(post_string('description'));
    $allDay = post_string('all_day') === '1';
    $startDate = post_string('start_date');
    $endDate = post_string('end_date');
    $startTime = post_string('start_time');
    $endTime = post_string('end_time');
    $taskIdRaw = post_string('task_id');
    $taskId = $taskIdRaw === '' ? null : filter_var($taskIdRaw, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);
    $errors = [];

    if ($title === '' || mb_strlen($title) > 180) {
        $errors[] = 'Enter an event title of 1 to 180 characters.';
    }
    if (mb_strlen($description) > 5000) {
        $errors[] = 'The description must be 5,000 characters or fewer.';
    }
    if ($eventId === false) {
        $errors[] = 'This event could not be identified.';
    } elseif ($eventId !== null) {
        $checkEvent = $pdo->prepare('SELECT id FROM events WHERE id = :id AND user_id = :user_id');
        $checkEvent->execute(['id' => $eventId, 'user_id' => $userId]);
        if ($checkEvent->fetchColumn() === false) {
            http_response_code(404);
            render_view('not-found.php', [], $user);
            return;
        }
    }

    if ($taskId === false) {
        $errors[] = 'Choose a valid linked task.';
    } elseif ($taskId !== null) {
        $checkTask = $pdo->prepare('SELECT id FROM tasks WHERE id = :id AND user_id = :user_id');
        $checkTask->execute(['id' => $taskId, 'user_id' => $userId]);
        if ($checkTask->fetchColumn() === false) {
            $errors[] = 'Choose one of your own tasks.';
        }
    }

    $start = null;
    $end = null;
    if ($allDay) {
        $start = calendar_valid_date($startDate, $timezone);
        $end = calendar_valid_date($endDate, $timezone);
        if ($start === null || $end === null) {
            $errors[] = 'Choose valid start and end dates.';
        } elseif ($end < $start) {
            $errors[] = 'The end date must be on or after the start date.';
        }
    } else {
        $start = calendar_datetime_local($startTime, $timezone);
        $end = calendar_datetime_local($endTime, $timezone);
        if ($start === null || $end === null) {
            $errors[] = 'Choose valid start and end times.';
        } elseif ($end <= $start) {
            $errors[] = 'The end time must be after the start time.';
        }
    }

    $returnView = post_string('return_view');
    if (!in_array($returnView, ['month', 'week', 'day'], true)) {
        $returnView = $view;
    }
    $returnDate = calendar_valid_date(post_string('return_date'), $timezone);
    if ($returnDate === null) {
        $returnDate = $selectedDate;
    }

    if ($errors !== []) {
        set_flash('error', implode(' ', $errors));
        calendar_redirect(
            $returnView,
            $returnDate->format('Y-m-d'),
            $eventId !== null && $eventId !== false ? $eventId : null
        );
    }

    $values = [
        'user_id' => $userId,
        'task_id' => $taskId,
        'title' => $title,
        'description' => $description,
        'all_day' => $allDay ? 1 : 0,
        'start_at_utc' => $allDay ? null : $start->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
        'end_at_utc' => $allDay ? null : $end->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
        'start_date' => $allDay ? $start->format('Y-m-d') : null,
        'end_date' => $allDay ? $end->format('Y-m-d') : null,
    ];

    if ($eventId === null) {
        $save = $pdo->prepare(
            'INSERT INTO events
                (user_id, task_id, title, description, all_day, start_at_utc, end_at_utc, start_date, end_date)
             VALUES
                (:user_id, :task_id, :title, :description, :all_day, :start_at_utc, :end_at_utc, :start_date, :end_date)'
        );
        $save->execute($values);
        set_flash('success', 'Event created.');
    } else {
        $values['id'] = $eventId;
        $save = $pdo->prepare(
            'UPDATE events
             SET task_id = :task_id, title = :title, description = :description,
                 all_day = :all_day, start_at_utc = :start_at_utc, end_at_utc = :end_at_utc,
                 start_date = :start_date, end_date = :end_date
             WHERE id = :id AND user_id = :user_id'
        );
        $save->execute($values);
        set_flash('success', 'Event updated.');
    }

    calendar_redirect($returnView, $returnDate->format('Y-m-d'));
}
