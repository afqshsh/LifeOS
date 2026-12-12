<?php
$title = 'Work & Internships';
$today = date('Y-m-d');
$stageLabels = [
    'all' => 'All',
    'active' => 'Active',
    'saved' => 'Saved',
    'applied' => 'Applied',
    'interview' => 'Interview',
    'offer' => 'Offers',
    'closed' => 'Closed',
];
$stageCounts = [
    'all' => (int) $counts['all_count'],
    'active' => (int) $counts['active_count'],
    'saved' => (int) $counts['active_count']
        - (int) $counts['applied_count'] - (int) $counts['interview_count'] - (int) $counts['offer_count'],
    'applied' => (int) $counts['applied_count'],
    'interview' => (int) $counts['interview_count'],
    'offer' => (int) $counts['offer_count'],
    'closed' => (int) $counts['closed_count'],
];
$stageCount = $stageCounts[$stage];
$stageIntro = match ($stage) {
    'active' => $stageCount === 0 ? 'No active opportunities yet.' : $stageCount . ' active ' . ($stageCount === 1 ? 'opportunity' : 'opportunities') . ' to keep moving.',
    'saved' => $stageCount === 0 ? 'No saved opportunities yet.' : $stageCount . ' saved ' . ($stageCount === 1 ? 'opportunity' : 'opportunities') . '.',
    'applied' => $stageCount === 0 ? 'No applications in progress yet.' : $stageCount . ' ' . ($stageCount === 1 ? 'application' : 'applications') . ' submitted.',
    'interview' => $stageCount === 0 ? 'No interviews scheduled yet.' : $stageCount . ' ' . ($stageCount === 1 ? 'interview' : 'interviews') . ' in progress.',
    'offer' => $stageCount === 0 ? 'No offers yet.' : $stageCount . ' ' . ($stageCount === 1 ? 'offer' : 'offers') . '.',
    'closed' => $stageCount === 0 ? 'No closed applications yet.' : $stageCount . ' closed ' . ($stageCount === 1 ? 'application' : 'applications') . '.',
    default => $stageCount === 0 ? 'No opportunities saved yet.' : $stageCount . ' ' . ($stageCount === 1 ? 'opportunity' : 'opportunities') . ' in your tracker.',
};
?>
<section class="page-heading career-heading">
    <p class="eyebrow">Take the next step</p>
    <div class="career-title-row">
        <div>
            <h1>Work &amp; Internships</h1>
            <p class="page-intro"><?= e($stageIntro) ?></p>
        </div>
        <a class="button button-primary career-add-button" href="#opportunity-form">Add opportunity</a>
    </div>
</section>

<div class="career-overview">
    <section class="career-stat-card">
        <span class="career-stat-label">Active opportunities</span>
        <strong><?= (int) $counts['active_count'] ?></strong>
        <span class="career-stat-note">Saved, applied, interviewing, or offered</span>
    </section>
    <section class="career-stat-card">
        <span class="career-stat-label">Interviews</span>
        <strong><?= (int) $counts['interview_count'] ?></strong>
        <span class="career-stat-note">Conversations in progress</span>
    </section>
    <section class="career-stat-card">
        <span class="career-stat-label">Follow-ups due</span>
        <strong><?= (int) $counts['follow_up_count'] ?></strong>
        <span class="career-stat-note">Due today or earlier</span>
    </section>
</div>

<div class="career-workspace">
    <div class="career-main-column">
        <nav class="career-tabs" aria-label="Opportunity views">
            <?php foreach ($stageLabels as $key => $label): ?>
                <a href="<?= e(app_url('/career?' . http_build_query(['stage' => $key] + ($search !== '' ? ['q' => $search] : [])))) ?>"
                   class="<?= $stage === $key ? 'is-active' : '' ?>" <?= $stage === $key ? 'aria-current="page"' : '' ?>>
                    <?= e($label) ?><span><?= $stageCounts[$key] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <form class="career-search" action="<?= e(app_url('/career')) ?>" method="get">
            <input type="hidden" name="stage" value="<?= e($stage) ?>">
            <label class="sr-only" for="career-search">Search opportunities</label>
            <input id="career-search" name="q" type="search" maxlength="100" placeholder="Search company, role, or location" value="<?= e($search) ?>">
            <button class="button button-secondary" type="submit">Search</button>
        </form>

        <?php if ($opportunities === []): ?>
            <section class="career-empty-state">
                <span class="career-empty-mark" aria-hidden="true">+</span>
                <h2><?= $search !== '' ? 'No matching opportunities' : ($stage === 'closed' ? 'No closed applications yet' : 'Your next opportunity starts here') ?></h2>
                <p><?= $search !== '' ? 'Try another search term.' : 'Save an internship or job you are interested in, then keep its progress and follow-up dates up to date.' ?></p>
            </section>
        <?php else: ?>
            <div class="career-opportunity-list">
                <?php foreach ($opportunities as $opportunity): ?>
                    <?php
                    $isOverdue = $opportunity['follow_up_date'] !== null
                        && $opportunity['follow_up_date'] < $today
                        && in_array($opportunity['status'], ['saved', 'applied', 'interview', 'offer'], true);
                    ?>
                    <article class="career-opportunity-card">
                        <div class="career-opportunity-topline">
                            <span class="career-type"><?= e($types[$opportunity['opportunity_type']]) ?></span>
                            <span class="career-status career-status-<?= e($opportunity['status']) ?>"><?= e($statuses[$opportunity['status']]) ?></span>
                        </div>
                        <h2><?= e($opportunity['role_title']) ?></h2>
                        <p class="career-company"><?= e($opportunity['company']) ?></p>
                        <div class="career-meta">
                            <?php if ($opportunity['location'] !== ''): ?>
                                <span><?= e($opportunity['location']) ?></span>
                            <?php endif; ?>
                            <?php if ($opportunity['date_applied'] !== null): ?>
                                <span>Applied <?= e(date('M j, Y', strtotime($opportunity['date_applied']))) ?></span>
                            <?php endif; ?>
                            <?php if ($opportunity['follow_up_date'] !== null): ?>
                                <time class="<?= $isOverdue ? 'is-overdue' : '' ?>" datetime="<?= e($opportunity['follow_up_date']) ?>">
                                    <?= $isOverdue ? 'Follow-up overdue · ' : 'Follow up · ' ?><?= e(date('M j, Y', strtotime($opportunity['follow_up_date']))) ?>
                                </time>
                            <?php endif; ?>
                        </div>
                        <?php if ($opportunity['notes'] !== ''): ?>
                            <p class="career-notes"><?= nl2br(e($opportunity['notes'])) ?></p>
                        <?php endif; ?>
                        <?php if ($opportunity['url'] !== null): ?>
                            <a class="career-opportunity-link" href="<?= e($opportunity['url']) ?>" target="_blank" rel="noopener noreferrer">Open opportunity details</a>
                        <?php endif; ?>

                        <div class="career-opportunity-actions">
                            <a class="text-button" href="<?= e(app_url('/career?' . http_build_query(['stage' => $stage, 'edit' => (int) $opportunity['id']]))) ?>">Edit</a>
                            <form action="<?= e(app_url('/career')) ?>" method="post" class="career-status-form">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="stage" value="<?= e($stage) ?>">
                                <input type="hidden" name="opportunity_id" value="<?= (int) $opportunity['id'] ?>">
                                <label class="sr-only" for="career-status-<?= (int) $opportunity['id'] ?>">Application status</label>
                                <select id="career-status-<?= (int) $opportunity['id'] ?>" name="status">
                                    <?php foreach ($statuses as $key => $label): ?>
                                        <option value="<?= e($key) ?>" <?= $opportunity['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="text-button" type="submit">Update status</button>
                            </form>
                            <form action="<?= e(app_url('/career')) ?>" method="post" data-confirm="Delete this opportunity? This cannot be undone.">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete_opportunity">
                                <input type="hidden" name="stage" value="<?= e($stage) ?>">
                                <input type="hidden" name="opportunity_id" value="<?= (int) $opportunity['id'] ?>">
                                <button class="text-button career-delete" type="submit">Delete</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <aside class="career-form-card" id="opportunity-form">
        <p class="eyebrow"><?= $editingOpportunity !== null ? 'Keep the details current' : 'A new possibility' ?></p>
        <h2><?= $editingOpportunity !== null ? 'Edit opportunity' : 'Add opportunity' ?></h2>
        <form class="form-stack career-opportunity-form" action="<?= e(app_url('/career')) ?>" method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="save_opportunity">
            <input type="hidden" name="stage" value="<?= e($stage) ?>">
            <input type="hidden" name="opportunity_id" value="<?= $editingOpportunity !== null ? (int) $editingOpportunity['id'] : '' ?>">
            <label for="career-company">Company or organisation</label>
            <input id="career-company" name="company" type="text" maxlength="120" required value="<?= e($editingOpportunity['company'] ?? '') ?>" placeholder="e.g. Northstar Studio">
            <label for="career-role">Role or opportunity</label>
            <input id="career-role" name="role_title" type="text" maxlength="180" required value="<?= e($editingOpportunity['role_title'] ?? '') ?>" placeholder="e.g. Design intern">
            <label for="career-type">Type</label>
            <select id="career-type" name="opportunity_type" required>
                <?php foreach ($types as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= ($editingOpportunity['opportunity_type'] ?? 'internship') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="career-location">Location <span class="optional-label">Optional</span></label>
            <input id="career-location" name="location" type="text" maxlength="120" value="<?= e($editingOpportunity['location'] ?? '') ?>" placeholder="City, remote, or hybrid">
            <label for="career-application-status">Status</label>
            <select id="career-application-status" name="status" required>
                <?php foreach ($statuses as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= ($editingOpportunity['status'] ?? 'saved') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="career-applied-date">Application date <span class="optional-label">Optional</span></label>
            <input id="career-applied-date" name="date_applied" type="date" value="<?= e($editingOpportunity['date_applied'] ?? '') ?>">
            <label for="career-follow-up-date">Follow-up date <span class="optional-label">Optional</span></label>
            <input id="career-follow-up-date" name="follow_up_date" type="date" value="<?= e($editingOpportunity['follow_up_date'] ?? '') ?>">
            <label for="career-url">Opportunity link <span class="optional-label">Optional</span></label>
            <input id="career-url" name="url" type="url" maxlength="2048" value="<?= e($editingOpportunity['url'] ?? '') ?>" placeholder="https://">
            <label for="career-notes">Notes <span class="optional-label">Optional</span></label>
            <textarea id="career-notes" name="notes" rows="3" maxlength="5000" placeholder="Interview details, contact name, or reminders"><?= e($editingOpportunity['notes'] ?? '') ?></textarea>
            <button class="button button-primary" type="submit"><?= $editingOpportunity !== null ? 'Save changes' : 'Add opportunity' ?></button>
            <?php if ($editingOpportunity !== null): ?>
                <a class="cancel-edit" href="<?= e(app_url('/career?stage=' . rawurlencode($stage))) ?>">Cancel editing</a>
            <?php endif; ?>
        </form>
    </aside>
</div>
