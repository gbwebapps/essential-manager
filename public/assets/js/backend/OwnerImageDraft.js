import { OwnerDraft } from './OwnerDraft.js';

/** Bozze dei task e delle note: conserva le rotte e il contesto del proprietario. */
export class OwnerImageDraft extends OwnerDraft {
    constructor(options) { super(options); }

    /**
     * Mantiene conteggi e data reale senza inviare metadati come campi editabili.
     * @param {string} kind Tipo task/note.
     * @param {object} values Dati validati dal server.
     * @param {string} id Identita locale della bozza.
     * @param {string} previewOutput Anteprima generata dalla vista server.
     * @param {boolean} render Aggiorna anche la lista visibile.
     * @returns {string} Identita locale della bozza aggiornata.
     */
    upsert(kind, values, id = '', previewOutput, render = true) {
        if (kind === 'task') {
            const previous = this.find(kind, id);
            const original = this.originals.task.get(values.uuid || previous?.uuid);
            const count = Number(original?.image_count ?? previous?.image_count ?? 0);
            const template = document.createElement('template'); template.innerHTML = previewOutput;
            const badge = template.content.querySelector('[data-image-count]');
            if (badge) badge.textContent = String(count + (this.taskImages?.upload?.files.length || 0));
            if (previous?.previewOutput) {
                const old = document.createElement('template'); old.innerHTML = previous.previewOutput;
                const cover = old.content.querySelector('[data-task-cover]');
                if (cover) template.content.querySelector('[data-task-cover]')?.replaceWith(cover.cloneNode(true));
                const date = old.content.querySelector('[data-task-created-at]');
                if (date && !template.content.querySelector('[data-task-created-at]')) template.content.querySelector('.task-related-meta')?.append(date.cloneNode(true));
            }
            values = {...values, image_count:count};
            previewOutput = template.innerHTML;
        }
        return super.upsert(kind, values, id, previewOutput, render);
    }

    /** @param {string} uuid Task della galleria autorizzata. @param {number} count Conteggio persistito ricevuto dal componente. @returns {void} Aggiorna il badge conservando bozze e collapse. */
    updateTaskImageCount(uuid, count) {
        const original = this.originals.task.get(uuid);
        if (original) original.image_count = count;
        for (const item of this.items.task.filter(item => item.uuid === uuid)) {
            item.image_count = count;
            const total = count + (this.taskImages?.filesFor(item.draftId).length || 0);
            const template = document.createElement('template'); template.innerHTML = item.previewOutput;
            const badge = template.content.querySelector('[data-image-count]');
            if (badge) badge.textContent = String(total);
            item.previewOutput = template.innerHTML;
            this.root?.querySelectorAll('[data-draft-item]').forEach(article => {
                if (article.dataset.draftItem === item.draftId) article.querySelector('[data-image-count]')?.replaceChildren(String(total));
            });
        }
    }

    /** I file restano separati dai dati JSON della bozza, associati al solo task corrispondente. */
    appendTo(body) {
        super.appendTo(body);
        if (this.editing) return;
        this.items.task.forEach((item, index) => {
            for (const {id,file} of this.taskImages?.filesFor(item.draftId) || []) body.append(`task_images[${index}][${id}]`, file);
        });
    }

    /** Include anche un task con soli nuovi file, mantenendo versioni e ordine delle operazioni originarie. */
    appendEdit(body) {
        super.appendEdit(body);
        const related = JSON.parse(body.get('related'));
        const changed = this.items.task.filter(item => {
            const original = this.originals.task.get(item.uuid);
            return !original || this.comparable('task', original) !== this.comparable('task', item);
        });
        for (const item of this.items.task) {
            const files = this.taskImages?.filesFor(item.draftId) || [];
            if (!files.length) continue;
            let index = changed.findIndex(value => value.draftId === item.draftId);
            if (index < 0) {
                index = related.task.length;
                related.task.push({uuid:item.uuid,version:item.version,data:this.taskPayload(item)});
            }
            for (const {id,file} of files) body.append(`task_images[${index}][${id}]`, file);
        }
        body.set('related', JSON.stringify(related));
    }

    /** Solo il task interessato deve essere salvato prima di una transizione persistente. */
    taskActionReady(uuid) {
        const item = this.items.task.find(item => item.uuid === uuid);
        const original = this.originals.task.get(uuid);
        return Boolean(item && original && this.comparable('task', item) === this.comparable('task', original)
            && !this.taskImages?.filesFor(item.draftId).length);
    }

    /** Aggiorna la sola bozza interessata, senza cancellare note, immagini o altri task non salvati. */
    async acceptTaskAction(data) {
        const index = this.items.task.findIndex(item => item.uuid === data.uuid);
        if (index < 0) return;
        if (data.archived) {
            this.items.task.splice(index, 1);
            this.originals.task.delete(data.uuid);
        } else {
            const holder = document.createElement('template'); holder.innerHTML = data.output;
            const article = [...holder.content.querySelectorAll('[data-draft-record]')].find(row => row.dataset.relatedTaskUuid === data.uuid);
            if (!article) throw new Error('Missing updated task');
            const record = JSON.parse(article.dataset.draftRecord);
            this.originals.task.set(data.uuid, structuredClone(record));
            this.items.task[index] = {...record, draftId:this.items.task[index].draftId, previewOutput:article.outerHTML};
        }
        this.updateDirty();
        await this.render('task');
    }

    reset(resetOwnerForm = false) { this.taskImages?.clear(); super.reset(resetOwnerForm); }
    hydrate() {
        const replacing = this.boundRoot !== this.root;
        if (replacing) this.taskImages?.clear();
        super.hydrate();
        // I pulsanti SSR devono puntare subito alla bozza, anche durante il primo render animato.
        if (replacing) for (const kind of ['task', 'note']) {
            for (const article of this.root?.querySelectorAll(`[data-${this.owner}-related-panel="${kind}"] [data-draft-record]`) || []) {
                const uuid = JSON.parse(article.dataset.draftRecord).uuid;
                const item = this.items[kind].find(value => value.uuid === uuid);
                if (!item) continue;
                article.dataset.draftItem = item.draftId;
                article.querySelectorAll('[data-draft-id]').forEach(button => { button.dataset.draftId = item.draftId; });
                article.querySelectorAll('[data-draft-remove]').forEach(button => { button.dataset.draftRemove = item.draftId; });
            }
        }
    }
}
