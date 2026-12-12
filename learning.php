<?php
$title = 'Learning';
$totalHours = intdiv($totalMinutes, 60);
$remainingMinutes = $totalMinutes % 60;
$formatMinutes = static function (int $minutes): string {
    $hours = intdiv($minutes, 60);
    $remainder = $minutes % 60;

    if ($hours === 0) {
        return $remainder . ' min';
    }

    return $remainder === 0 ? $hours . ' hr' : $hours . ' hr ' . $remainder . ' min';
};
$today = date('Y-m-d');
?>
<section class="page-heading learning-heading">
    <p class="eyebrow">Build your skills</p>
    <h1>Learning</h1>
    <p class="page-intro">Keep your goals small, your practice steady, and your progress visible.</p>
</section>

<div class="learning-overview">
    <section class="learning-stat-card">
        <span class="learning-stat-label">Active goals</span>
        <strong><?= (int) $counts['active_count'] ?></strong>
        <span class="learning-stat-note">Skills you’re working on</span>
    </section>
    <section class="learning-stat-card">
        <span class="learning-stat-label">Time invested</span>
        <strong><?= $totalHours ?><?= $remainingMinutes > 0 ? '<small>h ' . $remainingMinutes . 'm</small>' : '<small>h</small>' ?></strong>
        <span class="learning-stat-note">Across all your sessions</span>
    </section>
    <section class="learning-stat-card">
        <span class="learning-stat-label">Completed goals</span>
        <strong><?= (int) $counts['completed_count'] ?></strong>
        <span class="learning-stat-note">Skills you’ve finished</span>
    </section>
</div>

<div class="learning-workspace">
    <div class="learning-main-column">
        <nav class="learning-tabs" aria-label="Learning goal views">
            <a href="<?= e(app_url('/learning?status=active' . ($search !== '' ? '&q=' . rawurlencode($search) : ''))) ?>"
               class="<?= $status === 'active' ? 'is-active' : '' ?>" <?= $status === 'active' ? 'aria-current="page"' : '' ?>>
                In progress <span><?= (int) $counts['active_count'] ?></span>
            </a>
            <a href="<?= e(app_url('/learning?status=completed' . ($search !== '' ? '&q=' . rawurlencode($search) : ''))) ?>"
               class="<?= $status === 'completed' ? 'is-active' : '' ?>" <?= $status === 'completed' ? 'aria-current="page"' : '' ?>>
                Completed <span><?= (int) $counts['completed_count'] ?></span>
            </a>
        </nav>

        <form class="learning-search" action="<?= e(app_url('/learning')) ?>" method="get">
            <input type="hidden" name="status" value="<?= e($status) ?>">
            <label class="sr-only" for="learning-search">Search goals and skills</label>
            <input id="learning-search" name="q" type="search" maxlength="100" placeholder="Search goals or skills" value="<?= e($search) ?>">
            <button class="button button-secondary" type="submit">Search</button>
        </form>

        <?php if ($goals === []): ?>
            <section class="learning-empty-state">
                <span class="learning-empty-mark" aria-hidden="true">+</span>
                <h2><?= $search !== '' ? 'No matching goals' : ($status === 'completed' ? 'Your next milestone is ahead' : 'Choose something to learn') ?></h2>
                <p><?= $search !== '' ? 'Try another search term.' : ($status === 'completed' ? 'Finished goals will be kept here.' : 'Add a skill you want to grow, then record each focused session as you go.') ?></p>
            </section>
        <?php else: ?>
            <div class="learning-goal-list">
                <?php foreach ($goals as $goal): ?>
                    <?php
                    $isOverdue = $goal['status'] === 'active'
                        && $goal['target_date'] !== null
                        && $goal['target_date'] < $today;
                    $isSessionGoal = (int) ($sessionGoalId ?? 0) === (int) $goal['id'];
                    ?>
                    <article class="learning-goal-card">
                        <div class="learning-goal-topline">
                            <span class="learning-subject"><?= e($goal['subject']) ?></span>
                            <?php if ($goal['status'] === 'completed'): ?>
                                <span class="learning-complete-label">Completed</span>
                            <?php elseif ($goal['target_date'] !== null): ?>
                                <time class="learning-target<?= $isOverdue ? ' is-overdue' : '' ?>" datetime="<?= e($goal['target_date']) ?>">
                                    <?= $isOverdue ? 'Past target · ' : 'Target · ' ?><?= e(date('M j, Y', strtotime($goal['target_date']))) ?>
                                </time>
                            <?php endif; ?>
                        </div>
                        <h2><?= e($goal['title']) ?></h2>
                        <?php if ($goal['description'] !== ''): ?>
                            <p class="learning-goal-description"><?= nl2br(e($goal['description'])) ?></p>
                        <?php endif; ?>

                        <div class="learning-progress-heading">
                            <span>Progress</span>
                            <strong><?= (int) $goal['progress'] ?>%</strong>
                        </div>
                        <progress class="learning-progress" max="100" value="<?= (int) $goal['progress'] ?>" aria-label="<?= e($goal['title']) ?> progress"><?= (int) $goal['progress'] ?>%</progress>

                        <div class="learning-goal-meta">
                            <span><?= (int) $goal['session_count'] ?> <?= (int) $goal['session_count'] === 1 ? 'session' : 'sessions' ?></span>
                            <span><?= e($formatMinutes((int) $goal['total_minutes'])) ?> practiced</span>
                            <?php if ($goal['last_session_date'] !== null): ?>
                                <span>Last studied <?= e(date('M j', strtotime($goal['last_session_date']))) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="learning-goal-actions">
                            <?php if ($goal['status'] === 'active'): ?>
                                <a class="text-button" href="<?= e(app_url('/learning?' . http_build_query(['status' => 'active', 'edit' => (int) $goal['id']]))) ?>">Edit goal</a>
                                <a class="text-button learning-log-link" href="<?= e(app_url('/learning?' . http_build_query(['status' => 'active', 'session_goal' => (int) $goal['id']]))) ?>#session-form-<?= (int) $goal['id'] ?>">Log session</a>
                            <?php endif; ?>
                            <form action="<?= e(app_url('/learning')) ?>" method="post">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="toggle_goal">
                                <input type="hidden" name="goal_id" value="<?= (int) $goal['id'] ?>">
                                <button class="text-button" type="submit"><?= $goal['status'] === 'completed' ? 'Reopen' : 'Mark complete' ?></button>
                            </form>
                            <form action="<?= e(app_url('/learning')) ?>" method="post" data-confirm="Delete this learning goal and all of its sessions? This cannot be undone.">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete_goal">
                                <input type="hidden" name="goal_id" value="<?= (int) $goal['id'] ?>">
                                <button class="text-button learning-delete" type="submit">Delete</button>
                            </form>
                        </div>

                        <?php if ($goal['status'] === 'active'): ?>
                            <details class="learning-session-details" id="session-form-<?= (int) $goal['id'] ?>" <?= $isSessionGoal ? 'open' : '' ?>>
                                <summary>Record a study session</summary>
                                <form class="learning-session-form" action="<?= e(app_url('/learning')) ?>" method="post">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="log_session">
                                    <input type="hidden" name="goal_id" value="<?= (int) $goal['id'] ?>">
                                    <label for="session-date-<?= (int) $goal['id'] ?>">Date</label>
                                    <input id="session-date-<?= (int) $goal['id'] ?>" name="session_date" type="date" required value="<?= e($today) ?>">
                                    <label for="session-duration-<?= (int) $goal['id'] ?>">Study time <span class="optional-label">minutes</span></label>
                                    <input id="session-duration-<?= (int) $goal['id'] ?>" name="duration_minutes" type="number" min="1" max="1440" step="5" required value="30">
                                    <label for="session-notes-<?= (int) $goal['id'] ?>">What did you learn? <span class="optional-label">Optional</span></label>
                                    <textarea id="session-notes-<?= (int) $goal['id'] ?>" name="notes" rows="2" maxlength="5000" placeholder="Add a short note about this session"></textarea>
                                    <button class="button button-secondary" type="submit">Save session</button>
                                </form>
                            </details>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <section class="learning-history" aria-labelledby="learning-history-title">
            <div class="learning-history-heading">
                <div>
                    <p class="eyebrow">Your practice</p>
                    <h2 id="learning-history-title">Recent sessions</h2>
                </div>
                <span><?= count($recentSessions) ?> recent</span>
            </div>
            <?php if ($recentSessions === []): ?>
                <p class="learning-history-empty">Your study sessions will appear here as you log them.</p>
            <?php else: ?>
                <div class="learning-session-list">
                    <?php foreach ($recentSessions as $session): ?>
                        <article class="learning-session-row">
                            <span class="learning-session-date"><?= e(date('M j', strtotime($session['session_date']))) ?></span>
                            <div class="learning-session-copy">
                                <strong><?= e($session['goal_title']) ?></strong>
                                <span><?= e($session['subject']) ?> · <?= e($formatMinutes((int) $session['duration_minutes'])) ?></span>
                                <?php if ($session['notes'] !== ''): ?>
                                    <p><?= nl2br(e($session['notes'])) ?></p>
                                <?php endif; ?>
                            </div>
                            <form action="<?= e(app_url('/learning')) ?>" method="post" data-confirm="Delete this study session?">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete_session">
                                <input type="hidden" name="session_id" value="<?= (int) $session['id'] ?>">
                                <input type="hidden" name="return_status" value="<?= e($status) ?>">
                                <button class="text-button learning-delete" type="submit">Delete</button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <aside class="learning-form-card" id="goal-form">
        <p class="eyebrow"><?= $editingGoal !== null ? 'Shape your next milestone' : 'A skill to grow' ?></p>
        <h2><?= $editingGoal !== null ? 'Edit goal' : 'New learning goal' ?></h2>
        <form class="form-stack learning-goal-form" action="<?= e(app_url('/learning')) ?>" method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="save_goal">
            <input type="hidden" name="goal_id" value="<?= $editingGoal !== null ? (int) $editingGoal['id'] : '' ?>">
            <label for="learning-subject">Subject or skill</label>
            <input id="learning-subject" name="subject" type="text" maxlength="80" required value="<?= e($editingGoal['subject'] ?? '') ?>" placeholder="e.g. JavaScript">
            <label for="learning-title">Goal</label>
            <input id="learning-title" name="title" type="text" maxlength="180" required value="<?= e($editingGoal['title'] ?? '') ?>" placeholder="e.g. Build my first small app">
            <label for="learning-description">Notes <span class="optional-label">Optional</span></label>
            <textarea id="learning-description" name="description" rows="3" maxlength="5000" placeholder="What do you want to be able to do?"><?= e($editingGoal['description'] ?? '') ?></textarea>
            <label for="learning-target-date">Target date <span class="optional-label">Optional</span></label>
            <input id="learning-target-date" name="target_date" type="date" value="<?= e($editingGoal['target_date'] ?? '') ?>">
            <label for="learning-progress">Progress <span class="optional-label">0–100%</span></label>
            <div class="learning-progress-input">
                <input id="learning-progress" name="progress" type="number" min="0" max="100" step="1" required value="<?= (int) ($editingGoal['progress'] ?? 0) ?>">
                <span>%</span>
            </div>
            <button class="button button-primary" type="submit"><?= $editingGoal !== null ? 'Save changes' : 'Create learning goal' ?></button>
            <?php if ($editingGoal !== null): ?>
                <a class="cancel-edit" href="<?= e(app_url('/learning')) ?>">Cancel editing</a>
            <?php endif; ?>
        </form>
    </aside>
</div>
