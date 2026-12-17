<?php

declare(strict_types=1);

use Tracker\Config;
use Tracker\DateRange;
use Tracker\Http;
use Tracker\Origin;
use Tracker\Visit;

require __DIR__ . '/../src/bootstrap.php';

const ORIGIN = 'http://localhost:8081';
const VISITOR = 'a0a00000-0000-4000-8000-000000000001';
const EVENT = 'b0b00000-0000-4000-8000-000000000001';

function same(mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException('Expected ' . var_export($expected, true) . ', received ' . var_export($actual, true));
    }
}

function payload(array $changes = []): string
{
    return json_encode(array_replace(['page' => '/products', 'visitor_id' => VISITOR, 'event_id' => EVENT], $changes), JSON_THROW_ON_ERROR);
}

function rejectVisit(string $body, string $origin = ORIGIN): void
{
    try {
        Visit::fromJson($origin, $body);
    } catch (InvalidArgumentException $exception) {
        return;
    }
    throw new RuntimeException('Expected visit validation to fail.');
}

function rejectRange(string $from, string $to): void
{
    try {
        DateRange::fromDates($from, $to);
    } catch (InvalidArgumentException $exception) {
        return;
    }
    throw new RuntimeException('Expected date validation to fail.');
}

function testValidVisit(): void
{
    $visit = Visit::fromJson(ORIGIN, payload());
    same(ORIGIN, $visit->origin);
    same('/products', $visit->pagePath);
    same(VISITOR, $visit->visitorId);
    same(EVENT, $visit->eventId);
}

function testUuidNormalization(): void
{
    $visit = Visit::fromJson(ORIGIN, payload(['visitor_id' => strtoupper(VISITOR)]));
    same(VISITOR, $visit->visitorId);
}

function testMalformedPayload(): void
{
    foreach (['{', 'null', '[]', '{}', 'true', '"text"'] as $body) {
        rejectVisit($body);
    }
}

function testWrongFieldTypes(): void
{
    foreach ([null, 123, [], true] as $value) {
        rejectVisit(payload(['page' => $value]));
        rejectVisit(payload(['visitor_id' => $value]));
    }
}

function testInvalidUuids(): void
{
    foreach (['', 'not-an-id', 'a0a00000-0000-1000-8000-000000000001', VISITOR . "\n"] as $value) {
        rejectVisit(payload(['visitor_id' => $value]));
        rejectVisit(payload(['event_id' => $value]));
    }
}

function testPathValidation(): void
{
    foreach (['', 'https://example.com/', '/a?email=secret', '/a#fragment', '/a b', "/a\n", '/a\\b', '/' . str_repeat('a', 1024)] as $value) {
        rejectVisit(payload(['page' => $value]));
    }
    foreach (['/', '/A', '/a', '/c%20d', '/' . str_repeat('a', 1023)] as $value) {
        same($value, Visit::fromJson(ORIGIN, payload(['page' => $value]))->pagePath);
    }
}

function testOriginAllowlist(): void
{
    same(true, Origin::isAllowed(ORIGIN, [ORIGIN]));
    same(false, Origin::isAllowed('https://other.example', [ORIGIN]));
    same(true, Origin::isValid('https://example.com'));
    same(true, Origin::isValid('http://127.0.0.1:8081'));
}

function testInvalidOrigins(): void
{
    foreach (['null', '', 'ftp://example.com', 'https://example.com/path', 'https://example.com/', 'https://user@example.com', 'https://example.com?x=1', "https://example.com\r\nX-Test: hi", 'https://example.com:443', 'https://EXAMPLE.com'] as $value) {
        same(false, Origin::isValid($value));
        rejectVisit(payload(), $value);
    }
}

function testInclusiveDateRange(): void
{
    $range = DateRange::fromDates('2026-12-14', '2026-12-16');
    same('2026-12-14 00:00:00', $range->start->format('Y-m-d H:i:s'));
    same('2026-12-17 00:00:00', $range->endExclusive->format('Y-m-d H:i:s'));
    same('2026-12-16', $range->through());
    same('UTC', $range->start->getTimezone()->getName());
}

function testSingleDayAndLeapDay(): void
{
    $range = DateRange::fromDates('2024-02-29', '2024-02-29');
    same('2024-03-01', $range->endExclusive->format('Y-m-d'));
}

function testInvalidDates(): void
{
    foreach (['2026-02-29', '2026-02-30', '2026-2-01', '', 'tomorrow', "2026-12-01\0", '0000-01-01', '9999-12-31'] as $value) {
        rejectRange($value, '2026-12-16');
    }
    rejectRange('2026-12-17', '2026-12-16');
    rejectRange('2025-01-01', '2026-12-16');
    same('2025-12-31', DateRange::fromDates('2025-01-01', '2025-12-31')->through());
}

function testDefaultRange(): void
{
    $range = DateRange::lastSevenDays(new DateTimeImmutable('2026-12-16 00:30:00+01:00'));
    same('2026-12-09', $range->from());
    same('2026-12-15', $range->through());
}

function testEscape(): void
{
    same('&lt;script&gt;&quot;&amp;', Http::escape('<script>"&'));
}

function testConfig(): void
{
    $previous = getenv('TRACKING_ORIGINS');
    try {
        putenv('TRACKING_ORIGINS=http://localhost:8081, https://example.com/,http://localhost:8081');
        same([ORIGIN, 'https://example.com'], Config::origins());
    } finally {
        if ($previous === false) {
            putenv('TRACKING_ORIGINS');
        } else {
            putenv('TRACKING_ORIGINS=' . $previous);
        }
    }
}

$tests = [
    'testValidVisit', 'testUuidNormalization', 'testMalformedPayload', 'testWrongFieldTypes',
    'testInvalidUuids', 'testPathValidation', 'testOriginAllowlist', 'testInvalidOrigins',
    'testInclusiveDateRange', 'testSingleDayAndLeapDay', 'testInvalidDates', 'testDefaultRange',
    'testEscape', 'testConfig',
];
$failures = 0;
foreach ($tests as $test) {
    try {
        $test();
        echo "PASS $test\n";
    } catch (Throwable $exception) {
        $failures++;
        fwrite(STDERR, "FAIL $test: {$exception->getMessage()}\n");
    }
}
printf("\n%d/%d tests passed.\n", count($tests) - $failures, count($tests));
exit($failures === 0 ? 0 : 1);
