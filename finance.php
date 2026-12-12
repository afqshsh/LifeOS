<?php
$title = 'Finance';
$incomeCents = finance_amount_cents((string) $totals['income_total']);
$expenseCents = finance_amount_cents((string) $totals['expense_total']);
$netTotal = number_format(abs($incomeCents - $expenseCents) / 100, 2, '.', '');
if ($incomeCents < $expenseCents) {
    $netTotal = '-' . $netTotal;
}
$selectedMonth = DateTimeImmutable::createFromFormat('!Y-m', $month);
$previousMonth = $selectedMonth->modify('-1 month')->format('Y-m');
$nextMonth = $selectedMonth->modify('+1 month')->format('Y-m');
$isCurrentMonth = $month === date('Y-m');
$formatMoney = static fn ($amount): string => finance_format_money((string) $amount, $currency);
$queryForType = static function (string $nextType) use ($month, $search): string {
    return '?' . http_build_query(array_filter([
        'month' => $month,
        'type' => $nextType,
        'q' => $search,
    ], static fn ($value): bool => $value !== ''));
};
?>
<section class="page-heading finance-heading">
    <p class="eyebrow">Make money feel more manageable</p>
    <h1>Finance</h1>
    <p class="page-intro">Keep track of what comes in and what goes out, one transaction at a time.</p>
</section>

<div class="finance-toolbar">
    <nav class="finance-month-nav" aria-label="Choose month">
        <a href="<?= e(app_url('/finance?' . http_build_query(['month' => $previousMonth, 'type' => $type]))) ?>" aria-label="Previous month">‹</a>
        <h2><?= e($selectedMonth->format('F Y')) ?></h2>
        <a href="<?= e(app_url('/finance?' . http_build_query(['month' => $nextMonth, 'type' => $type]))) ?>" aria-label="Next month">›</a>
        <?php if (!$isCurrentMonth): ?>
            <a class="finance-current-month" href="<?= e(app_url('/finance')) ?>">Current month</a>
        <?php endif; ?>
    </nav>
    <p class="finance-currency-settings">
        Main currency: <strong><?= e($currency) ?></strong>
        <a href="<?= e(app_url('/settings?' . http_build_query(['section' => 'preferences']))) ?>">Change in Settings</a>
    </p>
</div>

<section class="finance-converter" aria-labelledby="finance-converter-title" data-currency-converter>
    <div class="finance-converter-heading">
        <div>
            <p class="eyebrow">Optional tool</p>
            <h2 id="finance-converter-title">Currency converter</h2>
            <p>Convert an amount without changing your saved Finance records.</p>
        </div>
        <span class="finance-converter-mark" aria-hidden="true">↗</span>
    </div>
    <form class="finance-converter-form" action="<?= e(app_url('/finance')) ?>" method="get" data-converter-form>
        <div>
            <label for="converter-amount">Amount</label>
            <input id="converter-amount" name="amount" type="number" min="0.01" max="99999999999.99" step="0.01" inputmode="decimal" placeholder="100.00" required data-converter-amount>
        </div>
        <div>
            <label for="converter-from">From</label>
            <select id="converter-from" name="from" required data-converter-from>
                <?php foreach ($currencies as $code => $label): ?>
                    <option value="<?= e($code) ?>" <?= $currency === $code ? 'selected' : '' ?>><?= e($code) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <span class="finance-converter-arrow" aria-hidden="true">→</span>
        <div>
            <label for="converter-to">To</label>
            <select id="converter-to" name="to" required data-converter-to>
                <?php foreach ($currencies as $code => $label): ?>
                    <option value="<?= e($code) ?>" <?= $code === ($currency === 'USD' ? 'MYR' : 'USD') ? 'selected' : '' ?>><?= e($code) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="button button-primary" type="submit" data-converter-submit>Convert</button>
    </form>
    <p class="finance-converter-result" data-converter-result role="status" aria-live="polite" hidden></p>
    <p class="finance-converter-note">Uses daily reference exchange rates from Frankfurter. Rates are indicative, may not be real-time, and require an internet connection.</p>
</section>

<div class="finance-overview">
    <section class="finance-stat-card finance-income-card">
        <span class="finance-stat-label">Income</span>
        <strong><?= e($formatMoney($totals['income_total'])) ?></strong>
        <span class="finance-stat-note">Money received this month</span>
    </section>
    <section class="finance-stat-card finance-expense-card">
        <span class="finance-stat-label">Expenses</span>
        <strong><?= e($formatMoney($totals['expense_total'])) ?></strong>
        <span class="finance-stat-note">Money spent this month</span>
    </section>
    <section class="finance-stat-card finance-balance-card">
        <span class="finance-stat-label">Difference</span>
        <strong class="<?= $incomeCents < $expenseCents ? 'is-negative' : '' ?>"><?= e($formatMoney($netTotal)) ?></strong>
        <span class="finance-stat-note">Income minus expenses</span>
    </section>
</div>

<div class="finance-workspace">
    <div class="finance-main-column">
        <nav class="finance-tabs" aria-label="Transaction views">
            <?php foreach (['all' => 'All', 'income' => 'Income', 'expense' => 'Expenses'] as $key => $label): ?>
                <a class="<?= $type === $key ? 'is-active' : '' ?>"
                   href="<?= e(app_url('/finance' . $queryForType($key))) ?>"
                   <?= $type === $key ? 'aria-current="page"' : '' ?>>
                    <?= e($label) ?>
                    <?php if ($key === 'all'): ?>
                        <span><?= (int) $totals['transaction_count'] ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <form class="finance-search" action="<?= e(app_url('/finance')) ?>" method="get">
            <input type="hidden" name="month" value="<?= e($month) ?>">
            <input type="hidden" name="type" value="<?= e($type) ?>">
            <label class="sr-only" for="finance-search">Search transactions</label>
            <input id="finance-search" name="q" type="search" maxlength="100" placeholder="Search description, category, or notes" value="<?= e($search) ?>">
            <button class="button button-secondary" type="submit">Search</button>
        </form>

        <?php if ($transactions === []): ?>
            <section class="finance-empty-state">
                <span class="finance-empty-mark" aria-hidden="true">$</span>
                <h2><?= $search !== '' ? 'No matching transactions' : 'Your monthly picture starts here' ?></h2>
                <p><?= $search !== '' ? 'Try another search or clear the search field.' : 'Add income or an expense to start seeing your month at a glance.' ?></p>
            </section>
        <?php else: ?>
            <div class="finance-transaction-list">
                <?php foreach ($transactions as $transaction): ?>
                    <article class="finance-transaction">
                        <span class="finance-transaction-icon finance-icon-<?= e($transaction['transaction_type']) ?>" aria-hidden="true">
                            <?= $transaction['transaction_type'] === 'income' ? '+' : '−' ?>
                        </span>
                        <div class="finance-transaction-copy">
                            <h2><?= e($transaction['title']) ?></h2>
                            <div class="finance-transaction-meta">
                                <span><?= e($transaction['category']) ?></span>
                                <time datetime="<?= e($transaction['transaction_date']) ?>"><?= e(date('M j', strtotime($transaction['transaction_date']))) ?></time>
                            </div>
                            <?php if ($transaction['notes'] !== ''): ?>
                                <p><?= nl2br(e($transaction['notes'])) ?></p>
                            <?php endif; ?>
                        </div>
                        <strong class="finance-transaction-amount finance-amount-<?= e($transaction['transaction_type']) ?>">
                            <?= $transaction['transaction_type'] === 'income' ? '+' : '−' ?><?= e($formatMoney($transaction['amount'])) ?>
                        </strong>
                        <div class="finance-transaction-actions">
                            <a class="text-button" href="<?= e(app_url('/finance?' . http_build_query(['month' => $month, 'type' => $type, 'edit' => (int) $transaction['id']]))) ?>">Edit</a>
                            <form action="<?= e(app_url('/finance')) ?>" method="post" data-confirm="Delete this transaction? This cannot be undone.">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete_transaction">
                                <input type="hidden" name="month" value="<?= e($month) ?>">
                                <input type="hidden" name="type" value="<?= e($type) ?>">
                                <input type="hidden" name="transaction_id" value="<?= (int) $transaction['id'] ?>">
                                <button class="text-button finance-delete" type="submit">Delete</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php if (count($transactions) === 100): ?>
                <p class="finance-limit-note">Showing the latest 100 transactions for this month. Use search to narrow the list.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <aside class="finance-form-card" id="transaction-form">
        <p class="eyebrow"><?= $editingTransaction !== null ? 'Update your record' : 'Record a transaction' ?></p>
        <h2><?= $editingTransaction !== null ? 'Edit transaction' : 'Add transaction' ?></h2>
        <form class="form-stack finance-transaction-form" action="<?= e(app_url('/finance')) ?>" method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="save_transaction">
            <input type="hidden" name="month" value="<?= e($month) ?>">
            <input type="hidden" name="type" value="<?= e($type) ?>">
            <input type="hidden" name="transaction_id" value="<?= $editingTransaction !== null ? (int) $editingTransaction['id'] : '' ?>">
            <label for="finance-type">Transaction type</label>
            <select id="finance-type" name="transaction_type" data-finance-type required>
                <option value="expense" <?= ($editingTransaction['transaction_type'] ?? 'expense') === 'expense' ? 'selected' : '' ?>>Expense</option>
                <option value="income" <?= ($editingTransaction['transaction_type'] ?? '') === 'income' ? 'selected' : '' ?>>Income</option>
            </select>
            <label for="finance-category">Category</label>
            <select id="finance-category" name="category" data-finance-category required>
                <?php foreach ($categories as $categoryType => $typeCategories): ?>
                    <optgroup label="<?= $categoryType === 'income' ? 'Income' : 'Expenses' ?>" data-finance-category-group="<?= e($categoryType) ?>">
                        <?php foreach ($typeCategories as $category): ?>
                            <option value="<?= e($category) ?>" <?= ($editingTransaction['category'] ?? '') === $category ? 'selected' : '' ?>><?= e($category) ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
            <label for="finance-title">Description</label>
            <input id="finance-title" name="title" type="text" maxlength="180" required value="<?= e($editingTransaction['title'] ?? '') ?>" placeholder="e.g. Monthly transport pass">
            <label for="finance-amount">Amount <span class="optional-label"><?= e($currency) ?></span></label>
            <input id="finance-amount" name="amount" type="number" min="0.01" max="99999999999.99" step="0.01" required value="<?= e($editingTransaction['amount'] ?? '') ?>" placeholder="0.00">
            <label for="finance-date">Date</label>
            <input id="finance-date" name="transaction_date" type="date" required value="<?= e($editingTransaction['transaction_date'] ?? date('Y-m-d')) ?>">
            <label for="finance-notes">Notes <span class="optional-label">Optional</span></label>
            <textarea id="finance-notes" name="notes" rows="3" maxlength="5000" placeholder="Add a note if useful"><?= e($editingTransaction['notes'] ?? '') ?></textarea>
            <button class="button button-primary" type="submit"><?= $editingTransaction !== null ? 'Save changes' : 'Add transaction' ?></button>
            <?php if ($editingTransaction !== null): ?>
                <a class="cancel-edit" href="<?= e(app_url('/finance?' . http_build_query(['month' => $month, 'type' => $type]))) ?>">Cancel editing</a>
            <?php endif; ?>
        </form>
    </aside>
</div>
