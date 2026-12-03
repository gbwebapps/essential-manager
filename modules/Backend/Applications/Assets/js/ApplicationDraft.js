import { OwnerImageDraft } from './OwnerImageDraft.js';

/** Bozze del modulo Applications, con immagini conservate in memoria fino al salvataggio del proprietario. */
export class ApplicationDraft extends OwnerImageDraft {
    constructor(options) { super({ ...options, module: 'applications' }); }
    /** Badge persistito più file della selezione locale; nessun metadato entra nel payload. */
    upsert(kind, values, id = '', previewOutput, render = true) {
        if (kind === 'task') {
            const previous = this.find(kind, id);
            const original = this.originals.task.get(values.uuid || previous?.uuid);
            const count = Number(original?.document_count ?? previous?.document_count ?? 0);
            const template = document.createElement('template'); template.innerHTML = previewOutput;
            const badge = template.content.querySelector('[data-document-count]');
            if (badge) badge.textContent = String(count + (this.taskDocuments?.manager?.files.length || 0));
            values = {...values, document_count:count};
            previewOutput = template.innerHTML;
        }
        return super.upsert(kind, values, id, previewOutput, render);
    }

    updateTaskDocumentCount(uuid, count) {
        const original = this.originals.task.get(uuid);
        if (original) original.document_count = count;
        for (const item of this.items.task.filter(item => item.uuid === uuid)) {
            item.document_count = count;
            const total = count + (this.taskDocuments?.filesFor(item.draftId).length || 0);
            const template = document.createElement('template'); template.innerHTML = item.previewOutput;
            template.content.querySelector('[data-document-count]')?.replaceChildren(String(total));
            item.previewOutput = template.innerHTML;
            this.root?.querySelectorAll('[data-draft-item]').forEach(article => {
                if (article.dataset.draftItem === item.draftId) article.querySelector('[data-document-count]')?.replaceChildren(String(total));
            });
        }
    }

    appendTo(body) {
        super.appendTo(body);
        if (this.editing) return;
        this.items.task.forEach((item, index) => {
            this.taskDocuments?.filesFor(item.draftId).forEach((file, key) => body.append(`task_documents[${index}][${key}]`, file));
        });
    }

    appendEdit(body) {
        super.appendEdit(body);
        const related = JSON.parse(body.get('related'));
        const changed = this.items.task.filter(item => {
            const original = this.originals.task.get(item.uuid);
            return !original || this.comparable('task', original) !== this.comparable('task', item);
        });
        for (const item of this.items.task) {
            const files = this.taskDocuments?.filesFor(item.draftId) || [];
            if (!files.length) continue;
            let index = item.uuid ? related.task.findIndex(operation => operation.uuid === item.uuid && !operation.deleted) : changed.findIndex(value => value.draftId === item.draftId);
            if (index < 0) {
                index = related.task.length;
                related.task.push({uuid:item.uuid,version:item.version,data:this.taskPayload(item)});
            }
            files.forEach((file, key) => body.append(`task_documents[${index}][${key}]`, file));
        }
        body.set('related', JSON.stringify(related));
    }

    taskActionReady(uuid) {
        const item = this.items.task.find(item => item.uuid === uuid);
        return super.taskActionReady(uuid) && !this.taskDocuments?.filesFor(item?.draftId).length;
    }

    reset(resetOwnerForm = false) { this.taskDocuments?.clear(); super.reset(resetOwnerForm); }
    hydrate() {
        if (this.boundRoot !== this.root) this.taskDocuments?.clear();
        super.hydrate();
    }
    applicationName() { return this.ownerName(); }
}
