<?php
$title = 'LifeOS — A calmer way to plan your day';
$primaryActionUrl = '/register';
$primaryActionLabel = 'Create Your Account';
?>
<link rel="stylesheet" href="<?= e(app_url('/assets/css/landing.css?v=' . filemtime(__DIR__ . '/../../public/assets/css/landing.css'))) ?>">
<?php if ($flash !== null): ?>
    <div class="notice notice-<?= e((string) ($flash['type'] ?? 'info')) ?>" role="status">
        <?= e((string) ($flash['message'] ?? '')) ?>
    </div>
<?php endif; ?>

<header class="landing-header">
    <div class="landing-header-inner">
        <a class="landing-brand" href="<?= e(app_url('/')) ?>" aria-label="LifeOS home">
            <span class="landing-brand-mark" aria-hidden="true">L</span>
            <span>LifeOS</span>
        </a>
        <nav class="landing-nav" aria-label="Landing page navigation">
            <a href="#features">Features</a>
            <a href="#how-it-works">How it works</a>
        </nav>
        <div class="landing-header-actions">
            <a class="landing-button landing-button-ghost landing-button-small landing-sign-in" href="<?= e(app_url('/login')) ?>">Sign In</a>
            <a class="landing-button landing-button-primary" href="<?= e(app_url($primaryActionUrl)) ?>">
                <?= e($primaryActionLabel) ?>
            </a>
        </div>
    </div>
</header>

<section class="landing-hero" aria-labelledby="landing-title">
    <div class="landing-hero-inner">
    <div class="landing-hero-copy">
        <div class="landing-hero-kicker">
            <span class="landing-badge">Private productivity OS</span>
            <span class="landing-separator">·</span>
            <span class="landing-stats">Tasks · Calendar · Goals</span>
        </div>
        <h1 id="landing-title">Clarity, <em>finally.</em></h1>
        <p class="landing-lead">LifeOS brings your tasks, calendar, learning goals, career plans, and finances into one private workspace—so you can see what needs attention today and what you’re working toward next.</p>
        <div class="landing-hero-actions">
            <a class="landing-button landing-button-primary" href="<?= e(app_url($primaryActionUrl)) ?>">
                <?= e($primaryActionLabel) ?>
                <span aria-hidden="true">→</span>
            </a>
            <a class="landing-button landing-button-ghost" href="<?= e(app_url('/login')) ?>">
                Sign In
            </a>
        </div>
        <p class="landing-privacy-note"><span aria-hidden="true">✓</span> Private by design. Your workspace is yours.</p>
    </div>

    <div class="landing-hero-visual" aria-label="Preview of the LifeOS workspace">
        <div class="landing-hero-phone">
            <div class="phone-frame">
                <div class="phone-header">
                    <div class="phone-notch"></div>
                    <div class="phone-status">
                        <span class="signal"></span><span class="signal"></span><span class="signal"></span><span class="signal"></span>
                        <span class="time">9:41</span>
                        <span class="battery"></span>
                    </div>
                </div>
                <div class="phone-content">
                    <div class="app-preview-header">
                        <span class="app-avatar">L</span>
                        <span class="app-title">LifeOS</span>
                        <span class="app-menu">≡</span>
                    </div>
                    <div class="app-sidebar">
                        <nav class="app-nav">
                    <a class="app-nav-item is-active" href="#">
                                <span class="app-nav-icon" aria-hidden="true">◷</span>
                                <span>Today</span>
                            </a>
                            <a class="app-nav-item" href="#">
                                <span class="app-nav-icon" aria-hidden="true">▦</span>
                                <span>Calendar</span>
                            </a>
                            <a class="app-nav-item" href="#">
                                <span class="app-nav-icon" aria-hidden="true">⌕</span>
                                <span>Tasks</span>
                            </a>
                            <a class="app-nav-item" href="#">
                                <span class="app-nav-icon" aria-hidden="true">✳</span>
                                <span>Learning</span>
                            </a>
                            <a class="app-nav-item" href="#">
                                <span class="app-nav-icon" aria-hidden="true">↗</span>
                                <span>Career</span>
                            </a>
                            <a class="app-nav-item" href="#">
                                <span class="app-nav-icon" aria-hidden="true">$</span>
                                <span>Finance</span>
                            </a>
                        </nav>
                    </div>
                <div class="app-main-preview">
                    <div class="app-today-header">
                        <span class="app-date">Tuesday, November 24</span>
                        <h3>Today</h3>
                    </div>
                    <ul class="app-task-list">
                        <li class="app-task-item">
                            <label class="app-task-checkbox">
                                <input type="checkbox">
                                <span class="app-task-checkmark">✓</span>
                            </label>
                            <div class="app-task-copy">
                                <strong>Review this week’s priorities</strong>
                                <span class="app-task-meta">Personal · High priority</span>
                            </div>
                            <span class="app-task-time">9:00</span>
                        </li>
                        <li class="app-task-item">
                            <label class="app-task-checkbox">
                                <input type="checkbox">
                                <span class="app-task-checkmark"></span>
                            </label>
                            <div class="app-task-copy">
                                <strong>Study for 30 minutes</strong>
                                <span class="app-task-meta">Learning · Today</span>
                            </div>
                            <span class="app-task-time">11:30</span>
                        </li>
                        <li class="app-task-item">
                            <label class="app-task-checkbox">
                                <input type="checkbox">
                                <span class="app-task-checkmark"></span>
                            </label>
                            <div class="app-task-copy">
                                <strong>Prepare for the interview</strong>
                                <span class="app-task-meta">Career · Important</span>
                            </div>
                            <span class="app-task-time">2:00</span>
                        </li>
                    </ul>
                    <div class="app-add-task">
                        <span>+</span> Add task
                    </div>
                </div>
            <div class="phone-footer">
                <div class="phone-home-indicator"></div>
            </div>
            </div>
        </div>
    </div>
</div>
</section>

<section class="landing-capabilities" aria-label="LifeOS workspace areas">
    <div class="landing-section-inner">
        <span class="capabilities-kicker">ONE WORKSPACE FOR</span>
        <div class="capabilities-list">
            <div class="capability-item">
                <i class="capability-mark capability-clay">✓</i>
                <span>Tasks</span>
            </div>
            <div class="capability-item">
                <i class="capability-mark capability-purple">▦</i>
                <span>Planning</span>
            </div>
            <div class="capability-item">
                <i class="capability-mark capability-gold">✳</i>
                <span>Learning</span>
            </div>
            <div class="capability-item">
                <i class="capability-mark capability-rose">↗</i>
                <span>Career</span>
            </div>
            <div class="capability-item">
                <i class="capability-mark capability-green">$</i>
                <span>Finance</span>
            </div>
        </div>
    </div>
</section>

<section class="landing-showcase" aria-labelledby="showcase-title">
    <div class="landing-showcase-inner">
        <div class="landing-showcase-window" role="img" aria-label="Illustrative LifeOS dashboard preview with tasks, calendar events, learning progress, career tracking, and a finance summary">
            <div class="showcase-window-body">
                <div class="showcase-sidebar" aria-hidden="true">
                    <div class="showcase-brand">
                        <span class="showcase-brand-mark">L</span>
                        <strong>LifeOS</strong>
                    </div>
                    <div class="showcase-nav">
                        <span class="showcase-side-link is-active"><span>◦</span> Dashboard</span>
                        <span class="showcase-side-link"><span>◦</span> Tasks</span>
                        <span class="showcase-side-link"><span>◦</span> Calendar</span>
                        <span class="showcase-side-link"><span>◦</span> Learning</span>
                        <span class="showcase-side-link"><span>◦</span> Career</span>
                        <span class="showcase-side-link"><span>◦</span> Finance</span>
                        <span class="showcase-side-link"><span>◦</span> Reports</span>
                        <span class="showcase-side-link"><span>◦</span> Settings</span>
                    </div>
                    <div class="showcase-sidebar-user">
                        <span class="showcase-user-avatar">A</span>
                        <span>Alex</span>
                        <span class="showcase-sign-out">Sign out</span>
                    </div>
                </div>
                <div class="showcase-dashboard">
                    <div class="showcase-welcome">
                        <div>
                            <span class="showcase-date"><?= e(date('l, F j, Y')) ?></span>
                            <h3>Good to see you, Alex.</h3>
                            <p>Here’s a clear view of what’s on your plate today.</p>
                        </div>
                        <span class="showcase-sample-label">Sample dashboard</span>
                        <div class="showcase-search">
                            <span>Search tasks, events, goals, career, and finance</span>
                            <strong>Search</strong>
                        </div>
                    </div>
                    <div class="showcase-card-grid">
                        <article class="showcase-card showcase-card-tasks">
                            <div class="showcase-card-top">
                                <span class="showcase-card-icon" aria-hidden="true">▦</span>
                                <strong class="showcase-card-count">3</strong>
                            </div>
                            <div class="showcase-card-preview">
                                <p>Review this week’s priorities</p>
                                <span class="showcase-card-note">2 open tasks</span>
                            </div>
                            <div class="showcase-card-title">
                                <strong>Today’s tasks</strong>
                                <span aria-hidden="true">→</span>
                            </div>
                        </article>
                        <article class="showcase-card showcase-card-upcoming">
                            <div class="showcase-card-top">
                                <span class="showcase-card-icon" aria-hidden="true">◷</span>
                                <strong class="showcase-card-count">2</strong>
                            </div>
                            <div class="showcase-card-preview">
                                <p>Next deadline: Review project outline</p>
                                <span class="showcase-card-note">One item due soon</span>
                            </div>
                            <div class="showcase-card-title">
                                <strong>Upcoming deadlines</strong>
                                <span aria-hidden="true">→</span>
                            </div>
                        </article>
                        <article class="showcase-card showcase-card-calendar">
                            <div class="showcase-card-top">
                                <span class="showcase-card-icon" aria-hidden="true">▦</span>
                                <strong class="showcase-card-count">2</strong>
                            </div>
                            <div class="showcase-card-preview">
                                <p>10:30 · Project check-in</p>
                                <span class="showcase-card-note">2 upcoming events</span>
                            </div>
                            <div class="showcase-card-title">
                                <strong>Upcoming events</strong>
                                <span aria-hidden="true">→</span>
                            </div>
                        </article>
                        <article class="showcase-card showcase-card-learning">
                            <div class="showcase-card-top">
                                <span class="showcase-card-icon" aria-hidden="true">▤</span>
                                <strong class="showcase-card-count">1</strong>
                            </div>
                            <div class="showcase-card-preview showcase-learning-preview">
                                <span><strong>35%</strong> average progress</span>
                                <span><strong>0.0h</strong> studied this month</span>
                            </div>
                            <div class="showcase-card-title">
                                <strong>Learning progress</strong>
                                <span aria-hidden="true">→</span>
                            </div>
                        </article>
                        <article class="showcase-card showcase-card-career">
                            <div class="showcase-card-top">
                                <span class="showcase-card-icon" aria-hidden="true">▱</span>
                                <strong class="showcase-card-count">2</strong>
                            </div>
                            <div class="showcase-card-preview">
                                <p>1 interview · 1 follow-up</p>
                                <span class="showcase-card-note">Keep applications moving</span>
                            </div>
                            <div class="showcase-card-title">
                                <strong>Work &amp; internships</strong>
                                <span aria-hidden="true">→</span>
                            </div>
                        </article>
                        <article class="showcase-card showcase-card-finance">
                            <div class="showcase-card-top">
                                <span class="showcase-card-icon" aria-hidden="true">$</span>
                                <strong class="showcase-card-count">$1,120</strong>
                            </div>
                            <div class="showcase-card-preview showcase-finance-preview">
                                <span>Income <strong>$2,480</strong></span>
                                <span>Expenses <strong>$1,360</strong></span>
                            </div>
                            <div class="showcase-card-title">
                                <strong>Money overview</strong>
                                <span aria-hidden="true">→</span>
                            </div>
                        </article>
                    </div>
                </div>
            </div>
        </div>

        <div class="landing-showcase-copy">
            <p class="landing-eyebrow">LifeOS at a glance</p>
            <h2 id="showcase-title">Your whole life, visible in one workspace.</h2>
            <p>The dashboard brings today’s tasks and upcoming events together with snapshots of your learning, career plans, and finances. Open any area when you’re ready to focus.</p>
            <ul class="showcase-benefits">
                <li><span aria-hidden="true">✓</span> See what needs attention today</li>
                <li><span aria-hidden="true">✓</span> Keep long-term goals within reach</li>
                <li><span aria-hidden="true">✓</span> Move between life areas in one place</li>
            </ul>
            <a class="landing-button landing-button-ghost" href="#features">Explore LifeOS features <span aria-hidden="true">→</span></a>
        </div>
    </div>
</section>

<section class="landing-features" id="features" aria-labelledby="features-title">
    <div class="landing-section-inner">
        <div class="landing-section-heading">
            <p class="landing-eyebrow">A workspace for the whole picture</p>
            <h2 id="features-title">Here’s what you can actually do with LifeOS.</h2>
            <p>Bring daily details and longer-term plans together, then find them quickly when you need them.</p>
        </div>
        <div class="landing-feature-grid">
            <article class="landing-feature-card feature-card-clay">
                <span class="feature-card-icon" aria-hidden="true">✓</span>
                <h3>Tasks and routines</h3>
                <p>Sort tasks by category and priority, set due dates, and repeat tasks daily, weekly, or monthly. Optional browser reminders help while LifeOS is open.</p>
                <a href="<?= e(app_url('/login')) ?>">Plan your next steps <span aria-hidden="true">→</span></a>
            </article>
            <article class="landing-feature-card feature-card-purple">
                <span class="feature-card-icon" aria-hidden="true">▦</span>
                <h3>Calendar and events</h3>
                <p>See your schedule by month, week, or day. Add timed or all-day events and connect events to tasks.</p>
                <a href="<?= e(app_url('/login')) ?>">See your schedule <span aria-hidden="true">→</span></a>
            </article>
            <article class="landing-feature-card feature-card-gold">
                <span class="feature-card-icon" aria-hidden="true">✳</span>
                <h3>Learning goals</h3>
                <p>Set a learning target, update your progress, and log study sessions to see the time you’re putting in.</p>
                <a href="<?= e(app_url('/login')) ?>">Track your progress <span aria-hidden="true">→</span></a>
            </article>
            <article class="landing-feature-card feature-card-rose">
                <span class="feature-card-icon" aria-hidden="true">↗</span>
                <h3>Career opportunities</h3>
                <p>Keep roles, companies, application stages, notes, and follow-up dates together in one place.</p>
                <a href="<?= e(app_url('/login')) ?>">Keep applications moving <span aria-hidden="true">→</span></a>
            </article>
            <article class="landing-feature-card feature-card-green">
                <span class="feature-card-icon" aria-hidden="true">$</span>
                <h3>Personal finances</h3>
                <p>Record income and expenses, organise transactions by category, and review your monthly totals.</p>
                <a href="<?= e(app_url('/login')) ?>">Get a clearer overview <span aria-hidden="true">→</span></a>
            </article>
            <article class="landing-feature-card feature-card-blue">
                <span class="feature-card-icon" aria-hidden="true">⌕</span>
                <h3>Search and reports</h3>
                <p>Search across your LifeOS records, review monthly activity, or download a JSON backup of your data.</p>
                <a href="<?= e(app_url('/login')) ?>">Find what you need <span aria-hidden="true">→</span></a>
            </article>
        </div>
    </div>
</section>

<section class="landing-testimonials" id="how-it-works" aria-labelledby="how-it-works-title">
    <div class="landing-section-inner">
        <div class="landing-section-heading">
            <p class="landing-eyebrow">A simple way to get started</p>
            <h2 id="how-it-works-title">Start with today. Build from there.</h2>
            <p>LifeOS is designed to make it easier to decide what to do now and keep sight of what matters later.</p>
        </div>
        <div class="landing-testimonial-grid landing-workflow-grid">
            <article class="landing-workflow-card">
                <span class="landing-workflow-number">01</span>
                <h3>Put it somewhere useful</h3>
                <p>Add a task, appointment, learning target, career opportunity, or money entry to the right part of your workspace.</p>
            </article>
            <article class="landing-workflow-card">
                <span class="landing-workflow-number">02</span>
                <h3>See what needs attention</h3>
                <p>Use your dashboard, calendar, and reports to bring due dates and progress into view.</p>
            </article>
            <article class="landing-workflow-card">
                <span class="landing-workflow-number">03</span>
                <h3>Keep moving at your pace</h3>
                <p>Update a task, log a study session, follow up on an application, or review your monthly finances.</p>
            </article>
        </div>
    </div>
</section>

<section class="landing-bottom-cta" id="get-started" aria-labelledby="bottom-cta-title">
    <div class="landing-section-inner">
        <div>
            <p class="landing-eyebrow">Start with what’s on your mind</p>
            <h2 id="bottom-cta-title">A calmer day is one clear step away.</h2>
            <p>Make LifeOS your home for the plans, goals, and details you want to keep moving.</p>
        </div>
        <a class="landing-button landing-button-primary" href="<?= e(app_url($primaryActionUrl)) ?>">
            <?= e($primaryActionLabel) ?> <span aria-hidden="true">→</span>
        </a>
    </div>
</section>

<footer class="landing-footer" id="privacy">
    <div class="landing-section-inner">
        <div class="landing-footer-grid">
            <div class="landing-footer-brand">
                <a href="<?= e(app_url('/')) ?>" aria-label="LifeOS home">
                    <span class="landing-brand-mark" aria-hidden="true">L</span>
                    <span>LifeOS</span>
                </a>
                <p>A quieter place to organise your day.</p>
            </div>
            <nav class="landing-footer-nav" aria-label="Footer navigation">
                <a class="landing-button landing-button-ghost landing-button-small" href="<?= e(app_url('/login')) ?>">Sign in</a>
                <a class="landing-button landing-button-primary landing-button-small" href="<?= e(app_url('/register')) ?>">Create your account</a>
            </nav>
        </div>
        <p class="landing-footer-copy">&copy; <?= date('Y') ?> LifeOS. All rights reserved.</p>
    </div>
</footer>


