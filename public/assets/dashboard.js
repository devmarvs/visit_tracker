'use strict';

const dialog = document.getElementById('snippet-dialog');
const snippet = document.getElementById('snippet');
const statusText = document.getElementById('copy-status');

function openSnippet() {
    statusText.textContent = '';
    dialog.showModal();
}

function closeSnippet() {
    dialog.close();
}

function copySuccess() {
    statusText.textContent = 'Tracking code copied.';
}

function selectForManualCopy() {
    snippet.focus();
    snippet.select();
    statusText.textContent = 'Code selected. Press Ctrl+C or Command+C to copy.';
}

function copySnippet() {
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(snippet.value).then(copySuccess).catch(selectForManualCopy);
    } else {
        selectForManualCopy();
    }
}

document.getElementById('show-snippet').addEventListener('click', openSnippet);
document.getElementById('close-snippet').addEventListener('click', closeSnippet);
document.getElementById('copy-snippet').addEventListener('click', copySnippet);
const emptyButton = document.getElementById('empty-snippet');
if (emptyButton) emptyButton.addEventListener('click', openSnippet);
