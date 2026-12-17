<?php

declare(strict_types=1);

use Tracker\Config;
use Tracker\Http;

require __DIR__ . '/bootstrap.php';
$links = ['Home' => '/demo/', 'Products' => '/demo/products.php', 'About' => '/demo/about.php'];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Http::escape($pageTitle) ?> | Sample website</title>
    <link rel="stylesheet" href="/assets/style.css">
    <script src="<?= Http::escape(Config::appUrl()) ?>/tracker.js" defer></script>
</head>
<body>
<header class="topbar"><div class="wrap topbar-inner"><span class="brand">Sample website</span><a href="<?= Http::escape(Config::appUrl()) ?>/" target="_blank" rel="noopener">Open analytics ↗</a></div></header>
<main class="wrap main"><section class="panel demo-card">
    <p class="eyebrow">TRACKING DEMO</p><h1><?= Http::escape($pageTitle) ?></h1><p><?= Http::escape($pageDescription) ?></p>
    <nav class="demo-nav" aria-label="Demo pages"><?php foreach ($links as $title => $url): ?><a class="button secondary" href="<?= Http::escape($url) ?>" <?= $title === $pageTitle ? 'aria-current="page"' : '' ?>><?= Http::escape($title) ?></a><?php endforeach; ?></nav>
    <div class="tip">This local demonstration stores a random browser ID in localStorage. Reload a page to add a view without adding another unique visitor. Use a private window to simulate a different browser.</div>
</section></main>
</body>
</html>
