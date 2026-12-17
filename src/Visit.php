<?php

declare(strict_types=1);

namespace Tracker;

use InvalidArgumentException;
use JsonException;

final readonly class Visit
{
    private function __construct(
        public string $origin,
        public string $pagePath,
        public string $visitorId,
        public string $eventId,
    ) {
    }

    public static function fromJson(string $origin, string $body): self
    {
        if (!Origin::isValid($origin)) {
            throw new InvalidArgumentException('Invalid website origin.');
        }
        try {
            $data = json_decode($body, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException('Invalid JSON body.', 0, $exception);
        }
        if (!is_array($data)) {
            throw new InvalidArgumentException('Expected a JSON object.');
        }
        foreach (['page', 'visitor_id', 'event_id'] as $field) {
            if (!isset($data[$field]) || !is_string($data[$field])) {
                throw new InvalidArgumentException('Missing or invalid ' . $field . '.');
            }
        }
        $page = $data['page'];
        // Browser location.pathname is already URL-encoded; don't decode reserved characters.
        if (strlen($page) > 1024 || !str_starts_with($page, '/')
            || preg_match('/[\x00-\x20\x7f?#\\\\]/', $page) || preg_match('//u', $page) !== 1) {
            throw new InvalidArgumentException('Expected a page path, without query or fragment.');
        }
        foreach (['visitor_id', 'event_id'] as $field) {
            if (!self::isUuid($data[$field])) {
                throw new InvalidArgumentException('Invalid ' . $field . '.');
            }
        }
        return new self($origin, $page, strtolower($data['visitor_id']), strtolower($data['event_id']));
    }

    private static function isUuid(string $value): bool
    {
        return preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/i', $value) === 1;
    }
}
