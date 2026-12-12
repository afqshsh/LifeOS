<?php
$title = 'Reports';
$monthDate = DateTimeImmutable::createFromFormat('!Y-m', $month);
$previousMonth = $monthDate->modify('-1 month')->format('Y-m');
$nextMonth = $monthDate->modify('+1 month')->format('Y-m');
$income = (string) $financeSummary['income_total'];
$expenses = (string) $financeSummary['expense_total'];
$incomeCents = finance_amount_cents($income);
$expenseCents = finance_amount_cents($expenses);
$largestMoney = max($incomeCents, $expenseCents, 1);
$moneyDifference = number_format(abs($incomeCents - $expenseCents) / 100, 2, '.', '');
if ($incomeCents < $expenseCents) {
    $moneyDifference = '-' . $moneyDifference;
}
$largestExpense = 0.0;
foreach ($expenseCategories as $expenseCategory) {
    $largestExpense = max($largestExpense, (float) $expenseCategory['total']);
}
$careerStatusLabels = [
    'saved' => 'Saved',
    'applied' => 'Applied',
    'interview' => 'Interview',
    'offer' => 'Offer',
    'rejected' => 'Rejected',
    'withdrawn' => 'Withdrawn',
];
$careerStatusCounts = [];
foreach ($careerStatuses as $careerStatus) {
    $careerStatusCounts[$careerStatus['status']] = (int) $careerStatus['opportunity_count'];
}
?>
<section class="page-heading reports-heading">
    <p class="eyebrow">Your month, at a glance</p>
    <h1>Monthly reports</h1>
    <p class="page-intro">See how you spent your time, what you accomplished, and how your finances are shaping up.</p>
</section>

<nav class="reports-month-nav" aria-label="Choose report month">
    <div class="reports-month-current">
        <p class="eyebrow">Report period</p>
        <h2><?= e($monthDate->format('F Y')) ?></h2>
    </div>
    <div class="reports-month-controls">
        <a href="<?= e(app_url('/reports?' . http_build_query(['month' => $previousMonth]))) ?>" aria-label="Previous month">‹</a>
        <a href="<?= e(app_url('/reports?' . http_build_query(['month' => $nextMonth]))) ?>" aria-label="Next month">›</a>
        <form action="<?= e(app_url('/reports')) ?>" method="get">
            <label class="sr-only" for="reports-month">Choose month</label>
            <input id="reports-month" name="month" type="month" value="<?= e($month) ?>">
            <button class="button button-secondary" type="submit">View</button>
        </form>
    </div>
</nav>

<section class="reports-snapshot" aria-label="Monthly highlights">
    <article class="reports-highlight reports-highlight-tasks">
        <span class="reports-highlight-label">Tasks completed</span>
        <strong><?= (int) $taskSummary['completed_count'] ?></strong>
        <span class="reports-highlight-note"><?= (int) $taskSummary['created_count'] ?> created this month</span>
    </article>
    <article class="reports-highlight reports-highlight-learning">
        <span class="reports-highlight-label">Time spent learning</span>
        <strong><?= e(number_format((int) $learningSummary['study_minutes'] / 60, 1)) ?><small>h</small></strong>
        <span class="reports-highlight-note"><?= (int) $learningSummary['session_count'] ?> study sessions</span>
    </article>
    <article class="reports-highlight reports-highlight-career">
        <span class="reports-highlight-label">Applications sent</span>
        <strong><?= (int) $careerSummary['application_count'] ?></strong>
        <span class="reports-highlight-note">Opportunities applied to</span>
    </article>
    <article class="reports-highlight reports-highlight-finance">
        <span class="reports-highlight-label">Income after expenses</span>
        <strong class="<?= $incomeCents < $expenseCents ? 'is-negative' : '' ?>"><?= e(finance_format_money($moneyDifference, $currency)) ?></strong>
        <span class="reports-highlight-note">Difference for <?= e($monthDate->format('F')) ?></span>
    </article>
</section>

<div class="reports-grid">
    <section class="report-panel report-tasks-panel" aria-labelledby="report-tasks-title">
        <div class="report-panel-heading">
            <p class="eyebrow">Tasks</p>
            <h2 id="report-tasks-title">Planning &amp; progress</h2>
        </div>
        <div class="report-stat-pair">
            <div><strong><?= (int) $taskSummary['created_count'] ?></strong><span>created</span></div>
            <div><strong><?= (int) $taskSummary['completed_count'] ?></strong><span>completed</span></div>
        </div>
        <div class="report-bar-group" role="img" aria-label="<?= (int) $taskSummary['created_count'] ?> tasks created and <?= (int) $taskSummary['completed_count'] ?> tasks completed this month">
            <?php
            $taskScale = max((int) $taskSummary['created_count'], (int) $taskSummary['completed_count'], 1);
            foreach ([
                ['label' => 'Created', 'value' => (int) $taskSummary['created_count'], 'class' => 'report-bar-created'],
                ['label' => 'Completed', 'value' => (int) $taskSummary['completed_count'], 'class' => 'report-bar-completed'],
            ] as $taskBar):
                $taskWidth = $taskBar['value'] === 0 ? 0 : max(4, (int) round($taskBar['value'] / $taskScale * 100));
            ?>
                <div class="report-bar-row">
                    <span><?= e($taskBar['label']) ?></span>
                    <progress class="report-progress <?= e($taskBar['class']) ?>" max="100" value="<?= $taskWidth ?>" aria-label="<?= e($taskBar['label']) ?>: <?= $taskBar['value'] ?>"><?= $taskWidth ?>%</progress>
                    <strong><?= $taskBar['value'] ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
        <a class="report-link" href="<?= e(app_url('/tasks')) ?>">Open tasks</a>
    </section>

    <section class="report-panel report-learning-panel" aria-labelledby="report-learning-title">
        <div class="report-panel-heading">
            <p class="eyebrow">Learning</p>
            <h2 id="report-learning-title">Practice time</h2>
        </div>
        <div class="report-feature-stat">
            <strong><?= e(number_format((int) $learningSummary['study_minutes'] / 60, 1)) ?><small>h</small></strong>
            <span>studied this month</span>
        </div>
        <div class="report-stat-pair">
            <div><strong><?= (int) $learningSummary['session_count'] ?></strong><span>sessions</span></div>
            <div><strong><?= (int) $learningSummary['goal_count'] ?></strong><span>goals practiced</span></div>
        </div>
        <a class="report-link" href="<?= e(app_url('/learning')) ?>">Open learning</a>
    </section>

    <section class="report-panel report-career-panel" aria-labelledby="report-career-title">
        <div class="report-panel-heading">
            <p class="eyebrow">Work &amp; internships</p>
            <h2 id="report-career-title">Applications</h2>
        </div>
        <div class="report-feature-stat">
            <strong><?= (int) $careerSummary['application_count'] ?></strong>
            <span>applications submitted this month</span>
        </div>
        <?php if ($careerStatuses === []): ?>
            <p class="report-empty-copy">Add an application date to an opportunity to include it in this report.</p>
        <?php else: ?>
            <ul class="report-status-list">
                <?php foreach ($careerStatusLabels as $statusKey => $statusLabel): ?>
                    <?php if (($careerStatusCounts[$statusKey] ?? 0) > 0): ?>
                        <li><span><?= e($statusLabel) ?></span><strong><?= $careerStatusCounts[$statusKey] ?></strong></li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <p class="report-footnote">Status reflects each opportunity’s current status.</p>
        <a class="report-link" href="<?= e(app_url('/career')) ?>">Open career tracker</a>
    </section>

    <section class="report-panel report-finance-panel" aria-labelledby="report-finance-title">
        <div class="report-panel-heading">
            <p class="eyebrow">Finance · <?= e($currency) ?></p>
            <h2 id="report-finance-title">Income &amp; spending</h2>
        </div>
        <div class="report-money-summary">
            <div><span>Income</span><strong><?= e(finance_format_money($income, $currency)) ?></strong></div>
            <div><span>Expenses</span><strong><?= e(finance_format_money($expenses, $currency)) ?></strong></div>
            <div><span>Difference</span><strong class="<?= $incomeCents < $expenseCents ? 'is-negative' : '' ?>"><?= e(finance_format_money($moneyDifference, $currency)) ?></strong></div>
        </div>
        <div class="report-bar-group" role="img" aria-label="Monthly income <?= e(finance_format_money($income, $currency)) ?> and expenses <?= e(finance_format_money($expenses, $currency)) ?>">
            <?php foreach ([
                ['label' => 'Income', 'value' => $incomeCents, 'amount' => $income, 'class' => 'report-bar-income'],
                ['label' => 'Expenses', 'value' => $expenseCents, 'amount' => $expenses, 'class' => 'report-bar-expense'],
            ] as $moneyBar):
                $moneyWidth = $moneyBar['value'] === 0 ? 0 : max(4, (int) round($moneyBar['value'] / $largestMoney * 100));
            ?>
                <div class="report-bar-row">
                    <span><?= e($moneyBar['label']) ?></span>
                    <progress class="report-progress <?= e($moneyBar['class']) ?>" max="100" value="<?= $moneyWidth ?>" aria-label="<?= e($moneyBar['label']) ?>: <?= e(finance_format_money($moneyBar['amount'], $currency)) ?>"><?= $moneyWidth ?>%</progress>
                    <strong><?= e(finance_format_money($moneyBar['amount'], $currency)) ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($expenseCategories !== []): ?>
            <h3 class="report-subheading">Spending by category</h3>
            <div class="report-category-list">
                <?php foreach ($expenseCategories as $expenseCategory):
                    $categoryWidth = $largestExpense > 0
                        ? max(4, (int) round((float) $expenseCategory['total'] / $largestExpense * 100))
                        : 0;
                ?>
                    <div class="report-category-row">
                        <div><span><?= e($expenseCategory['category']) ?></span><strong><?= e(finance_format_money((string) $expenseCategory['total'], $currency)) ?></strong></div>
                        <progress class="report-progress report-bar-category" max="100" value="<?= $categoryWidth ?>" aria-label="<?= e($expenseCategory['category']) ?> spending: <?= e(finance_format_money((string) $expenseCategory['total'], $currency)) ?>"><?= $categoryWidth ?>%</progress>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="report-empty-copy">No expenses recorded this month.</p>
        <?php endif; ?>
        <a class="report-link" href="<?= e(app_url('/finance?' . http_build_query(['month' => $month]))) ?>">Open finance</a>
    </section>
</div>
