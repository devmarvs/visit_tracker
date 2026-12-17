<?php

declare(strict_types=1);

use Tracker\Config;
use Tracker\Database;
use Tracker\DateRange;
use Tracker\Http;
use Tracker\VisitRepository;

require __DIR__ . '/../src/bootstrap.php';
Http::requireDashboardAccess();
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");

$origins = Config::origins();
$defaultRange = DateRange::lastSevenDays();
$site = $_GET['site'] ?? $origins[0];
$from = $_GET['from'] ?? $defaultRange->from();
$to = $_GET['to'] ?? $defaultRange->through();
$error = '';
$report = null;
try {
    if (!is_string($site) || !in_array($site, $origins, true)) {
        throw new InvalidArgumentException('Choose a configured website.');
    }
    if (!is_string($from) || !is_string($to)) {
        throw new InvalidArgumentException('Invalid date filter.');
    }
    $range = DateRange::fromDates($from, $to);
    // Keep the summary and page breakdown in the same consistent database snapshot.
    $pdo = Database::connect();
    $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $pdo->beginTransaction();
    $report = (new VisitRepository($pdo))->report($site, $range);
    $pdo->commit();
} catch (InvalidArgumentException $exception) {
    http_response_code(400);
    $error = $exception->getMessage();
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(503);
    error_log($exception->getMessage());
    $error = 'Unable to load analytics. Please try again shortly.';
}
$site = is_string($site) ? $site : '';
$from = is_string($from) ? $from : '';
$to = is_string($to) ? $to : '';
$snippet = '<script src="' . Config::appUrl() . '/tracker.js" defer></script>';
$pages = $report['pages'] ?? [];
$summary = $report['summary'] ?? [];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Traffic Tracker | Overview</title>
    <link rel="stylesheet" href="/assets/style.css">
    <script src="/assets/dashboard.js" defer></script>
</head>
<body>
<header class="topbar">
    <div class="wrap topbar-inner">
        <a class="brand" href="/"><span class="brand-mark" aria-hidden="true">▥</span> Traffic Tracker</a>
        <span class="top-label">Website analytics</span>
    </div>
</header>
<main class="wrap main">
    <div class="intro">
        <div><p class="eyebrow">ANALYTICS / OVERVIEW</p><h1>Traffic overview</h1><p class="muted">See which pages attract visitors and how often they return.</p></div>
        <button type="button" class="button primary" id="show-snippet">&lt;/&gt;&nbsp; Get tracking code</button>
    </div>
    <section class="panel filters" aria-label="Report filters">
        <form method="get" action="/" class="filter-form">
            <label class="site-field">Website<select name="site">
                <?php foreach ($origins as $origin): ?>
                    <option value="<?= Http::escape($origin) ?>" <?= $site === $origin ? 'selected' : '' ?>><?= Http::escape($origin) ?></option>
                <?php endforeach; ?>
            </select></label>
            <label>From (UTC)<input type="date" name="from" value="<?= Http::escape($from) ?>" required></label>
            <label>Through (UTC)<input type="date" name="to" value="<?= Http::escape($to) ?>" required></label>
            <button type="submit" class="button secondary">Apply filters</button>
            <a class="reset" href="/">Reset</a>
        </form>
    </section>
    <?php if ($error !== ''): ?>
        <p class="error" role="alert"><?= Http::escape($error) ?></p>
    <?php else: ?>
    <div class="section-heading"><h2>Performance</h2><span class="muted small"><?= Http::escape($from) ?> – <?= Http::escape($to) ?> · UTC</span></div>
    <div class="metrics">
        <article class="panel metric"><p>Unique visitors</p><strong><?= number_format((int) $summary['unique_visitors']) ?></strong><span>Distinct browsers across all pages</span></article>
        <article class="panel metric"><p>Page views</p><strong><?= number_format((int) $summary['page_views']) ?></strong><span>All recorded page loads</span></article>
        <article class="panel metric"><p>Visited pages</p><strong><?= number_format(count($pages)) ?></strong><span>Distinct page paths</span></article>
    </div>
    <section class="panel page-panel">
        <div class="table-heading"><div><h2>Pages</h2><p class="muted small">Ranked by unique visits in your selected period.</p></div><span class="tag"><?= count($pages) ?> pages</span></div>
        <?php if ($pages === []): ?>
            <div class="empty"><span class="empty-mark" aria-hidden="true">▥</span><h3>No visits in this period</h3><p class="muted">Install the tracking code or <a href="<?= Http::escape(Config::get('DEMO_URL', 'http://localhost:8081/demo/')) ?>" target="_blank" rel="noopener">visit the demo website</a>, then refresh this report.</p><button class="button secondary" type="button" id="empty-snippet">Get tracking code</button></div>
        <?php else: ?>
        <div class="table-scroll"><table>
            <thead><tr><th scope="col">Page path</th><th scope="col" class="numeric">Unique visits</th><th scope="col" class="numeric">Page views</th></tr></thead>
            <tbody>
            <?php foreach ($pages as $page): ?>
                <tr><td class="path"><?= Http::escape($page['page_path']) ?></td><td class="numeric emphasis"><?= number_format((int) $page['unique_visits']) ?></td><td class="numeric"><?= number_format((int) $page['page_views']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php endif; ?>
        <p class="table-note">A browser is counted once per page during the entire selected period. Page-level unique visits are not additive.</p>
    </section>
    <?php endif; ?>
    <footer>Traffic Tracker <span>•</span> Reporting dates and timestamps use UTC.</footer>
</main>
<dialog id="snippet-dialog" aria-labelledby="snippet-title">
    <div class="dialog-heading"><div><p class="eyebrow">INSTALLATION</p><h2 id="snippet-title">Add your tracking code</h2></div><button id="close-snippet" class="close-button" type="button" aria-label="Close dialog">×</button></div>
    <p class="muted">Paste this snippet before the closing &lt;/head&gt; tag on each page you want to track, subject to your consent requirements.</p>
    <label for="snippet" class="small">HTML snippet</label>
    <textarea id="snippet" readonly rows="3" spellcheck="false"><?= Http::escape($snippet) ?></textarea>
    <button class="button primary" type="button" id="copy-snippet">Copy code</button>
    <p id="copy-status" role="status" class="small muted"></p>
    <div class="tip"><strong>Configured websites</strong><p>Only origins in <code>TRACKING_ORIGINS</code> can send visits. Update your .env file and restart the app to add a website.</p><ul><?php foreach ($origins as $origin): ?><li><?= Http::escape($origin) ?></li><?php endforeach; ?></ul></div>
</dialog>
</body>
</html>
