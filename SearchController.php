<?php

declare(strict_types=1);

function handle_search(PDO $pdo, ?array $user, string $method, ?DateTimeZone $timezone): void
{
    if ($user === null) {
        redirect('/login');
    }

    if ($method !== 'GET') {
        http_response_code(405);
        header('Allow: GET');
        return;
    }

    if ($timezone === null) {
        throw new RuntimeException('Your time zone could not be loaded for search.');
    }

    $query = trim(post_string_from_query('q'));
    $query = mb_substr($query, 0, 200);
    $results = [];

    if ($query !== '') {
        $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $query) . '%';

        $tasks = $pdo->prepare(
            "SELECT id, title, due_date, priority
             FROM tasks
             WHERE user_id = :user_id
               AND (title LIKE :title ESCAPE '!' OR description LIKE :description ESCAPE '!')
             ORDER BY status ASC, due_date IS NULL, due_date ASC, id DESC
             LIMIT 8"
        );
        $tasks->execute([
            'user_id' => $user['id'],
            'title' => $pattern,
            'description' => $pattern,
        ]);
        foreach ($tasks->fetchAll() as $task) {
            $detail = ucfirst($task['priority']) . ' priority';
            if ($task['due_date'] !== null) {
                $detail .= ' · Due ' . date('M j, Y', strtotime($task['due_date']));
            }
            $results[] = [
                'type' => 'Task',
                'title' => $task['title'],
                'detail' => $detail,
                'url' => '/tasks?edit=' . (int) $task['id'],
            ];
        }

        $events = $pdo->prepare(
            "SELECT id, title, all_day, start_at_utc, start_date
             FROM events
             WHERE user_id = :user_id
               AND (title LIKE :title ESCAPE '!' OR description LIKE :description ESCAPE '!')
             ORDER BY CASE WHEN all_day = 1 THEN start_date ELSE DATE(start_at_utc) END DESC, id DESC
             LIMIT 8"
        );
        $events->execute([
            'user_id' => $user['id'],
            'title' => $pattern,
            'description' => $pattern,
        ]);
        $utc = new DateTimeZone('UTC');
        foreach ($events->fetchAll() as $event) {
            $eventDate = (bool) $event['all_day']
                ? new DateTimeImmutable($event['start_date'], $timezone)
                : (new DateTimeImmutable($event['start_at_utc'], $utc))->setTimezone($timezone);
            $detail = (bool) $event['all_day']
                ? 'All-day calendar event · ' . $eventDate->format('M j, Y')
                : 'Calendar event · ' . $eventDate->format('M j, Y, g:i A');
            $results[] = [
                'type' => 'Calendar',
                'title' => $event['title'],
                'detail' => $detail,
                'url' => '/calendar',
            ];
        }

        $goals = $pdo->prepare(
            "SELECT id, subject, title, status
             FROM learning_goals
             WHERE user_id = :user_id
               AND (subject LIKE :subject ESCAPE '!'
                    OR title LIKE :title ESCAPE '!'
                    OR description LIKE :description ESCAPE '!')
             ORDER BY status ASC, updated_at DESC
             LIMIT 8"
        );
        $goals->execute([
            'user_id' => $user['id'],
            'subject' => $pattern,
            'title' => $pattern,
            'description' => $pattern,
        ]);
        foreach ($goals->fetchAll() as $goal) {
            $results[] = [
                'type' => 'Learning',
                'title' => $goal['title'],
                'detail' => $goal['subject'] . ' · ' . ucfirst($goal['status']),
                'url' => '/learning',
            ];
        }

        $opportunities = $pdo->prepare(
            "SELECT id, company, role_title, status
             FROM career_opportunities
             WHERE user_id = :user_id
               AND (company LIKE :company ESCAPE '!'
                    OR role_title LIKE :role_title ESCAPE '!'
                    OR location LIKE :location ESCAPE '!'
                    OR notes LIKE :notes ESCAPE '!')
             ORDER BY updated_at DESC
             LIMIT 8"
        );
        $opportunities->execute([
            'user_id' => $user['id'],
            'company' => $pattern,
            'role_title' => $pattern,
            'location' => $pattern,
            'notes' => $pattern,
        ]);
        foreach ($opportunities->fetchAll() as $opportunity) {
            $results[] = [
                'type' => 'Career',
                'title' => $opportunity['role_title'],
                'detail' => $opportunity['company'] . ' · ' . ucfirst($opportunity['status']),
                'url' => '/career',
            ];
        }

        $transactions = $pdo->prepare(
            "SELECT id, title, category, transaction_type, transaction_date
             FROM finance_transactions
             WHERE user_id = :user_id
               AND (title LIKE :title ESCAPE '!'
                    OR category LIKE :category ESCAPE '!'
                    OR notes LIKE :notes ESCAPE '!')
             ORDER BY transaction_date DESC, id DESC
             LIMIT 8"
        );
        $transactions->execute([
            'user_id' => $user['id'],
            'title' => $pattern,
            'category' => $pattern,
            'notes' => $pattern,
        ]);
        foreach ($transactions->fetchAll() as $transaction) {
            $results[] = [
                'type' => 'Finance',
                'title' => $transaction['title'],
                'detail' => ucfirst($transaction['transaction_type']) . ' · '
                    . $transaction['category'] . ' · '
                    . date('M j, Y', strtotime($transaction['transaction_date'])),
                'url' => '/finance',
            ];
        }
    }

    render_view('search.php', ['query' => $query, 'results' => $results], $user);
}
