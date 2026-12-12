<?php
$title = 'Dashboard';
?>
<section class="page-heading dashboard-heading">
    <p class="eyebrow"><?= e(date('l, F j, Y')) ?></p>
    <h1>Good to see you, <?= e($user['name']) ?>.</h1>
    <p class="page-intro">Here’s a clear view of what’s on your plate today.</p>
    <form class="global-search-form dashboard-search-form" action="<?= e(app_url('/search')) ?>" method="get" role="search">
        <label class="sr-only" for="dashboard-search-query">Search LifeOS</label>
        <input
            id="dashboard-search-query"
            name="q"
            type="search"
            maxlength="200"
            placeholder="Search tasks, events, goals, career, and finance"
        >
        <button class="button button-primary" type="submit">Search</button>
    </form>
</section>
<section class="dashboard-columns dashboard-module-grid" aria-label="LifeOS overview">
    <a class="dashboard-module-card dashboard-card-tasks" href="<?= e(app_url('/tasks?view=today')) ?>" aria-labelledby="today-title">
        <div class="dashboard-card-top">
            <span class="dashboard-card-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none">
                    <rect x="3.5" y="4.5" width="17" height="16" rx="3" stroke="currentColor" stroke-width="1.8"/>
                    <path d="M8 2.8v3.4M16 2.8v3.4M7.5 10.5h9M7.5 14.5h5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                </svg>
            </span>
            <strong class="dashboard-card-count"><?= (int) $todayCount ?></strong>
        </div>
        <div class="dashboard-card-preview">
            <?php if ($todayTasks === []): ?>
                <p>Nothing due today. Add a task whenever you’re ready.</p>
            <?php else: ?>
                <ul class="dashboard-task-list">
                    <?php foreach ($todayTasks as $task): ?>
                        <li>
                            <span class="dashboard-task-dot priority-dot-<?= e($task['priority']) ?>" aria-hidden="true"></span>
                            <span><?= e($task['title']) ?></span>
                            <span class="priority-label priority-<?= e($task['priority']) ?>"><?= e(ucfirst($task['priority'])) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <span class="dashboard-card-note"><?= (int) $pendingCount ?> open <?= (int) $pendingCount === 1 ? 'task' : 'tasks' ?></span>
        </div>
        <div class="dashboard-card-title">
            <h2 id="today-title">Today’s tasks</h2>
            <span aria-hidden="true">→</span>
        </div>
    </a>
    <a class="dashboard-module-card dashboard-card-tasks dashboard-card-upcoming" href="<?= e(app_url('/tasks?view=upcoming')) ?>" aria-labelledby="upcoming-title">
        <div class="dashboard-card-top">
            <span class="dashboard-card-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none">
                    <path d="M12 4.5v7l4.5 2.5M20 12a8 8 0 1 1-2.34-5.66L20 8.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </span>
            <strong class="dashboard-card-count"><?= (int) $upcomingCount ?></strong>
        </div>
        <div class="dashboard-card-preview">
            <?php if ($upcomingTasks === []): ?>
                <p>No upcoming deadlines. You have room to plan ahead.</p>
            <?php else: ?>
                <ul class="dashboard-task-list">
                    <?php foreach ($upcomingTasks as $task): ?>
                        <li>
                            <span class="dashboard-task-dot priority-dot-<?= e($task['priority']) ?>" aria-hidden="true"></span>
                            <span class="upcoming-task-copy">
                                <?= e($task['title']) ?>
                                <time datetime="<?= e($task['due_date']) ?>"><?= e(date('M j', strtotime($task['due_date']))) ?></time>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
        <div class="dashboard-card-title">
            <h2 id="upcoming-title">Upcoming deadlines</h2>
            <span aria-hidden="true">→</span>
        </div>
    </a>
    <a class="dashboard-module-card dashboard-card-calendar" href="<?= e(app_url('/calendar')) ?>" aria-labelledby="events-title">
        <div class="dashboard-card-top">
            <span class="dashboard-card-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none">
                    <rect x="3.5" y="4.5" width="17" height="16" rx="3" stroke="currentColor" stroke-width="1.8"/>
                    <path d="M8 2.8v3.4M16 2.8v3.4M3.8 9h16.4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                    <path d="M8 13h.01M12 13h.01M16 13h.01M8 16.5h.01M12 16.5h.01" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
                </svg>
            </span>
            <strong class="dashboard-card-count"><?= (int) $upcomingEventsCount ?></strong>
        </div>
        <div class="dashboard-card-preview">
            <?php if ($upcomingEvents === []): ?>
                <p>No upcoming events. Add one when something needs a place in your day.</p>
            <?php else: ?>
                <ul class="dashboard-event-list">
                    <?php foreach ($upcomingEvents as $event): ?>
                        <li>
                            <time datetime="<?= e((bool) $event['all_day'] ? $event['start_date'] : str_replace(' ', 'T', $event['start_at_utc']) . 'Z') ?>">
                                <?= e($event['display_start']) ?>
                            </time>
                            <span><?= e($event['title']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
        <div class="dashboard-card-title">
            <h2 id="events-title">Upcoming events</h2>
            <span aria-hidden="true">→</span>
        </div>
    </a>
    <a class="dashboard-module-card dashboard-card-learning" href="<?= e(app_url('/learning')) ?>" aria-labelledby="learning-overview-title">
        <div class="dashboard-card-top">
            <span class="dashboard-card-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none">
                    <path d="M4 5.5c2.8-.9 5.5-.3 8 1.4v13c-2.5-1.7-5.2-2.3-8-1.4v-13ZM20 5.5c-2.8-.9-5.5-.3-8 1.4v13c2.5-1.7 5.2-2.3 8-1.4v-13Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                </svg>
            </span>
            <strong class="dashboard-card-count"><?= (int) $learningSummary['active_goals'] ?></strong>
        </div>
        <div class="dashboard-card-preview">
            <?php if ((int) $learningSummary['active_goals'] === 0): ?>
                <p>Start a learning goal to keep your progress in view.</p>
            <?php else: ?>
                <div class="dashboard-learning-progress">
                    <div>
                        <strong><?= (int) $learningSummary['average_progress'] ?>%</strong>
                        <span>average progress</span>
                    </div>
                    <div>
                        <strong><?= e(number_format($learningMinutesThisMonth / 60, 1)) ?>h</strong>
                        <span>studied this month</span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <div class="dashboard-card-title">
            <h2 id="learning-overview-title">Learning progress</h2>
            <span aria-hidden="true">→</span>
        </div>
    </a>
    <a class="dashboard-module-card dashboard-card-career" href="<?= e(app_url('/career')) ?>" aria-labelledby="career-overview-title">
        <div class="dashboard-card-top">
            <span class="dashboard-card-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none">
                    <rect x="3.5" y="7.5" width="17" height="13" rx="2.5" stroke="currentColor" stroke-width="1.8"/>
                    <path d="M8.5 7.5v-2a1.5 1.5 0 0 1 1.5-1.5h4a1.5 1.5 0 0 1 1.5 1.5v2M3.8 12h16.4M10 12v2h4v-2" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                </svg>
            </span>
            <strong class="dashboard-card-count"><?= (int) $careerSummary['active_count'] ?></strong>
        </div>
        <div class="dashboard-card-preview">
            <?php if ((int) $careerSummary['active_count'] === 0): ?>
                <p>Save a job or internship opportunity to keep your applications moving.</p>
            <?php else: ?>
                <div class="dashboard-career-overview">
                    <div>
                        <strong><?= (int) $careerSummary['interview_count'] ?></strong>
                        <span>interviews</span>
                    </div>
                    <div>
                        <strong><?= (int) $careerSummary['offer_count'] ?></strong>
                        <span>offers</span>
                    </div>
                </div>
                <?php if ($careerFollowUps === []): ?>
                    <p class="career-dashboard-empty">No follow-ups due this week.</p>
                <?php else: ?>
                    <ul class="career-dashboard-list">
                        <?php foreach ($careerFollowUps as $followUp): ?>
                            <li>
                                <span>
                                    <strong><?= e($followUp['role_title']) ?></strong>
                                    <small><?= e($followUp['company']) ?></small>
                                </span>
                                <time class="<?= $followUp['follow_up_date'] < date('Y-m-d') ? 'is-overdue' : '' ?>" datetime="<?= e($followUp['follow_up_date']) ?>">
                                    <?= $followUp['follow_up_date'] < date('Y-m-d') ? 'Overdue · ' : '' ?><?= e(date('M j', strtotime($followUp['follow_up_date']))) ?>
                                </time>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <div class="dashboard-card-title">
            <h2 id="career-overview-title">Work &amp; internships</h2>
            <span aria-hidden="true">→</span>
        </div>
    </a>
    <a class="dashboard-module-card dashboard-card-finance" href="<?= e(app_url('/finance')) ?>" aria-labelledby="finance-overview-title">
        <div class="dashboard-card-top">
            <span class="dashboard-card-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none">
                    <rect x="3" y="5" width="18" height="14" rx="3" stroke="currentColor" stroke-width="1.8"/>
                    <path d="M3.5 9h17M15 14h2.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                </svg>
            </span>
            <strong class="dashboard-card-count"><?= e(finance_format_money(
                (string) ((float) $financeSummary['income_total'] - (float) $financeSummary['expense_total']),
                $userCurrency
            )) ?></strong>
        </div>
        <div class="dashboard-card-preview">
            <div class="dashboard-finance-overview">
                <div>
                    <strong><?= e(finance_format_money((string) $financeSummary['income_total'], $userCurrency)) ?></strong>
                    <span>income</span>
                </div>
                <div>
                    <strong><?= e(finance_format_money((string) $financeSummary['expense_total'], $userCurrency)) ?></strong>
                    <span>expenses</span>
                </div>
            </div>
        </div>
        <div class="dashboard-card-title">
            <h2 id="finance-overview-title">Money overview</h2>
            <span aria-hidden="true">→</span>
        </div>
    </a>
</section>
