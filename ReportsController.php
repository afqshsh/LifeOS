<?php

declare(strict_types=1);

function reports_valid_month(string $value): ?string
{
    if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $value) !== 1) {
        return null;
    }

    $month = DateTimeImmutable::createFromFormat('!Y-m', $value);
    return $month !== false && $month->format('Y-m') === $value ? $value : null;
}

function reports_page_data(PDO $pdo, int $userId, string $month): array
{
    $monthStart = $month . '-01';
    $nextMonthStart = (new DateTimeImmutable($monthStart))->modify('first day of next month')->format('Y-m-d');
    $monthEnd = (new DateTimeImmutable($nextMonthStart))->modify('-1 day')->format('Y-m-d');

    $taskQuery = $pdo->prepare(
        'SELECT
            SUM(created_at >= :created_start AND created_at < :created_end) AS created_count,
            SUM(completed_at >= :completed_start AND completed_at < :completed_end) AS completed_count
         FROM tasks
         WHERE user_id = :user_id'
    );
    $taskQuery->execute([
        'created_start' => $monthStart . ' 00:00:00',
        'created_end' => $nextMonthStart . ' 00:00:00',
        'completed_start' => $monthStart . ' 00:00:00',
        'completed_end' => $nextMonthStart . ' 00:00:00',
        'user_id' => $userId,
    ]);

    $learningQuery = $pdo->prepare(
        'SELECT COUNT(*) AS session_count,
                COALESCE(SUM(duration_minutes), 0) AS study_minutes,
                COUNT(DISTINCT goal_id) AS goal_count
         FROM learning_sessions
         WHERE user_id = :user_id
           AND session_date >= :month_start AND session_date <= :month_end'
    );
    $learningQuery->execute([
        'user_id' => $userId,
        'month_start' => $monthStart,
        'month_end' => $monthEnd,
    ]);

    $financeQuery = $pdo->prepare(
        "SELECT COALESCE(SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END), 0.00) AS income_total,
                COALESCE(SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END), 0.00) AS expense_total,
                COUNT(*) AS transaction_count
         FROM finance_transactions
         WHERE user_id = :user_id
           AND transaction_date >= :month_start AND transaction_date <= :month_end"
    );
    $financeQuery->execute([
        'user_id' => $userId,
        'month_start' => $monthStart,
        'month_end' => $monthEnd,
    ]);

    $expenseCategoryQuery = $pdo->prepare(
        "SELECT category, SUM(amount) AS total
         FROM finance_transactions
         WHERE user_id = :user_id AND transaction_type = 'expense'
           AND transaction_date >= :month_start AND transaction_date <= :month_end
         GROUP BY category
         ORDER BY total DESC, category ASC
         LIMIT 6"
    );
    $expenseCategoryQuery->execute([
        'user_id' => $userId,
        'month_start' => $monthStart,
        'month_end' => $monthEnd,
    ]);

    $careerQuery = $pdo->prepare(
        'SELECT COUNT(*) AS application_count,
                SUM(status = \'interview\') AS interview_count,
                SUM(status = \'offer\') AS offer_count
         FROM career_opportunities
         WHERE user_id = :user_id AND date_applied >= :month_start AND date_applied <= :month_end'
    );
    $careerQuery->execute([
        'user_id' => $userId,
        'month_start' => $monthStart,
        'month_end' => $monthEnd,
    ]);

    $careerStatusesQuery = $pdo->prepare(
        'SELECT status, COUNT(*) AS opportunity_count
         FROM career_opportunities
         WHERE user_id = :user_id AND date_applied >= :month_start AND date_applied <= :month_end
         GROUP BY status'
    );
    $careerStatusesQuery->execute([
        'user_id' => $userId,
        'month_start' => $monthStart,
        'month_end' => $monthEnd,
    ]);

    $currencyQuery = $pdo->prepare(
        'SELECT currency_code FROM user_preferences WHERE user_id = :user_id'
    );
    $currencyQuery->execute(['user_id' => $userId]);

    return [
        'month' => $month,
        'monthStart' => $monthStart,
        'monthEnd' => $monthEnd,
        'taskSummary' => $taskQuery->fetch(),
        'learningSummary' => $learningQuery->fetch(),
        'financeSummary' => $financeQuery->fetch(),
        'expenseCategories' => $expenseCategoryQuery->fetchAll(),
        'careerSummary' => $careerQuery->fetch(),
        'careerStatuses' => $careerStatusesQuery->fetchAll(),
        'currency' => (string) $currencyQuery->fetchColumn(),
    ];
}

function handle_reports(PDO $pdo, ?array $user, string $method): void
{
    if ($user === null) {
        redirect('/login');
    }
    if ($method !== 'GET') {
        http_response_code(405);
        header('Allow: GET');
        return;
    }

    $month = reports_valid_month(post_string_from_query('month')) ?? date('Y-m');
    render_view(
        'reports.php',
        reports_page_data($pdo, (int) $user['id'], $month),
        $user,
        take_flash()
    );
}
