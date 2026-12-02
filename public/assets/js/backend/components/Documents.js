import { apiFetch, urlbase, showAlert, askConfirm, markUnsavedClean, smoothReplace, getAjaxErrorContext } from '../backend.js';

const instances = new WeakMap();

/** Un'istanza per root, senza selettori globali: utilizzabile anche in modali multipli. */
export class DocumentsManager {
    static mountAll(scope = document, config = {}) {
        const roots = [...scope.querySelectorAll('[data-documents]')];
        if (scope.matches?.('[data-documents]')) roots.unshift(scope);
        return roots.map(root => instances.get(root) || new DocumentsManager({...config, root}));
    }

    constructor(config = {}) {
        this.root = typeof config.root === 'string' ? document.querySelector(config.root) : config.root;
        if (!(this.root instanceof HTMLElement) || !this.root.matches('[data-documents]')) throw new Error('Documents: invalid root.');
        if (instances.has(this.root)) return instances.get(this.root);
        instances.set(this.root, this);
        this.files = [];
        this.rows = new Map();
        this.rowAnimations = new Map();
        this.pending = false;
        this.destroyed = false;
        this.events = new AbortController();
        this.saveDocumentsUrl = config.saveDocumentsUrl ?? urlbase + 'backend/documents/saveDocuments';
        this.showListUrl = config.showListUrl ?? urlbase + 'backend/documents/showList';
        this.deleteDocumentUrl = config.deleteDocumentUrl ?? urlbase + 'backend/documents/deleteDocument';
        this.onChange = config.onChange ?? null;
        this.root.addEventListener('change', event => {
            if (event.target.matches('[data-documents-input]')) this.addFiles([...event.target.files]);
        }, {signal:this.events.signal});
        this.root.addEventListener('click', event => this.click(event), {signal:this.events.signal});
        this.root.addEventListener('submit', event => {
            if (!event.target.matches('[data-documents-save]')) return;
            event.preventDefault(); this.save(event.target);
        }, {signal:this.events.signal});
        this.root.closest('form')?.addEventListener('reset', () => queueMicrotask(() => this.reset()), {signal:this.events.signal});
        this.root.addEventListener('dragover', event => {
            if (event.target.closest('[data-documents-drop]')) event.preventDefault();
        }, {signal:this.events.signal});
        this.root.addEventListener('drop', event => {
            if (!event.target.closest('[data-documents-drop]')) return;
            event.preventDefault(); this.addFiles([...event.dataTransfer.files]);
        }, {signal:this.events.signal});
    }

    input() { return this.root.querySelector('[data-documents-input]'); }

    addFiles(files) {
        if (this.pending || this.destroyed || !this.input() || this.input().disabled) return;
        const allowed = this.root.dataset.extensions.split('|');
        let error = '';
        for (const file of files) {
            const extension = file.name.split('.').pop().toLowerCase();
            if (!allowed.includes(extension) || file.type.startsWith('image/')) { error = this.root.dataset.typeError; continue; }
            if (file.size === 0 || file.size > Number(this.root.dataset.maxSize)) { error = this.root.dataset.sizeError; continue; }
            if (this.files.some(item => item.name === file.name && item.size === file.size && item.lastModified === file.lastModified)) continue;
            if (this.files.length >= Number(this.root.dataset.maxFiles)) { error = this.root.dataset.countError; continue; }
            this.files.push(file);
        }
        this.sync();
        this.root.querySelector('[data-documents-error]').textContent = error;
    }

    /** FileList nativo: FormData e controllo delle modifiche non salvate funzionano anche insieme alle immagini. */
    sync(animate = true) {
        const transfer = new DataTransfer();
        this.files.forEach(file => transfer.items.add(file));
        if (this.input()) this.input().files = transfer.files;
        const list = this.root.querySelector('[data-documents-pending]');
        if (!list) return;
        if (!animate) {
            this.rowAnimations.forEach(animation => animation.cancel());
            this.rowAnimations.clear(); this.rows.clear(); list.replaceChildren();
        }
        for (const [file, row] of this.rows) {
            if (this.files.includes(file)) continue;
            this.rows.delete(file); row.dataset.documentRemoving = '';
            row.querySelector('[data-document-remove]').disabled = true;
            const error = row.querySelector('[data-document-error]');
            error.className = 'app-text-danger small'; delete error.dataset.documentError;
            this.animateRow(row, false, animate);
        }
        this.files.forEach((file, index) => {
            let item = this.rows.get(file);
            const entering = !item;
            if (!item) {
                item = document.createElement('div'); item.dataset.documentPendingRow = '';
                item.className = 'overflow-hidden'; item.style.height = '0px'; item.style.opacity = '0';
                const spacing = document.createElement('div'); spacing.className = 'pb-2';
                const row = document.createElement('div'); row.className = 'border rounded p-2';
                const line = document.createElement('div'); line.className = 'd-flex align-items-center gap-2';
                const name = document.createElement('span'); name.className = 'text-break flex-grow-1'; name.textContent = file.name;
                const size = document.createElement('small'); size.className = 'text-nowrap'; size.textContent = (file.size / 1024).toFixed(1) + ' KB';
                const remove = document.createElement('button'); remove.type = 'button'; remove.className = 'btn btn-sm app-btn-secondary';
                remove.dataset.documentRemove = String(index);
                const error = document.createElement('div'); error.className = 'error_documents_' + index + ' app-text-danger small'; error.dataset.documentError = String(index); error.setAttribute('aria-live', 'polite');
                line.append(name, size, remove); row.append(line, error); spacing.append(row); item.append(spacing);
                list.append(item); this.rows.set(file, item);
            }
            const remove = item.querySelector('[data-document-remove]');
            remove.dataset.documentRemove = String(index); remove.textContent = this.root.dataset.removeLabel;
            const error = item.querySelector('[data-document-error]');
            error.className = 'error_documents_' + index + ' app-text-danger small'; error.dataset.documentError = String(index); error.textContent = '';
            error.removeAttribute('data-i18n-text'); delete error.dataset.validationAlertToken;
            if (entering) this.animateRow(item, true, animate);
        });
        this.root.dispatchEvent(new CustomEvent('documents:pending', {bubbles:true, detail:{count:this.files.length}}));
    }

    animateRow(row, visible, animate) {
        const height = row.getBoundingClientRect().height;
        const opacity = getComputedStyle(row).opacity;
        this.rowAnimations.get(row)?.cancel();
        row.style.height = visible ? 'auto' : '0px'; row.style.opacity = visible ? '1' : '0';
        if (!animate || window.matchMedia('(prefers-reduced-motion: reduce)').matches || !row.isConnected) {
            this.rowAnimations.delete(row);
            if (!visible) row.remove();
            return;
        }
        const animation = row.animate([
            {height:height + 'px', opacity},
            {height:(visible ? row.scrollHeight : 0) + 'px', opacity:visible ? 1 : 0}
        ], {duration:280, easing:'ease-in-out'});
        this.rowAnimations.set(row, animation);
        animation.finished.then(() => {
            if (this.rowAnimations.get(row) !== animation) return;
            this.rowAnimations.delete(row); animation.cancel();
            if (!visible) row.remove();
        }, () => {});
    }

    click(event) {
        const select = event.target.closest('[data-documents-select], [data-documents-drop]');
        if (select) { if (!this.pending) this.input()?.click(); return; }
        const remove = event.target.closest('[data-document-remove]');
        if (remove && !this.pending && !remove.disabled) { this.files.splice(Number(remove.dataset.documentRemove), 1); this.sync(); return; }
        const reload = event.target.closest('[data-documents-reload]');
        if (reload) { this.reload(reload); return; }
        const deleting = event.target.closest('[data-document-delete]');
        if (deleting) this.delete(deleting.dataset.documentDelete);
    }

    body() {
        const body = new FormData();
        body.set('entity', this.root.dataset.entity); body.set('uuid', this.root.dataset.uuid);
        return body;
    }

    showErrors(errors = {}) {
        this.root.querySelectorAll('[data-document-error], [data-documents-error]').forEach(node => { node.textContent = ''; });
        for (const [field, message] of Object.entries(errors)) {
            const index = field.match(/^documents\.(\d+)$/)?.[1];
            const target = index === undefined ? this.root.querySelector('[data-documents-error]') : this.root.querySelector(`[data-document-error="${index}"]`);
            if (target) target.textContent = String(message);
        }
    }

    async request(url, body, loader = null) {
        const response = await apiFetch(url, {method:'POST', body, ...(loader ? {loader} : {}), signal:this.events.signal, reloadOnForbidden:false});
        const data = await response.json();
        if (this.destroyed || !this.root.isConnected) return null;
        if (data.documentErrors) this.showErrors(data.documentErrors);
        if (data.result !== true) { if (data.message) showAlert('danger', data.message); return null; }
        const list = this.root.querySelector('[data-documents-list]');
        if (list && typeof data.output === 'string') await smoothReplace(list, data.output);
        const detail = {entity:this.root.dataset.entity, uuid:this.root.dataset.uuid, count:data.count};
        this.root.dispatchEvent(new CustomEvent('documents:changed', {bubbles:true, detail}));
        this.onChange?.(detail);
        return data;
    }

    report(error) {
        if (!this.destroyed && error.name !== 'AbortError' && !getAjaxErrorContext(error)?.handled) showAlert('danger', this.root.dataset.operationError);
    }

    async save(form) {
        if (this.pending || !this.files.length) { if (!this.pending) this.input()?.click(); return; }
        this.pending = true;
        try {
            const body = this.body(); this.files.forEach(file => body.append('documents[]', file));
            const data = await this.request(this.saveDocumentsUrl, body);
            if (data) { this.reset(); markUnsavedClean(form); if (data.message) showAlert('success', data.message); }
        } catch (error) { this.report(error); }
        finally { this.pending = false; }
    }

    async reload(button) {
        if (this.pending) return;
        this.pending = true;
        try { await this.request(this.showListUrl, this.body(), button); }
        catch (error) { this.report(error); }
        finally { this.pending = false; }
    }

    async delete(id) {
        if (this.pending) return;
        this.pending = true;
        try {
            if (!await askConfirm(this.root.dataset.confirmDelete)) return;
            const body = this.body(); body.set('id', id);
            const data = await this.request(this.deleteDocumentUrl, body);
            if (data?.message) showAlert(data.cleanup === false ? 'warning' : 'success', data.message);
        } catch (error) { this.report(error); }
        finally { this.pending = false; }
    }

    reset(animate = true) {
        this.files = []; this.sync(animate); this.showErrors();
    }

    destroy() {
        this.reset(false); this.destroyed = true; this.events.abort(); instances.delete(this.root);
    }
}
