<?php
$title = 'Tasks';
$currentView = $view;
$viewCount = (int) $counts[$currentView === 'all' ? 'pending_count' : $currentView . '_count'];
$viewIntro = match ($currentView) {
    'today' => $viewCount === 0 ? 'No tasks due today.' : $viewCount . ' ' . ($viewCount === 1 ? 'task is' : 'tasks are') . ' due today.',
    'upcoming' => $viewCount === 0 ? 'No upcoming tasks.' : $viewCount . ' upcoming ' . ($viewCount === 1 ? 'task' : 'tasks') . '.',
    'completed' => $viewCount === 0 ? 'No completed tasks yet.' : $viewCount . ' completed ' . ($viewCount === 1 ? 'task' : 'tasks') . '.',
    default => $viewCount . ' open ' . ($viewCount === 1 ? 'task to keep things moving.' : 'tasks to keep things moving.'),
};
$queryForView = static function (string $nextView) use ($search, $sort): string {
    return '?' . http_build_query(array_filter([
        'view' => $nextView,
        'q' => $search,
        'sort' => $sort,
    ], static fn ($value): bool => $value !== ''));
};
?>
<section class="page-heading">
    <p class="eyebrow"><?= e(date('l, F j, Y')) ?></p>
    <div class="heading-row">
        <div>
            <h1>Tasks</h1>
            <p class="page-intro"><?= e($viewIntro) ?></p>
        </div>
        <a class="button button-primary heading-action" href="#task-form">Add a task</a>
    </div>
</section>

<section class="task-workspace" aria-label="Task management">
    <div class="task-main-column">
        <nav class="task-tabs" aria-label="Task views">
            <?php foreach (['all' => 'Open', 'today' => 'Today', 'upcoming' => 'Upcoming', 'completed' => 'Completed'] as $key => $label): ?>
                <a class="task-tab<?= $currentView === $key ? ' is-active' : '' ?>"
                   href="<?= e(app_url('/tasks' . $queryForView($key))) ?>"
                   <?= $currentView === $key ? 'aria-current="page"' : '' ?>>
                    <?= e($label) ?>
                    <span><?= (int) $counts[$key === 'all' ? 'pending_count' : $key . '_count'] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <form class="task-toolbar" action="<?= e(app_url('/tasks')) ?>" method="get">
            <input type="hidden" name="view" value="<?= e($currentView) ?>">
            <label class="sr-only" for="task-search">Search tasks</label>
            <input id="task-search" name="q" type="search" maxlength="100" placeholder="Search tasks" value="<?= e($search) ?>">
            <label class="sr-only" for="task-sort">Sort tasks</label>
            <select id="task-sort" name="sort">
                <option value="due" <?= $sort === 'due' ? 'selected' : '' ?>>Due date</option>
                <option value="priority" <?= $sort === 'priority' ? 'selected' : '' ?>>Priority</option>
                <option value="created" <?= $sort === 'created' ? 'selected' : '' ?>>Recently added</option>
            </select>
            <button class="button button-secondary" type="submit">Apply</button>
        </form>

        <?php if ($tasks === []): ?>
            <div class="empty-state">
                <h2><?= $search !== '' ? 'No matching tasks' : ($currentView === 'completed' ? 'Nothing completed yet' : 'You’re all caught up') ?></h2>
                <p><?= $search !== '' ? 'Try another search, or clear the search field.' : 'Add a task to give your day a clear next step.' ?></p>
            </div>
        <?php else: ?>
            <div class="task-list">
                <?php foreach ($tasks as $task): ?>
                    <article class="task-item task-priority-<?= e($task['priority']) ?><?= $task['status'] === 'completed' ? ' is-completed' : '' ?>">
                        <form class="task-toggle-form" action="<?= e(app_url('/tasks')) ?>" method="post">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="task_id" value="<?= (int) $task['id'] ?>">
                            <button class="task-checkbox" type="submit" aria-label="<?= $task['status'] === 'completed' ? 'Reopen task' : 'Complete task' ?>">
                                <?= $task['status'] === 'completed' ? '✓' : '' ?>
                            </button>
                        </form>
                        <div class="task-copy">
                            <h2><?= e($task['title']) ?></h2>
                            <?php if ($task['description'] !== ''): ?>
                                <p><?= nl2br(e($task['description'])) ?></p>
                            <?php endif; ?>
                            <div class="task-meta">
                                <?php if ($task['category_name'] !== null): ?>
                                    <span class="task-category"><?= e($task['category_name']) ?></span>
                                <?php endif; ?>
                                <?php if ($task['recurrence'] !== 'none'): ?>
                                    <span class="task-category">Repeats <?= e($task['recurrence']) ?></span>
                                <?php endif; ?>
                                <span class="priority-label priority-<?= e($task['priority']) ?>"><?= e(ucfirst($task['priority'])) ?></span>
                                <?php if ($task['due_date'] !== null): ?>
                                    <?php $isOverdue = $task['status'] === 'pending' && $task['due_date'] < date('Y-m-d'); ?>
                                    <time class="<?= $isOverdue ? 'task-overdue' : '' ?>" datetime="<?= e($task['due_date']) ?>">
                                        <?= e(date('M j, Y', strtotime($task['due_date']))) ?><?= $isOverdue ? ' · Overdue' : '' ?>
                                    </time>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="task-actions">
                            <a class="text-button task-edit" href="<?= e(app_url('/tasks?edit=' . (int) $task['id'])) ?>">Edit</a>
                            <form action="<?= e(app_url('/tasks')) ?>" method="post" data-confirm="Delete this task? This cannot be undone.">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="task_id" value="<?= (int) $task['id'] ?>">
                                <button class="text-button task-delete" type="submit">Delete</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php if (count($tasks) === 200): ?>
                <p class="list-limit-note">Showing the first 200 tasks. Use search to narrow the list.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <aside class="task-form-card" id="task-form">
        <p class="eyebrow"><?= $editingTask !== null ? 'Update details' : 'A new task' ?></p>
        <h2><?= $editingTask !== null ? 'Edit task' : 'Add a task' ?></h2>
        <form class="form-stack task-form" action="<?= e(app_url('/tasks')) ?>" method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="task_id" value="<?= $editingTask !== null ? (int) $editingTask['id'] : '' ?>">
            <label for="task-title">Title</label>
            <input id="task-title" name="title" type="text" maxlength="180" required value="<?= e($editingTask['title'] ?? '') ?>" placeholder="What needs to get done?">
            <label for="task-description">Description <span class="optional-label">Optional</span></label>
            <textarea id="task-description" name="description" rows="3" maxlength="5000" placeholder="Add a few helpful details"><?= e($editingTask['description'] ?? '') ?></textarea>
            <label for="task-due-date">Due date <span class="optional-label">Optional</span></label>
            <input id="task-due-date" name="due_date" type="date" value="<?= e($editingTask['due_date'] ?? '') ?>">
            <label for="task-recurrence">Repeat</label>
            <select id="task-recurrence" name="recurrence">
                <?php foreach (['none' => 'Does not repeat', 'daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly'] as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= ($editingTask['recurrence'] ?? 'none') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <p class="field-hint">The next task is created when you complete this one. Repeating tasks need a due date.</p>
            <label for="task-priority">Priority</label>
            <select id="task-priority" name="priority">
                <?php foreach (['low' => 'Low', 'medium' => 'Medium', 'high' => 'High'] as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= ($editingTask['priority'] ?? 'medium') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="task-category">Category <span class="optional-label">Optional</span></label>
            <select id="task-category" name="category_id">
                <option value="">No category</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= (int) ($editingTask['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>>
                        <?= e($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button class="button button-primary" type="submit"><?= $editingTask !== null ? 'Save changes' : 'Create task' ?></button>
            <?php if ($editingTask !== null): ?>
                <a class="cancel-edit" href="<?= e(app_url('/tasks')) ?>">Cancel editing</a>
            <?php endif; ?>
        </form>
    </aside>
</section>
