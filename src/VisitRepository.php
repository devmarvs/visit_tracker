<?php

declare(strict_types=1);

namespace Tracker;

use PDO;

final class VisitRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function record(Visit $visit): void
    {
        // Replaying the same event must not inflate page views or change the original timestamp.
        $statement = $this->pdo->prepare(
            'INSERT INTO visits (origin, page_path, visitor_id, event_id, visited_at)
             VALUES (:origin, :page, :visitor, :event, UTC_TIMESTAMP(6))
             ON DUPLICATE KEY UPDATE event_id = event_id'
        );
        $statement->execute([
            'origin' => $visit->origin,
            'page' => $visit->pagePath,
            'visitor' => $visit->visitorId,
            'event' => $visit->eventId,
        ]);
    }

    public function report(string $origin, DateRange $range): array
    {
        $params = [
            'origin' => $origin,
            'start' => $range->start->format('Y-m-d H:i:s'),
            'end' => $range->endExclusive->format('Y-m-d H:i:s'),
        ];
        $statement = $this->pdo->prepare(
            'SELECT page_path, COUNT(DISTINCT visitor_id) AS unique_visits, COUNT(*) AS page_views
             FROM visits
             WHERE origin = :origin AND visited_at >= :start AND visited_at < :end
             GROUP BY page_path
             ORDER BY unique_visits DESC, page_path ASC'
        );
        $statement->execute($params);
        $pages = $statement->fetchAll();

        // Page-level unique counts cannot be added to get the website-level count.
        $statement = $this->pdo->prepare(
            'SELECT COUNT(DISTINCT visitor_id) AS unique_visitors, COUNT(*) AS page_views
             FROM visits
             WHERE origin = :origin AND visited_at >= :start AND visited_at < :end'
        );
        $statement->execute($params);
        $summary = $statement->fetch();
        return ['summary' => $summary, 'pages' => $pages];
    }
}
