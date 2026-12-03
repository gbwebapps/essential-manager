import { DocumentsManager } from './components/Documents.js';

/** Adatta il componente nativo al ciclo di vita dei modali Applications, senza upload delle bozze. */
export class ApplicationTaskDocuments {
    constructor(modal, changed, countChanged) {
        this.modal = modal;
        this.wrapper = modal.querySelector('[data-application-task-documents]');
        this.empty = this.wrapper.innerHTML;
        this.changed = changed;
        this.countChanged = countChanged;
        this.staged = new Map();
        this.wrapper.addEventListener('documents:pending', changed);
    }

    reset(record = null, keepList = false) {
        const same = record?.uuid && this.manager?.root.dataset.uuid === record.uuid;
        const output = keepList && same ? this.manager.root.querySelector('[data-documents-list]').innerHTML : record?.documentsOutput;
        this.manager?.destroy();
        this.wrapper.innerHTML = this.empty;
        this.manager = DocumentsManager.mountAll(this.wrapper, {onChange: detail => this.syncCount(detail.uuid, detail.count)})[0];
        const list = document.createElement('div'); list.className = 'card-body pt-0'; list.dataset.documentsList = ''; list.hidden = !record?.uuid;
        this.manager.root.append(list);
        this.manager.root.querySelector('[data-documents-select]').parentElement.append(this.wrapper.querySelector('[data-task-documents-reload-template]').content.cloneNode(true));
        this.manager.root.dataset.uuid = record?.uuid || '';
        this.manager.files = [...this.filesFor(record?.draftId)];
        this.manager.sync(false);
        this.applyRecord({...record, documentsOutput: output});
        this.changed();
    }

    applyRecord(record) {
        if (!this.manager || !record || this.manager.root.dataset.uuid !== (record.uuid || '')) return;
        const root = this.manager.root;
        if (typeof record.documentsOutput === 'string') root.querySelector('[data-documents-list]').innerHTML = record.documentsOutput;
        if (Number.isSafeInteger(record.document_count)) this.syncCount(record.uuid, record.document_count);
        root.querySelector('[data-documents-reload]').hidden = !record.uuid;
        const writable = record.imagesWritable !== false;
        root.querySelector('[data-documents-select]').hidden = !writable;
        root.querySelector('[data-documents-drop]').closest('.card-body').hidden = !writable;
        this.manager.input().disabled = !writable;
    }

    syncCount(uuid, count) {
        if (!uuid || !Number.isSafeInteger(count)) return;
        this.countChanged(uuid, count);
        document.querySelectorAll('[data-related-task-uuid]:not([data-draft-item])').forEach(article => {
            if (article.dataset.relatedTaskUuid === uuid) article.querySelector('[data-document-count]')?.replaceChildren(String(count));
        });
    }

    filesFor(id) { return this.staged.get(id) || []; }
    hasChanges(id) {
        const stored = this.filesFor(id), selected = this.manager?.files || [];
        return selected.length !== stored.length || selected.some((file, index) => file !== stored[index]);
    }
    commit(id) {
        if (this.manager.files.length) this.staged.set(id, [...this.manager.files]);
        else this.staged.delete(id);
        this.changed();
    }
    hasPending(items = []) {
        const present = new Set(items.map(item => item.draftId));
        for (const id of this.staged.keys()) if (!present.has(id)) this.staged.delete(id);
        return Boolean(this.manager?.files.length || items.some(item => this.filesFor(item.draftId).length));
    }
    /** Il renderer nativo riceve solo errori documenti, nel proprio formato indicizzato. */
    showErrors(errors = {}) {
        const documentErrors = Object.fromEntries(Object.entries(errors)
            .filter(([field]) => field === 'documents' || /^documents[._]\d+$/.test(field))
            .map(([field, message]) => [field.replace(/^documents_/, 'documents.'), message]));
        this.manager?.showErrors(documentErrors);
    }
    clear() { this.staged.clear(); this.reset(); }
}
