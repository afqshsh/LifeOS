<?php
$title = 'Search';
?>
<section class="page-heading search-heading">
    <p class="eyebrow">Find something across your workspace</p>
    <h1>Search LifeOS</h1>
    <p class="page-intro">Search tasks, calendar events, learning goals, career opportunities, and finance records.</p>
</section>

<form class="global-search-form" action="<?= e(app_url('/search')) ?>" method="get" role="search">
    <label class="sr-only" for="global-search-query">Search LifeOS</label>
    <input
        id="global-search-query"
        name="q"
        type="search"
        maxlength="200"
        value="<?= e($query) ?>"
        placeholder="Search by title, notes, company, or category"
    >
    <button class="button button-primary" type="submit">Search</button>
</form>

<?php if ($query === ''): ?>
    <div class="empty-state">
        <h2>Search all your LifeOS records</h2>
        <p>Enter a word or phrase to find matching items.</p>
    </div>
<?php elseif ($results === []): ?>
    <div class="empty-state">
        <h2>No results found</h2>
        <p>Try a different search term.</p>
    </div>
<?php else: ?>
    <section class="search-results" aria-label="Search results">
        <p class="search-result-count"><?= count($results) ?> matching <?= count($results) === 1 ? 'item' : 'items' ?> (up to 8 per section)</p>
        <?php foreach ($results as $result): ?>
            <a class="search-result" href="<?= e(app_url($result['url'])) ?>">
                <span class="search-result-type"><?= e($result['type']) ?></span>
                <span class="search-result-copy">
                    <strong><?= e($result['title']) ?></strong>
                    <span><?= e($result['detail']) ?></span>
                </span>
                <span class="search-result-arrow" aria-hidden="true">›</span>
            </a>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
