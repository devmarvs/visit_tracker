const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { join } = require('node:path');
const { runInNewContext } = require('node:vm');
const { webcrypto } = require('node:crypto');
const tracker = readFileSync(join(__dirname, '../public/tracker.js'), 'utf8');

function browser(storage = new Map(), pathname = '/demo/', blocked = false) {
    const requests = [];
    function getItem(key) {
        if (blocked) throw new Error('Storage disabled');
        return storage.get(key) || null;
    }
    function setItem(key, value) { storage.set(key, value); }
    function fetch(url, options) {
        requests.push({ url, options, event: JSON.parse(options.body) });
        return Promise.resolve({ ok: true });
    }
    const context = {
        document: { currentScript: { src: 'http://localhost:8080/tracker.js' } },
        window: { location: { pathname, search: '?secret=1', hash: '#secret' } },
        localStorage: { getItem, setItem }, crypto: webcrypto, URL, Uint8Array, fetch
    };
    return { context, requests, storage };
}

function run(browserState) { runInNewContext(tracker, browserState.context); }

function tracksPage() {
    const state = browser();
    run(state);
    assert.equal(state.requests.length, 1);
    const request = state.requests[0];
    assert.equal(request.url, 'http://localhost:8080/api/track.php');
    assert.equal(request.event.page, '/demo/');
    assert.equal(request.options.credentials, 'omit');
    assert.equal(request.options.keepalive, true);
    assert.equal(request.options.method, 'POST');
    assert.match(request.event.visitor_id, /^[0-9a-f-]{36}$/);
    assert.notEqual(request.event.visitor_id, request.event.event_id);
}

function retainsVisitor() {
    const first = browser();
    run(first);
    const second = browser(first.storage, '/demo/products.php');
    run(second);
    assert.equal(first.requests[0].event.visitor_id, second.requests[0].event.visitor_id);
    assert.notEqual(first.requests[0].event.event_id, second.requests[0].event.event_id);
    assert.equal(second.requests[0].event.page, '/demo/products.php');
}

function separateBrowser() {
    const first = browser();
    const second = browser();
    run(first);
    run(second);
    assert.notEqual(first.requests[0].event.visitor_id, second.requests[0].event.visitor_id);
}

function duplicateScript() {
    const state = browser();
    run(state);
    run(state);
    assert.equal(state.requests.length, 1);
}

function blockedStorage() {
    const state = browser(new Map(), '/', true);
    run(state);
    assert.equal(state.requests.length, 0);
}

function fallbackUuid() {
    const state = browser();
    state.context.crypto = { getRandomValues: webcrypto.getRandomValues.bind(webcrypto) };
    run(state);
    assert.match(state.requests[0].event.visitor_id, /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/);
}

function invalidStorageId() {
    const state = browser(new Map([['traffic-tracker.visitor', 'invalid']]));
    run(state);
    assert.notEqual(state.requests[0].event.visitor_id, 'invalid');
}

test('sends a page path, never query or fragment', tracksPage);
test('reuses visitor ID across pages, generates a new event ID', retainsVisitor);
test('different browser storage means different visitor', separateBrowser);
test('duplicate script execution sends only one event', duplicateScript);
test('blocked storage does not create inflated counts', blockedStorage);
test('UUID fallback uses browser crypto', fallbackUuid);
test('replaces an invalid stored ID', invalidStorageId);
