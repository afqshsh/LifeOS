<?php

declare(strict_types=1);

function learning_valid_date(string $value): ?DateTimeImmutable
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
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

function learning_redirect(string $status = 'active', ?int $editId = null, ?int $sessionGoalId = null): never
{
    $query = ['status' => $status];
    if ($editId !== null) {
        $query['edit'] = $editId;
    }
    if ($sessionGoalId !== null) {
        $query['session_goal'] = $sessionGoalId;
    }

    redirect('/learning?' . http_build_query($query));
}

function learning_page_data(PDO $pdo, int $userId, string $status, string $search): array
{
    $goalQuery = $pdo->prepare(
        'SELECT goals.id, goals.subject, goals.title, goals.description,
                goals.target_date, goals.progress, goals.status, goals.completed_at,
                COALESCE(session_totals.session_count, 0) AS session_count,
                COALESCE(session_totals.total_minutes, 0) AS total_minutes,
                session_totals.last_session_date
         FROM learning_goals AS goals
         LEFT JOIN (
            SELECT goal_id, user_id, COUNT(*) AS session_count,
                   SUM(duration_minutes) AS total_minutes,
                   MAX(session_date) AS last_session_date
            FROM learning_sessions
            WHERE user_id = :session_user_id
            GROUP BY goal_id, user_id
         ) AS session_totals
           ON session_totals.goal_id = goals.id
           AND session_totals.user_id = goals.user_id
         WHERE goals.user_id = :goal_user_id
           AND goals.status = :status
           AND (
                :search_title = \'\'
                OR goals.title LIKE :title_pattern
                OR goals.subject LIKE :subject_pattern
                OR goals.description LIKE :description_pattern
           )
         ORDER BY goals.target_date IS NULL, goals.target_date ASC, goals.updated_at DESC
         LIMIT 100'
    );
    $searchPattern = '%' . $search . '%';
    $goalQuery->execute([
        'session_user_id' => $userId,
        'goal_user_id' => $userId,
        'status' => $status,
        'search_title' => $search,
        'title_pattern' => $searchPattern,
        'subject_pattern' => $searchPattern,
        'description_pattern' => $searchPattern,
    ]);

    $countsQuery = $pdo->prepare(
        "SELECT
            COUNT(CASE WHEN status = 'active' THEN 1 END) AS active_count,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) AS completed_count
         FROM learning_goals
         WHERE user_id = :user_id"
    );
    $countsQuery->execute(['user_id' => $userId]);

    $totalMinutesQuery = $pdo->prepare(
        'SELECT COALESCE(SUM(duration_minutes), 0)
         FROM learning_sessions
         WHERE user_id = :user_id'
    );
    $totalMinutesQuery->execute(['user_id' => $userId]);

    $recentSessionsQuery = $pdo->prepare(
        'SELECT sessions.id, sessions.goal_id, sessions.session_date,
                sessions.duration_minutes, sessions.notes,
                goals.title AS goal_title, goals.subject
         FROM learning_sessions AS sessions
         INNER JOIN learning_goals AS goals
           ON goals.id = sessions.goal_id AND goals.user_id = sessions.user_id
         WHERE sessions.user_id = :user_id
         ORDER BY sessions.session_date DESC, sessions.id DESC
         LIMIT 50'
    );
    $recentSessionsQuery->execute(['user_id' => $userId]);

    return [
        'goals' => $goalQuery->fetchAll(),
        'counts' => $countsQuery->fetch(),
        'totalMinutes' => (int) $totalMinutesQuery->fetchColumn(),
        'recentSessions' => $recentSessionsQuery->fetchAll(),
        'status' => $status,
        'search' => $search,
    ];
}

function handle_learning(PDO $pdo, ?array $user, string $method): void
{
    if ($user === null) {
        redirect('/login');
    }

    $userId = (int) $user['id'];
    $status = post_string_from_query('status');
    if (!in_array($status, ['active', 'completed'], true)) {
        $status = 'active';
    }

    if ($method === 'GET') {
        $search = trim(post_string_from_query('q'));
        if (mb_strlen($search) > 100) {
            $search = mb_substr($search, 0, 100);
        }
        $data = learning_page_data($pdo, $userId, $status, $search);

        $editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        $editingGoal = null;
        if ($editId !== false && $editId !== null) {
            $editQuery = $pdo->prepare(
                'SELECT id, subject, title, description, target_date, progress
                 FROM learning_goals WHERE id = :id AND user_id = :user_id'
            );
            $editQuery->execute(['id' => $editId, 'user_id' => $userId]);
            $editingGoal = $editQuery->fetch();
            if ($editingGoal === false) {
                http_response_code(404);
                render_view('not-found.php', [], $user);
                return;
            }
        }

        $sessionGoalId = filter_var($_GET['session_goal'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($sessionGoalId !== false && $sessionGoalId !== null) {
            $goalCheck = $pdo->prepare(
                'SELECT id FROM learning_goals WHERE id = :id AND user_id = :user_id AND status = \'active\''
            );
            $goalCheck->execute(['id' => $sessionGoalId, 'user_id' => $userId]);
            if ($goalCheck->fetchColumn() === false) {
                http_response_code(404);
                render_view('not-found.php', [], $user);
                return;
            }
        } else {
            $sessionGoalId = null;
        }

        render_view(
            'learning.php',
            $data + ['editingGoal' => $editingGoal, 'sessionGoalId' => $sessionGoalId],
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

    if ($action === 'save_goal') {
        $goalIdRaw = post_string('goal_id');
        $goalId = $goalIdRaw === '' ? null : filter_var($goalIdRaw, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        $subject = trim(post_string('subject'));
        $title = trim(post_string('title'));
        $description = trim(post_string('description'));
        $targetDate = trim(post_string('target_date'));
        $progressRaw = post_string('progress');
        $progress = filter_var($progressRaw, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0, 'max_range' => 100],
        ]);
        $errors = [];

        if ($subject === '' || mb_strlen($subject) > 80) {
            $errors[] = 'Enter a subject or skill of 1 to 80 characters.';
        }
        if ($title === '' || mb_strlen($title) > 180) {
            $errors[] = 'Enter a learning goal of 1 to 180 characters.';
        }
        if (mb_strlen($description) > 5000) {
            $errors[] = 'Notes must be 5,000 characters or fewer.';
        }
        if ($progress === false) {
            $errors[] = 'Progress must be a whole number from 0 to 100.';
        }
        if ($targetDate !== '' && learning_valid_date($targetDate) === null) {
            $errors[] = 'Choose a valid target date.';
        }
        if ($goalId === false) {
            $errors[] = 'This learning goal could not be identified.';
        } elseif ($goalId !== null) {
            $goalCheck = $pdo->prepare(
                'SELECT id FROM learning_goals WHERE id = :id AND user_id = :user_id'
            );
            $goalCheck->execute(['id' => $goalId, 'user_id' => $userId]);
            if ($goalCheck->fetchColumn() === false) {
                http_response_code(404);
                render_view('not-found.php', [], $user);
                return;
            }
        }

        if ($errors !== []) {
            set_flash('error', implode(' ', $errors));
            learning_redirect($status, $goalId !== null && $goalId !== false ? $goalId : null);
        }

        $values = [
            'user_id' => $userId,
            'subject' => $subject,
            'title' => $title,
            'description' => $description,
            'target_date' => $targetDate === '' ? null : $targetDate,
            'progress' => (int) $progress,
        ];

        if ($goalId === null) {
            $save = $pdo->prepare(
                'INSERT INTO learning_goals (user_id, subject, title, description, target_date, progress)
                 VALUES (:user_id, :subject, :title, :description, :target_date, :progress)'
            );
            $save->execute($values);
            set_flash('success', 'Learning goal created.');
        } else {
            $values['id'] = $goalId;
            $save = $pdo->prepare(
                'UPDATE learning_goals
                 SET subject = :subject, title = :title, description = :description,
                     target_date = :target_date, progress = :progress
                 WHERE id = :id AND user_id = :user_id AND status = \'active\''
            );
            $save->execute($values);
            set_flash('success', 'Learning goal updated.');
        }

        learning_redirect('active');
    }

    if ($action === 'toggle_goal') {
        $goalId = filter_var(post_string('goal_id'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($goalId === false) {
            http_response_code(422);
            exit('A valid learning goal is required.');
        }

        $goalQuery = $pdo->prepare(
            'SELECT status FROM learning_goals WHERE id = :id AND user_id = :user_id'
        );
        $goalQuery->execute(['id' => $goalId, 'user_id' => $userId]);
        $currentStatus = $goalQuery->fetchColumn();
        if ($currentStatus === false) {
            http_response_code(404);
            render_view('not-found.php', [], $user);
            return;
        }

        if ($currentStatus === 'active') {
            $toggle = $pdo->prepare(
                'UPDATE learning_goals
                 SET status = \'completed\', progress = 100, completed_at = NOW()
                 WHERE id = :id AND user_id = :user_id'
            );
            $toggle->execute(['id' => $goalId, 'user_id' => $userId]);
            set_flash('success', 'Learning goal completed.');
            learning_redirect('completed');
        }

        $toggle = $pdo->prepare(
            'UPDATE learning_goals
             SET status = \'active\', completed_at = NULL
             WHERE id = :id AND user_id = :user_id'
        );
        $toggle->execute(['id' => $goalId, 'user_id' => $userId]);
        set_flash('success', 'Learning goal reopened.');
        learning_redirect('active');
    }

    if ($action === 'delete_goal') {
        $goalId = filter_var(post_string('goal_id'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($goalId === false) {
            http_response_code(422);
            exit('A valid learning goal is required.');
        }

        $delete = $pdo->prepare('DELETE FROM learning_goals WHERE id = :id AND user_id = :user_id');
        $delete->execute(['id' => $goalId, 'user_id' => $userId]);
        if ($delete->rowCount() === 0) {
            http_response_code(404);
            render_view('not-found.php', [], $user);
            return;
        }

        set_flash('success', 'Learning goal and its session history deleted.');
        learning_redirect($status);
    }

    if ($action === 'log_session') {
        $goalId = filter_var(post_string('goal_id'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        $sessionDate = trim(post_string('session_date'));
        $duration = filter_var(post_string('duration_minutes'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 1440],
        ]);
        $notes = trim(post_string('notes'));

        if ($goalId === false) {
            http_response_code(422);
            exit('A valid learning goal is required.');
        }

        $goalCheck = $pdo->prepare(
            'SELECT id FROM learning_goals
             WHERE id = :id AND user_id = :user_id AND status = \'active\''
        );
        $goalCheck->execute(['id' => $goalId, 'user_id' => $userId]);
        if ($goalCheck->fetchColumn() === false) {
            http_response_code(404);
            render_view('not-found.php', [], $user);
            return;
        }

        $errors = [];
        if (learning_valid_date($sessionDate) === null) {
            $errors[] = 'Choose a valid session date.';
        }
        if ($duration === false) {
            $errors[] = 'Session duration must be from 1 to 1,440 minutes.';
        }
        if (mb_strlen($notes) > 5000) {
            $errors[] = 'Session notes must be 5,000 characters or fewer.';
        }
        if ($errors !== []) {
            set_flash('error', implode(' ', $errors));
            learning_redirect('active', null, $goalId);
        }

        $saveSession = $pdo->prepare(
            'INSERT INTO learning_sessions
                (user_id, goal_id, session_date, duration_minutes, notes)
             VALUES
                (:user_id, :goal_id, :session_date, :duration_minutes, :notes)'
        );
        $saveSession->execute([
            'user_id' => $userId,
            'goal_id' => $goalId,
            'session_date' => $sessionDate,
            'duration_minutes' => $duration,
            'notes' => $notes,
        ]);
        set_flash('success', 'Learning session logged.');
        learning_redirect('active');
    }

    if ($action === 'delete_session') {
        $sessionId = filter_var(post_string('session_id'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($sessionId === false) {
            http_response_code(422);
            exit('A valid learning session is required.');
        }

        $deleteSession = $pdo->prepare(
            'DELETE FROM learning_sessions WHERE id = :id AND user_id = :user_id'
        );
        $deleteSession->execute(['id' => $sessionId, 'user_id' => $userId]);
        if ($deleteSession->rowCount() === 0) {
            http_response_code(404);
            render_view('not-found.php', [], $user);
            return;
        }

        set_flash('success', 'Learning session deleted.');
        $returnStatus = post_string('return_status');
        if (!in_array($returnStatus, ['active', 'completed'], true)) {
            $returnStatus = $status;
        }
        learning_redirect($returnStatus);
    }

    http_response_code(400);
    exit('Unknown learning action.');
}
