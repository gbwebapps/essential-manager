/** Conserva la coda locale e aggiorna solo i comandi che dipendono dallo stato del task. */
export function syncTaskDocumentsWritable(scope) {
    scope.querySelectorAll('[data-task-documents]').forEach(root => {
        const writable = root.dataset.documentsWritable === 'true';
        root.querySelectorAll('[data-documents-input]').forEach(input => { input.disabled = !writable; });
        root.querySelectorAll('[data-documents-select], [data-documents-save] button[type="submit"], [data-document-delete]').forEach(button => { button.hidden = !writable; });
        const body = root.querySelector('[data-documents-drop]')?.closest('.card-body');
        if (body) body.hidden = !writable;
    });
}
