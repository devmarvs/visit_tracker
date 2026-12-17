/* One event per document load. No cookies or third-party dependencies. */
(function initializeTracker() {
    'use strict';
    const script = document.currentScript;
    if (!script || window.__trafficTrackerLoaded) return;
    window.__trafficTrackerLoaded = true;

    function createUuid() {
        if (typeof crypto.randomUUID === 'function') return crypto.randomUUID();
        const bytes = crypto.getRandomValues(new Uint8Array(16));
        bytes[6] = (bytes[6] & 15) | 64;
        bytes[8] = (bytes[8] & 63) | 128;
        const hex = [];
        for (const byte of bytes) hex.push(byte.toString(16).padStart(2, '0'));
        return hex.slice(0, 4).join('') + '-' + hex.slice(4, 6).join('') + '-' +
            hex.slice(6, 8).join('') + '-' + hex.slice(8, 10).join('') + '-' + hex.slice(10).join('');
    }

    function getVisitorId() {
        const key = 'traffic-tracker.visitor';
        const existing = localStorage.getItem(key);
        if (existing && /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i.test(existing)) {
            return existing;
        }
        const id = createUuid();
        localStorage.setItem(key, id);
        return id;
    }

    function reportFailure() {
        // Tracking should never break the host website.
    }

    try {
        const endpoint = new URL('api/track.php', script.src);
        const event = {
            page: window.location.pathname,
            visitor_id: getVisitorId(),
            event_id: createUuid()
        };
        fetch(endpoint.href, {
            method: 'POST',
            mode: 'cors',
            credentials: 'omit',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(event),
            keepalive: true
        }).catch(reportFailure);
    } catch (error) {
        // If storage is blocked, skip the visit rather than overcounting unique visitors.
        reportFailure();
    }
}());
