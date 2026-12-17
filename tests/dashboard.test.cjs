const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { join } = require('node:path');
const { runInNewContext } = require('node:vm');
const source = readFileSync(join(__dirname, '../public/assets/dashboard.js'), 'utf8');

function element() {
    return {
        open: false, value: '', textContent: '', selected: false, focused: false,
        events: {},
        addEventListener(name, callback) { this.events[name] = callback; },
        click() { return this.events.click(); },
        showModal() { this.open = true; },
        close() { this.open = false; },
        focus() { this.focused = true; },
        select() { this.selected = true; }
    };
}

function setup(secure = true, rejectClipboard = false) {
    const elements = {};
    for (const id of ['snippet-dialog', 'snippet', 'copy-status', 'show-snippet', 'close-snippet', 'copy-snippet', 'empty-snippet']) {
        elements[id] = element();
    }
    elements.snippet.value = '<script src="http://localhost:8080/tracker.js" defer></script>';
    const clipboard = {
        value: '',
        writeText(value) {
            if (rejectClipboard) return Promise.reject(new Error('Clipboard permission denied'));
            this.value = value;
            return Promise.resolve();
        }
    };
    function getElementById(id) { return elements[id] || null; }
    runInNewContext(source, { document: { getElementById }, navigator: { clipboard }, window: { isSecureContext: secure } });
    return { elements, clipboard };
}

function opensAndCloses() {
    const { elements } = setup();
    elements['show-snippet'].click();
    assert.equal(elements['snippet-dialog'].open, true);
    elements['close-snippet'].click();
    assert.equal(elements['snippet-dialog'].open, false);
    elements['empty-snippet'].click();
    assert.equal(elements['snippet-dialog'].open, true);
}

async function copiesSnippet() {
    const { elements, clipboard } = setup();
    elements['copy-snippet'].click();
    await new Promise(function wait(resolve) { setImmediate(resolve); });
    assert.equal(clipboard.value, elements.snippet.value);
    assert.equal(elements['copy-status'].textContent, 'Tracking code copied.');
}

async function manualFallback() {
    const { elements } = setup(false);
    elements['copy-snippet'].click();
    assert.equal(elements.snippet.selected, true);
    assert.match(elements['copy-status'].textContent, /Ctrl\+C/);
    const denied = setup(true, true).elements;
    denied['copy-snippet'].click();
    await new Promise(function wait(resolve) { setImmediate(resolve); });
    assert.equal(denied.snippet.selected, true);
}

test('opens and closes the tracking-code dialog from both buttons', opensAndCloses);
test('copies the complete tracking snippet', copiesSnippet);
test('provides a manual copy fallback when clipboard access fails', manualFallback);
