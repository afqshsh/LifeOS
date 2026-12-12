<?php

declare(strict_types=1);

function finance_currencies(): array
{
    return [
        'MYR' => 'MYR · Malaysian ringgit',
        'USD' => 'USD · US dollar',
        'SGD' => 'SGD · Singapore dollar',
        'EUR' => 'EUR · Euro',
        'GBP' => 'GBP · British pound',
        'AUD' => 'AUD · Australian dollar',
        'CAD' => 'CAD · Canadian dollar',
        'INR' => 'INR · Indian rupee',
        'JPY' => 'JPY · Japanese yen',
        'IDR' => 'IDR · Indonesian rupiah',
        'THB' => 'THB · Thai baht',
        'PHP' => 'PHP · Philippine peso',
    ];
}

function finance_categories(): array
{
    return [
        'income' => [
            'Salary',
            'Allowance',
            'Freelance',
            'Business',
            'Investment',
            'Gift',
            'Other',
        ],
        'expense' => [
            'Food',
            'Housing',
            'Transport',
            'Bills',
            'Health',
            'Education',
            'Shopping',
            'Entertainment',
            'Other',
        ],
    ];
}

function finance_valid_date(string $value): ?DateTimeImmutable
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

function finance_amount_cents(string $amount): int
{
    $negative = str_starts_with($amount, '-');
    $amount = ltrim($amount, '-');
    [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');
    $cents = ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0', STR_PAD_RIGHT);

    return $negative ? -$cents : $cents;
}

function finance_format_money(string $amount, string $currency): string
{
    $cents = finance_amount_cents($amount);
    $absoluteCents = abs($cents);
    $whole = number_format(intdiv($absoluteCents, 100), 0, '.', ',');
    $fraction = str_pad((string) ($absoluteCents % 100), 2, '0', STR_PAD_LEFT);

    return $currency . ' ' . ($cents < 0 ? '-' : '') . $whole . '.' . $fraction;
}

function finance_redirect(string $month, string $type = 'all', ?int $editId = null): never
{
    $query = ['month' => $month, 'type' => $type];
    if ($editId !== null) {
        $query['edit'] = $editId;
    }

    redirect('/finance?' . http_build_query($query));
}

function finance_valid_month(string $value): ?string
{
    if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $value) !== 1) {
        return null;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m', $value);
    return $date !== false && $date->format('Y-m') === $value ? $value : null;
}

function finance_page_data(PDO $pdo, int $userId, string $month, string $type, string $search): array
{
    $monthStart = $month . '-01';
    $monthEnd = (new DateTimeImmutable($monthStart))->modify('last day of this month')->format('Y-m-d');
    $typeFilter = in_array($type, ['income', 'expense'], true) ? ' AND transaction_type = :type' : '';
    $searchFilter = $search === ''
        ? ''
        : ' AND (title LIKE :title_pattern OR category LIKE :category_pattern OR notes LIKE :notes_pattern)';
    $statement = $pdo->prepare(
        'SELECT id, transaction_type, category, title, amount, transaction_date, notes
         FROM finance_transactions
         WHERE user_id = :user_id
           AND transaction_date >= :month_start AND transaction_date <= :month_end'
         . $typeFilter . $searchFilter
         . ' ORDER BY transaction_date DESC, id DESC LIMIT 100'
    );
    $parameters = [
        'user_id' => $userId,
        'month_start' => $monthStart,
        'month_end' => $monthEnd,
    ];
    if ($typeFilter !== '') {
        $parameters['type'] = $type;
    }
    if ($searchFilter !== '') {
        $pattern = '%' . $search . '%';
        $parameters['title_pattern'] = $pattern;
        $parameters['category_pattern'] = $pattern;
        $parameters['notes_pattern'] = $pattern;
    }
    $statement->execute($parameters);

    $totalsStatement = $pdo->prepare(
        "SELECT COALESCE(SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END), 0.00) AS income_total,
                COALESCE(SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END), 0.00) AS expense_total,
                COUNT(*) AS transaction_count
         FROM finance_transactions
         WHERE user_id = :user_id
           AND transaction_date >= :month_start AND transaction_date <= :month_end"
    );
    $totalsStatement->execute([
        'user_id' => $userId,
        'month_start' => $monthStart,
        'month_end' => $monthEnd,
    ]);

    $currencyStatement = $pdo->prepare(
        'SELECT currency_code FROM user_preferences WHERE user_id = :user_id'
    );
    $currencyStatement->execute(['user_id' => $userId]);

    return [
        'transactions' => $statement->fetchAll(),
        'totals' => $totalsStatement->fetch(),
        'currency' => (string) $currencyStatement->fetchColumn(),
        'month' => $month,
        'type' => $type,
        'search' => $search,
        'categories' => finance_categories(),
        'currencies' => finance_currencies(),
    ];
}

function handle_finance(PDO $pdo, ?array $user, string $method): void
{
    if ($user === null) {
        redirect('/login');
    }

    $userId = (int) $user['id'];
    $month = finance_valid_month(post_string_from_query('month')) ?? date('Y-m');
    $type = post_string_from_query('type');
    if (!in_array($type, ['all', 'income', 'expense'], true)) {
        $type = 'all';
    }

    if ($method === 'GET') {
        $search = trim(post_string_from_query('q'));
        if (mb_strlen($search) > 100) {
            $search = mb_substr($search, 0, 100);
        }

        $editingTransaction = null;
        $editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($editId !== false && $editId !== null) {
            $editQuery = $pdo->prepare(
                'SELECT id, transaction_type, category, title, amount, transaction_date, notes
                 FROM finance_transactions WHERE id = :id AND user_id = :user_id'
            );
            $editQuery->execute(['id' => $editId, 'user_id' => $userId]);
            $editingTransaction = $editQuery->fetch();
            if ($editingTransaction === false) {
                http_response_code(404);
                render_view('not-found.php', [], $user);
                return;
            }
        }

        render_view(
            'finance.php',
            finance_page_data($pdo, $userId, $month, $type, $search)
                + ['editingTransaction' => $editingTransaction],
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
    $month = finance_valid_month(post_string('month')) ?? date('Y-m');
    $type = post_string('type');
    if (!in_array($type, ['all', 'income', 'expense'], true)) {
        $type = 'all';
    }

    if ($action === 'save_transaction') {
        $idRaw = post_string('transaction_id');
        $transactionId = $idRaw === '' ? null : filter_var($idRaw, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        $transactionType = post_string('transaction_type');
        $category = trim(post_string('category'));
        $title = trim(post_string('title'));
        $amount = trim(post_string('amount'));
        $transactionDate = trim(post_string('transaction_date'));
        $notes = trim(post_string('notes'));
        $errors = [];

        if (!in_array($transactionType, ['income', 'expense'], true)) {
            $errors[] = 'Choose income or expense.';
        }
        if (
            !in_array($category, finance_categories()[$transactionType] ?? [], true)
        ) {
            $errors[] = 'Choose a valid category for the transaction type.';
        }
        if ($title === '' || mb_strlen($title) > 180) {
            $errors[] = 'Enter a transaction description of 1 to 180 characters.';
        }
        if (
            preg_match('/^(?:0|[1-9]\d{0,10})(?:\.\d{1,2})?$/D', $amount) !== 1
            || preg_match('/[1-9]/', $amount) !== 1
        ) {
            $errors[] = 'Enter an amount greater than zero with up to 2 decimal places.';
        }
        if (finance_valid_date($transactionDate) === null) {
            $errors[] = 'Choose a valid transaction date.';
        }
        if (mb_strlen($notes) > 5000) {
            $errors[] = 'Notes must be 5,000 characters or fewer.';
        }
        if ($transactionId === false) {
            $errors[] = 'This transaction could not be identified.';
        } elseif ($transactionId !== null) {
            $ownerCheck = $pdo->prepare(
                'SELECT id FROM finance_transactions WHERE id = :id AND user_id = :user_id'
            );
            $ownerCheck->execute(['id' => $transactionId, 'user_id' => $userId]);
            if ($ownerCheck->fetchColumn() === false) {
                http_response_code(404);
                render_view('not-found.php', [], $user);
                return;
            }
        }

        if ($errors !== []) {
            set_flash('error', implode(' ', $errors));
            finance_redirect($month, $type, $transactionId !== null && $transactionId !== false ? $transactionId : null);
        }

        [$amountWhole, $amountFraction] = array_pad(explode('.', $amount, 2), 2, '');
        $values = [
            'user_id' => $userId,
            'transaction_type' => $transactionType,
            'category' => $category,
            'title' => $title,
            'amount' => $amountWhole . '.' . str_pad($amountFraction, 2, '0', STR_PAD_RIGHT),
            'transaction_date' => $transactionDate,
            'notes' => $notes,
        ];
        if ($transactionId === null) {
            $save = $pdo->prepare(
                'INSERT INTO finance_transactions
                    (user_id, transaction_type, category, title, amount, transaction_date, notes)
                 VALUES
                    (:user_id, :transaction_type, :category, :title, :amount, :transaction_date, :notes)'
            );
            $save->execute($values);
            set_flash('success', 'Transaction added.');
        } else {
            $values['id'] = $transactionId;
            $save = $pdo->prepare(
                'UPDATE finance_transactions
                 SET transaction_type = :transaction_type, category = :category,
                     title = :title, amount = :amount, transaction_date = :transaction_date,
                     notes = :notes
                 WHERE id = :id AND user_id = :user_id'
            );
            $save->execute($values);
            set_flash('success', 'Transaction updated.');
        }

        finance_redirect(substr($transactionDate, 0, 7), $type);
    }

    if ($action === 'delete_transaction') {
        $transactionId = filter_var(post_string('transaction_id'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($transactionId === false) {
            http_response_code(422);
            exit('A valid transaction is required.');
        }

        $delete = $pdo->prepare(
            'DELETE FROM finance_transactions WHERE id = :id AND user_id = :user_id'
        );
        $delete->execute(['id' => $transactionId, 'user_id' => $userId]);
        if ($delete->rowCount() === 0) {
            http_response_code(404);
            render_view('not-found.php', [], $user);
            return;
        }

        set_flash('success', 'Transaction deleted.');
        finance_redirect($month, $type);
    }

    http_response_code(400);
    exit('The requested finance action is not supported.');
}
