<?php
$title = 'Calendar';
$viewLabels = ['month' => 'Month', 'week' => 'Week', 'day' => 'Day'];
$selectedDateKey = $selectedDate->format('Y-m-d');
$previousDate = match ($view) {
    'week' => $selectedDate->modify('-1 week'),
    'day' => $selectedDate->modify('-1 day'),
    default => $selectedDate->modify('first day of previous month'),
};
$nextDate = match ($view) {
    'week' => $selectedDate->modify('+1 week'),
    'day' => $selectedDate->modify('+1 day'),
    default => $selectedDate->modify('first day of next month'),
};
$periodLabel = match ($view) {
    'week' => $localStart->format('M j') . ' – ' . $localEnd->modify('-1 day')->format('M j, Y'),
    'day' => $selectedDate->format('l, F j, Y'),
    default => $selectedDate->format('F Y'),
};
$timezoneToken = csrf_token();
?>
<form class="timezone-sync-form" action="<?= e(app_url('/calendar')) ?>" method="post" data-timezone-sync>
    <input type="hidden" name="csrf_token" value="<?= e($timezoneToken) ?>">
    <input type="hidden" name="action" value="sync_timezone">
    <input type="hidden" name="timezone" value="<?= e($timezoneName) ?>">
</form>

<section class="page-heading calendar-heading">
    <p class="eyebrow"><?= e($timezoneName) ?> local time</p>
    <div class="calendar-title-row">
        <div>
            <h1>Calendar</h1>
            <p class="page-intro">Make room for what matters.</p>
        </div>
        <a class="button button-primary calendar-add-button" href="#event-form">Add event</a>
    </div>
</section>

<section class="calendar-workspace" aria-label="Calendar">
    <div class="calendar-main<?= $view === 'week' ? ' calendar-main-week' : '' ?>">
        <div class="calendar-toolbar">
            <div class="calendar-period-controls">
                <a class="calendar-arrow" aria-label="Previous <?= e($view) ?>"
                   href="<?= e(app_url('/calendar?' . http_build_query(['view' => $view, 'date' => $previousDate->format('Y-m-d')]))) ?>">‹</a>
                <a class="calendar-arrow" aria-label="Next <?= e($view) ?>"
                   href="<?= e(app_url('/calendar?' . http_build_query(['view' => $view, 'date' => $nextDate->format('Y-m-d')]))) ?>">›</a>
                <a class="calendar-today-link" href="<?= e(app_url('/calendar?' . http_build_query(['view' => $view, 'date' => $todayDate->format('Y-m-d')]))) ?>">Today</a>
                <h2><?= e($periodLabel) ?></h2>
            </div>
            <nav class="calendar-view-switch" aria-label="Calendar view">
                <?php foreach ($viewLabels as $key => $label): ?>
                    <a href="<?= e(app_url('/calendar?' . http_build_query(['view' => $key, 'date' => $selectedDateKey]))) ?>"
                       class="<?= $view === $key ? 'is-active' : '' ?>"
                       <?= $view === $key ? 'aria-current="page"' : '' ?>>
                        <?= e($label) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>

        <?php if ($view === 'month'): ?>
            <div class="calendar-grid calendar-month-grid" role="grid" aria-label="<?= e($selectedDate->format('F Y')) ?>">
                <?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday): ?>
                    <div class="calendar-weekday" role="columnheader"><?= e($weekday) ?></div>
                <?php endforeach; ?>
                <?php foreach ($calendarDays as $day): ?>
                    <section class="calendar-day-cell<?= $day['in_selected_month'] ? '' : ' is-outside-month' ?><?= $day['is_today'] ? ' is-today' : '' ?>"
                             role="gridcell" aria-label="<?= e($day['date']->format('l, F j')) ?>">
                        <a class="calendar-day-number"
                           href="<?= e(app_url('/calendar?' . http_build_query(['view' => 'day', 'date' => $day['date_key']]))) ?>">
                            <?= e($day['date']->format('j')) ?>
                        </a>
                        <div class="calendar-day-events">
                            <?php foreach (array_slice($day['events'], 0, 3) as $event): ?>
                                <a class="calendar-event-chip<?= $event['all_day'] ? ' is-all-day' : '' ?>"
                                   href="<?= e(app_url('/calendar?' . http_build_query(['view' => 'day', 'date' => $day['date_key'], 'edit' => (int) $event['id']]))) ?>">
                                    <?php if (!$event['all_day']): ?>
                                        <time><?= e($event['display_start']) ?></time>
                                    <?php endif; ?>
                                    <span><?= e($event['title']) ?></span>
                                </a>
                            <?php endforeach; ?>
                            <?php if (count($day['events']) > 3): ?>
                                <span class="calendar-more">+<?= count($day['events']) - 3 ?> more</span>
                            <?php endif; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            </div>
        <?php elseif ($view === 'week'): ?>
            <div class="calendar-grid calendar-week-grid" role="grid" aria-label="<?= e($periodLabel) ?>">
                <?php foreach ($calendarDays as $day): ?>
                    <section class="calendar-week-column<?= $day['is_today'] ? ' is-today' : '' ?>" role="gridcell">
                        <a class="calendar-week-date" href="<?= e(app_url('/calendar?' . http_build_query(['view' => 'day', 'date' => $day['date_key']]))) ?>">
                            <span><?= e($day['date']->format('D')) ?></span>
                            <strong><?= e($day['date']->format('j')) ?></strong>
                        </a>
                        <div class="calendar-week-events">
                            <?php if ($day['events'] === []): ?>
                                <span class="calendar-empty-mark" aria-hidden="true">—</span>
                            <?php endif; ?>
                            <?php foreach ($day['events'] as $event): ?>
                                <a class="calendar-event-card<?= $event['all_day'] ? ' is-all-day' : '' ?>"
                                   href="<?= e(app_url('/calendar?' . http_build_query(['view' => 'week', 'date' => $selectedDateKey, 'edit' => (int) $event['id']]))) ?>">
                                    <?php if (!$event['all_day']): ?>
                                        <time><?= e($event['display_start']) ?></time>
                                    <?php endif; ?>
                                    <strong><?= e($event['title']) ?></strong>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <section class="calendar-agenda" aria-label="Events for <?= e($selectedDate->format('F j')) ?>">
                <?php if ($calendarDays[0]['events'] === []): ?>
                    <div class="calendar-agenda-empty">
                        <span class="calendar-agenda-date"><?= e($selectedDate->format('D, M j')) ?></span>
                        <p>No events planned for this day.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($calendarDays[0]['events'] as $event): ?>
                        <article class="calendar-agenda-event<?= $event['all_day'] ? ' is-all-day' : '' ?>">
                            <div class="agenda-event-time">
                                <?= $event['all_day'] ? 'All day' : e($event['display_start'] . ' – ' . $event['display_end']) ?>
                            </div>
                            <div class="agenda-event-detail">
                                <h3><?= e($event['title']) ?></h3>
                                <?php if ($event['description'] !== ''): ?>
                                    <p><?= nl2br(e($event['description'])) ?></p>
                                <?php endif; ?>
                                <?php if ($event['task_title'] !== null): ?>
                                    <span class="calendar-linked-task">Task: <?= e($event['task_title']) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="agenda-event-actions">
                                <a class="text-button" href="<?= e(app_url('/calendar?' . http_build_query(['view' => 'day', 'date' => $selectedDateKey, 'edit' => (int) $event['id']]))) ?>">Edit</a>
                                <form action="<?= e(app_url('/calendar')) ?>" method="post" data-confirm="Delete this event? This cannot be undone.">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="event_id" value="<?= (int) $event['id'] ?>">
                                    <input type="hidden" name="return_view" value="<?= e($view) ?>">
                                    <input type="hidden" name="return_date" value="<?= e($selectedDateKey) ?>">
                                    <button class="text-button calendar-delete" type="submit">Delete</button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>

    <aside class="calendar-form-card" id="event-form">
        <p class="eyebrow"><?= $editingEvent !== null ? 'Update details' : 'Plan your time' ?></p>
        <h2><?= $editingEvent !== null ? 'Edit event' : 'New event' ?></h2>
        <form class="form-stack calendar-form" action="<?= e(app_url('/calendar')) ?>" method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="event_id" value="<?= $editingEvent !== null ? (int) $editingEvent['id'] : '' ?>">
            <input type="hidden" name="return_view" value="<?= e($view) ?>">
            <input type="hidden" name="return_date" value="<?= e($selectedDateKey) ?>">
            <label for="event-title">Title</label>
            <input id="event-title" name="title" type="text" maxlength="180" required value="<?= e($editingEvent['title'] ?? '') ?>" placeholder="What’s happening?">
            <label for="event-description">Description <span class="optional-label">Optional</span></label>
            <textarea id="event-description" name="description" rows="3" maxlength="5000" placeholder="Add a few details"><?= e($editingEvent['description'] ?? '') ?></textarea>
            <label class="all-day-toggle">
                <input type="checkbox" name="all_day" value="1" <?= (bool) ($editingEvent['all_day'] ?? false) ? 'checked' : '' ?> data-all-day-toggle>
                <span>All-day event</span>
            </label>
            <div class="calendar-datetime-fields" data-timed-fields>
                <label for="event-start-time">Starts</label>
                <input id="event-start-time" name="start_time" type="datetime-local" value="<?= e($editingEvent['start_local'] ?? ($selectedDate->format('Y-m-d') . 'T09:00')) ?>">
                <label for="event-end-time">Ends</label>
                <input id="event-end-time" name="end_time" type="datetime-local" value="<?= e($editingEvent['end_local'] ?? ($selectedDate->format('Y-m-d') . 'T10:00')) ?>">
            </div>
            <div class="calendar-datetime-fields" data-all-day-fields hidden>
                <label for="event-start-date">Starts on</label>
                <input id="event-start-date" name="start_date" type="date" value="<?= e($editingEvent['start_date'] ?? $selectedDateKey) ?>" disabled>
                <label for="event-end-date">Ends on</label>
                <input id="event-end-date" name="end_date" type="date" value="<?= e($editingEvent['end_date'] ?? $selectedDateKey) ?>" disabled>
            </div>
            <label for="event-task">Link a task <span class="optional-label">Optional</span></label>
            <select id="event-task" name="task_id">
                <option value="">No linked task</option>
                <?php foreach ($tasks as $task): ?>
                    <option value="<?= (int) $task['id'] ?>" <?= (int) ($editingEvent['task_id'] ?? 0) === (int) $task['id'] ? 'selected' : '' ?>>
                        <?= e($task['title']) ?><?= $task['due_date'] !== null ? ' · ' . e(date('M j', strtotime($task['due_date']))) : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($tasks === []): ?>
                <p class="calendar-task-hint">Create a task first to link it to an event.</p>
            <?php endif; ?>
            <button class="button button-primary" type="submit"><?= $editingEvent !== null ? 'Save changes' : 'Create event' ?></button>
            <?php if ($editingEvent !== null): ?>
                <a class="cancel-edit" href="<?= e(app_url('/calendar?' . http_build_query(['view' => $view, 'date' => $selectedDateKey]))) ?>">Cancel editing</a>
            <?php endif; ?>
        </form>
        <?php if ($editingEvent !== null): ?>
            <form class="calendar-delete-form" action="<?= e(app_url('/calendar')) ?>" method="post" data-confirm="Delete this event? This cannot be undone.">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="event_id" value="<?= (int) $editingEvent['id'] ?>">
                <input type="hidden" name="return_view" value="<?= e($view) ?>">
                <input type="hidden" name="return_date" value="<?= e($selectedDateKey) ?>">
                <button class="text-button calendar-delete-button" type="submit">Delete event</button>
            </form>
        <?php endif; ?>
    </aside>
</section>
