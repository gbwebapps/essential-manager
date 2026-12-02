/**
 * I riepiloghi di errore opzionali occupano spazio solo se contengono un messaggio.
 * I campi mantengono invece i propri spazi di validazione riservati.
 */
const selector = '[data-draft-errors], [data-modal-note-errors]';

function syncSummary(node) {
    if (!node.isConnected) return;
    node.querySelectorAll('[data-work-field-error]').forEach(error => {
        error.hidden = error.textContent.trim() === '';
    });
    node.hidden = node.textContent.trim() === '';
}

function collectAdded(node, summaries) {
    if (node.nodeType !== Node.ELEMENT_NODE) return;
    if (node.matches(selector)) summaries.add(node);
    node.querySelectorAll(selector).forEach(summary => summaries.add(summary));
}

document.querySelectorAll(selector).forEach(syncSummary);
new MutationObserver(changes => {
    const summaries = new Set();
    for (const change of changes) {
        const target = change.target.nodeType === Node.ELEMENT_NODE ? change.target : change.target.parentElement;
        const summary = target?.closest(selector);
        if (summary) summaries.add(summary);
        for (const node of change.addedNodes) collectAdded(node, summaries);
    }
    summaries.forEach(syncSummary);
}).observe(document.body, {subtree: true, childList: true, characterData: true});
