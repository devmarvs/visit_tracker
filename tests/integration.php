<?php

declare(strict_types=1);

use Tracker\Database;
use Tracker\DateRange;
use Tracker\Visit;
use Tracker\VisitRepository;

require __DIR__ . '/../src/bootstrap.php';

function expectInt(int $expected, mixed $actual, string $label): void
{
    if ($expected !== (int) $actual) {
        throw new RuntimeException("$label: expected $expected, got $actual");
    }
    echo "PASS $label\n";
}

function fixture(PDO $pdo, string $origin, string $page, string $visitor, string $event, string $date): void
{
    $insert = $pdo->prepare('INSERT INTO visits (origin, page_path, visitor_id, event_id, visited_at) VALUES (?, ?, ?, ?, ?)');
    $insert->execute([$origin, $page, $visitor, $event, $date]);
}

function id(int $number): string
{
    return sprintf('a0000000-0000-4000-8000-%012d', $number);
}

$pdo = Database::connect();
$repo = new VisitRepository($pdo);
$origin = 'https://' . bin2hex(random_bytes(6)) . '.example.test';
$other = 'https://other-' . bin2hex(random_bytes(6)) . '.example.test';
$range = DateRange::fromDates('2026-12-14', '2026-12-15');
$pdo->beginTransaction();
$status = 0;
try {
    fixture($pdo, $origin, '/', id(1), id(101), '2026-12-14 00:00:00');
    fixture($pdo, $origin, '/', id(1), id(102), '2026-12-14 12:00:00');
    fixture($pdo, $origin, '/', id(1), id(103), '2026-12-15 12:00:00');
    fixture($pdo, $origin, '/', id(2), id(104), '2026-12-15 23:59:59.999999');
    fixture($pdo, $origin, '/products', id(1), id(105), '2026-12-15 09:00:00');
    fixture($pdo, $origin, '/products', id(3), id(106), '2026-12-15 10:00:00');
    fixture($pdo, $origin, '/', id(4), id(107), '2026-12-13 23:59:59.999999');
    fixture($pdo, $origin, '/', id(5), id(108), '2026-12-16 00:00:00');
    fixture($pdo, $other, '/', id(6), id(109), '2026-12-15 00:00:00');
    $report = $repo->report($origin, $range);
    expectInt(3, $report['summary']['unique_visitors'], 'Distinct site visitors across pages and days');
    expectInt(6, $report['summary']['page_views'], 'Inclusive start, exclusive end, site isolation');
    expectInt(2, count($report['pages']), 'Two visited pages');
    $byPath = array_column($report['pages'], null, 'page_path');
    expectInt(2, $byPath['/']['unique_visits'], 'Home unique visits');
    expectInt(4, $byPath['/']['page_views'], 'Home page views');
    expectInt(2, $byPath['/products']['unique_visits'], 'Product unique visits');
    $empty = $repo->report($origin, DateRange::fromDates('2026-01-01', '2026-01-01'));
    expectInt(0, $empty['summary']['unique_visitors'], 'Empty report');
    expectInt(0, count($empty['pages']), 'Empty page list');
    $visit = Visit::fromJson($origin, json_encode(['page' => '/record-test', 'visitor_id' => id(7), 'event_id' => id(110)], JSON_THROW_ON_ERROR));
    $repo->record($visit);
    $repo->record($visit);
    $check = $pdo->prepare('SELECT COUNT(*) FROM visits WHERE origin = ? AND event_id = ?');
    $check->execute([$origin, id(110)]);
    expectInt(1, $check->fetchColumn(), 'Duplicate event is stored once');
    $otherVisit = Visit::fromJson($other, json_encode(['page' => '/record-test', 'visitor_id' => id(7), 'event_id' => id(110)], JSON_THROW_ON_ERROR));
    $repo->record($otherVisit);
    $check->execute([$other, id(110)]);
    expectInt(1, $check->fetchColumn(), 'Event uniqueness is scoped to the website');
    echo "\nIntegration checks passed.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, "FAIL: {$exception->getMessage()}\n");
    $status = 1;
} finally {
    // Never leave test traffic in the real report. Auto-increment gaps are harmless.
    $pdo->rollBack();
}
exit($status);
