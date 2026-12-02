import { renderDraftItems } from './DraftItems.js';
import { startPanelLoader } from '../components/PanelLoader.js';
import { apiFetch, urlbase, askConfirm, markUnsavedClean, setUnsavedExternalState, showAlert } from './backend.js';

/** Bozza privata della pagina: nessuna sessione, storage o scrittura sul database. */
export class OwnerDraft {
    constructor({ module, replacePanel, resetModals, isBusy = () => false, hasExternalChanges = () => false, onStateChange = () => {} }) {
        const owners = { projects: 'project', applications: 'application' };
        if (!Object.hasOwn(owners, module)) throw new Error('Unsupported draft owner');
        this.module = module;
        this.owner = owners[module];
        this.isBusy = isBusy;
        this.hasExternalChanges = hasExternalChanges;
        this.onStateChange = onStateChange;
        this.replacePanel = replacePanel;
        this.resetModals = resetModals;
        this.items = { task: [], note: [] };
        this.editing = Boolean(document.getElementById(`${this.module}-edit`));
        this.originals = { task: new Map(), note: new Map() };
        this.nextId = 0;
        this.generation = 0;
        this.renderQueue = Promise.resolve();
        this.labels = JSON.parse(this.root?.dataset.draftMessages || '{}');

        document.addEventListener('click', async event => {
            const button = event.target.closest('[data-draft-remove], [data-related-reload]');
            const panel = button?.closest(`[data-${this.owner}-draft-panel]`);
            if ( ! panel || button.disabled || ! this.root?.contains(panel) || this.isBusy() || panel.dataset.ownerStepsBusy === 'true') return;
            const kind = panel.dataset[`${this.owner}RelatedPanel`];
            if ( ! Object.hasOwn(this.items, kind)) return;
            if (button.hasAttribute('data-draft-remove')) {
                const generation = this.generation;
                if ( ! await askConfirm(this.text('removeConfirm')) || generation !== this.generation || this.isBusy()) return;
                this.items[kind] = this.items[kind].filter(item => item.draftId !== button.dataset.draftRemove);
                this.updateDirty();
            }
            const stopLoader = button.hasAttribute('data-related-reload') ? startPanelLoader(button) : null;
            try {
                await this.render(kind);
            } finally {
                stopLoader?.();
            }
        });

        // pagehide avviene solo dopo l'eventuale conferma di uscita.
        window.addEventListener('pagehide', () => this.reset(true));
        window.addEventListener('pageshow', event => {
            if (event.persisted) {
                this.reset(true);
                // Una pagina ripristinata dalla cache riparte con tutti i gestori di uscita inizializzati.
                window.location.reload();
            }
        });
    }

    /** Inizializza le bozze dai record autorizzati della vista, senza storage o scritture. */
    hydrate() {
        if (!this.editing || this.boundRoot === this.root) return;
        this.boundRoot = this.root;
        this.generation++;
        this.items = { task: [], note: [] };
        this.originals = { task: new Map(), note: new Map() };
        this.labels = JSON.parse(this.root?.dataset.draftMessages || '{}');
        for (const kind of ['task', 'note']) {
            const panel = this.root?.querySelector(`[data-${this.owner}-related-panel="${kind}"]`);
            for (const article of panel?.querySelectorAll('[data-draft-record]') || []) {
                const record = JSON.parse(article.dataset.draftRecord);
                const item = { ...record, draftId: `draft-${kind}-${++this.nextId}`, previewOutput: article.outerHTML };
                this.originals[kind].set(record.uuid, structuredClone(record));
                this.items[kind].push(item);
            }
            this.render(kind);
        }
        this.updateDirty();
    }

    /** Confronta i dati effettivi, indipendentemente dall'ordine delle proprietà JSON. */
    comparable(kind, value) {
        const data = kind === 'note'
            ? { uuid: value.uuid || '', version: value.version || '', content: value.content }
            : {
                uuid: value.uuid || '', version: value.version || '', title: value.title,
                description: value.description, status: value.status, notes: value.notes || [],
                steps: (value.steps || []).map(step => ({
                    uuid: step.uuid || '', title: step.title, completed: Boolean(step.completed), notes: step.notes || []
                }))
            };
        const canonical = item => {
            if (Array.isArray(item)) return item.map(canonical);
            if (!item || typeof item !== 'object') return item;
            return Object.fromEntries(Object.keys(item).sort().map(key => [key, canonical(item[key])]));
        };
        return JSON.stringify(canonical(data));
    }

    /** Rimuove gli indicatori di anteprima e conserva solo i campi del contratto dell'editor. */
    taskPayload(record) {
        const notes = items => (items || []).map(note => Object.fromEntries(
            ['uuid', 'version', 'content', 'deleted'].filter(key => note[key] !== undefined).map(key => [key, note[key]])
        ));
        return {
            ...(record.uuid ? { uuid: record.uuid } : {}), title: record.title,
            description: record.description, status: record.status, notes: notes(record.notes),
            steps: record.steps.map(step => ({ uuid: step.uuid || '', title: step.title, notes: notes(step.notes) }))
        };
    }

    /** Invia soltanto le operazioni effettive di Edit, conservando versioni e appartenenze. */
    appendEdit(body) {
        const related = { task: [], note: [] };
        for (const kind of ['task', 'note']) {
            const present = new Set();
            for (const item of this.items[kind]) {
                if (item.uuid) present.add(item.uuid);
                const original = this.originals[kind].get(item.uuid);
                if (original && this.comparable(kind, original) === this.comparable(kind, item)) continue;
                related[kind].push({
                    ...(item.uuid ? { uuid: item.uuid, version: item.version } : {}),
                    data: kind === 'task' ? this.taskPayload(item) : { content: item.content }
                });
            }
            for (const [uuid, original] of this.originals[kind]) {
                if (!present.has(uuid)) related[kind].push({ uuid, version: original.version, deleted: '1' });
            }
        }
        body.set('related', JSON.stringify(related));
    }

    /**
     * Valida il riordino locale senza ricreare i nodi delle note o scrivere sul database.
     * @param {HTMLElement} list Elenco del task in bozza.
     * @param {HTMLElement[]} rows Nodi reali nel nuovo ordine.
     * @returns {Promise<boolean>} False ripristina l'ordine precedente.
     */
    async stageTaskOrder(list, rows) {
        const id = list.closest('[data-draft-item]')?.dataset.draftItem;
        const record = this.find('task', id);
        if (!record) return false;
        const signature = this.comparable('task', record);
        const reordered = { ...record, steps: rows.map(row => record.steps[Number(row.dataset.ownerStepIndex)]) };
        const body = new FormData();
        const append = (name, value) => {
            if (Array.isArray(value)) value.forEach((item, index) => append(`${name}[${index}]`, item));
            else if (value && typeof value === 'object') Object.entries(value).forEach(([key, item]) => append(`${name}[${key}]`, item));
            else body.set(name, String(value ?? ''));
        };
        Object.entries(this.taskPayload(reordered)).forEach(([key, value]) => append(key, value));
        body.set(`${this.owner}_uuid`, this.root.dataset[`${this.owner}Uuid`]);
        body.set('context', 'edit');
        if (record.uuid) body.set('version', record.version);
        const generation = this.generation;
        try {
            const response = await apiFetch(urlbase + 'backend/' + this.module + '/validateTaskDraft', { method: 'POST', body });
            const data = await response.json();
            const current = this.find('task', id);
            if (generation !== this.generation || !current || signature !== this.comparable('task', current)) return false;
            if (data.result !== true) { showAlert('danger', data.message || this.text('reloadError')); return false; }
            this.upsert('task', data.data, id, data.previewOutput, false);
            rows.forEach((row, index) => {
                row.dataset.ownerStepIndex = String(index);
                row.querySelector('.task-step-number').textContent = String(index + 1);
            });
            return true;
        } catch (_) {
            showAlert('danger', this.text('reloadError'));
            return false;
        }
    }

    get root() { return document.querySelector(`[data-${this.owner}-draft-root]`); }
    get form() { return document.querySelector(`#${this.module}-add, #${this.module}-edit`); }
    text(key) { return this.labels[key] || ''; }
    ownerName() { return this.form?.elements.namedItem('name')?.value.trim() || this.text(this.owner === 'project' ? 'unnamedProject' : 'unnamedApplication'); }

    find(kind, id) {
        const item = this.items[kind]?.find(candidate => candidate.draftId === id);
        return item ? structuredClone(item) : null;
    }

    /** Confronta la bozza con dati già normalizzati dal server, senza coinvolgere record persistiti. */
    hasChanges(kind, values, id = '') {
        const original = this.find(kind, id);
        if ( ! original) return true;
        if (this.editing) return this.comparable(kind, original) !== this.comparable(kind, values);
        const fields = kind === 'task' ? ['title', 'description', 'status'] : ['content'];
        if (fields.some(field => original[field] !== values[field])) return true;
        return kind === 'task' && (JSON.stringify(original.notes) !== JSON.stringify(values.notes || []) || JSON.stringify(original.steps) !== JSON.stringify(values.steps.map(step => ({ title: step.title, uuid: '', notes: step.notes || [] }))));
    }

    upsert(kind, values, id = '', previewOutput, render = true) {
        if ( ! Object.hasOwn(this.items, kind)) throw new Error('Invalid draft kind');
        if (typeof previewOutput !== 'string' || !previewOutput.trim()) throw new Error('Missing validated draft preview');
        const index = this.items[kind].findIndex(item => item.draftId === id);
        const draftId = index >= 0 ? this.items[kind][index].draftId : `draft-${kind}-${++this.nextId}`;
        const item = kind === 'task' ? {
            draftId, title: values.title.trim(), description: values.description.trim(), status: values.status,
            notes: (values.notes || []).map(note => ({ content: note.content })),
            steps: values.steps.map(step => ({ title: step.title.trim(), uuid: '', notes: (step.notes || []).map(note => ({ content: note.content })) }))
        } : { draftId, content: values.content.trim() };
        if (this.editing) {
            Object.assign(item, structuredClone(values));
            if (kind === 'task') item.steps = item.steps.map(step => ({ ...step, completed: Boolean(step.completed ?? (values.status === 'completed')) }));
            item.draftId = draftId;
        }
        item.previewOutput = previewOutput;
        if (index >= 0) this.items[kind][index] = item;
        else this.items[kind].push(item);
        this.updateDirty();
        if (render) this.render(kind);
        return draftId;
    }

    updateDirty() {
        const changed = this.editing ? ['task', 'note'].some(kind => {
            const originals = this.originals[kind];
            return this.items[kind].some(item => !originals.has(item.uuid) || this.comparable(kind, item) !== this.comparable(kind, originals.get(item.uuid)))
                || [...originals.keys()].some(uuid => !this.items[kind].some(item => item.uuid === uuid));
        }) : this.items.task.length > 0 || this.items.note.length > 0;
        setUnsavedExternalState(this.form, changed || this.hasExternalChanges());
        this.onStateChange();
    }

    /** L'unico invio comprende entità proprietaria, task, passi e note; gli ID locali non vengono inviati. */
    appendTo(formData) {
        if (this.editing) { this.appendEdit(formData); return; }
        this.items.task.forEach((task, index) => {
            for (const field of ['title', 'description', 'status']) formData.set(`tasks[${index}][${field}]`, task[field]);
            task.notes.forEach((note, noteIndex) => formData.set(`tasks[${index}][notes][${noteIndex}][content]`, note.content));
            task.steps.forEach((step, position) => {
                formData.set(`tasks[${index}][steps][${position}][title]`, step.title);
                step.notes.forEach((note, noteIndex) => formData.set(`tasks[${index}][steps][${position}][notes][${noteIndex}][content]`, note.content));
            });
        });
        this.items.note.forEach((note, index) => formData.set(`notes[${index}][content]`, note.content));
    }

    reset(resetOwnerForm = false) {
        this.generation++;
        this.items = { task: [], note: [] };
        for (const kind of ['task', 'note']) {
            const container = this.root?.querySelector(`[data-${this.owner}-related-panel="${kind}"] [data-related-items]`);
            if ( ! container) continue;
            container.getAnimations().forEach(animation => animation.cancel());
            container.style.height = container.style.overflow = container.style.opacity = '';
            container.replaceChildren(this.buildItems(kind));
        }
        if (resetOwnerForm) this.form?.reset();
        this.resetModals();
        markUnsavedClean(this.form);
    }

    render(kind) {
        const generation = this.generation;
        this.renderQueue = this.renderQueue.catch(() => {}).then(async () => {
            if (generation !== this.generation) return;
            const container = this.root?.querySelector(`[data-${this.owner}-related-panel="${kind}"] [data-related-items]`);
            if ( ! container) return;
            const holder = document.createElement('div');
            holder.append(this.buildItems(kind));
            await this.replacePanel(container, holder.innerHTML);
            this.onStateChange();
        }).catch(() => {
            if (generation === this.generation && this.root?.isConnected) showAlert('danger', this.text('reloadError'));
        });
        return this.renderQueue;
    }

    buildItems(kind) {
        return renderDraftItems(this.items[kind], this.text(kind === 'task' ? 'noTasks' : 'noNotes'));
    }

}
