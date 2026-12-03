import { apiFetch, urlbase, showAlert, smoothReplace } from './backend.js';
import { UploadPreviewImgManager } from './components/UploadPreview.js';
import { GalleryOneManager } from './components/GalleryOne.js';
import { DocumentsManager } from './components/Documents.js';

class DetailGallery extends GalleryOneManager {
    constructor(config, changed) { super(config); this.changed = changed; }
    handleResponse(data, success) {
        super.handleResponse(data, success);
        if (!this.destroyed && data.result === true && typeof data.output === 'string') this.changed(data.output);
    }
}

/** Un solo modale dettaglio; le selezioni locali condividono le code della bozza Applications. */
export class ApplicationTaskDetails {
    constructor({getDraft, getImages, getDocuments, refreshed, context}) {
        Object.assign(this, {getDraft, getImages, getDocuments, refreshed, context});
        this.modal = document.getElementById('applications-task-detail-modal');
        this.body = this.modal.querySelector('[data-application-detail-body]');
        this.cache = this.modal.querySelector('[data-application-detail-cache]');
        this.entries = new Map(); this.contents = new Map(); this.requests = new Map();
        document.addEventListener('click', event => {
            const open = event.target.closest('[data-application-detail-open]');
            if (open) { event.preventDefault(); this.open(open); return; }
            const button = event.target.closest('[data-application-detail-reload]');
            if (button && this.modal.contains(button)) this.load(button.closest('[data-application-task-content]'), button.dataset.applicationDetailReload, button);
        });
        this.modal.addEventListener('hide.bs.modal', event => { if (this.busy()) event.preventDefault(); });
        this.modal.addEventListener('hidden.bs.modal', () => {
            const entry = this.entries.get(this.activeKey);
            if (!this.returnAfterEdit && entry && !entry.upload.files.length && !entry.documents.files.length) this.forget(this.activeKey);
        });
        document.getElementById('applications-add-task-modal')?.addEventListener('show.bs.modal', event => {
            if (this.modal.contains(event.relatedTarget)) this.returnAfterEdit = true;
        });
        document.getElementById('applications-add-task-modal')?.addEventListener('hidden.bs.modal', async () => {
            if (!this.returnAfterEdit) return;
            this.returnAfterEdit = false;
            const content = this.contents.get(this.activeKey);
            if (content && this.identity(content).article) {
                await this.load(content, 'all', null, false, true);
                bootstrap.Modal.getOrCreateInstance(this.modal).show();
            }
        });
    }

    identity(content) {
        const key = content.dataset.applicationDetailKey;
        const draft = this.getDraft();
        const item = draft?.items.task.find(item => item.draftId === key);
        const panel = document.querySelector('[data-application-related-panel="task"]');
        const article = [...(panel?.querySelectorAll('[data-related-items] > [data-related-task-uuid]') || [])].find(row => draft ? row.dataset.draftItem === key : row.dataset.relatedTaskUuid === key);
        return {key, draft, item, panel, article, uuid:item?.uuid || (draft ? '' : key)};
    }

    async open(trigger) {
        if (this.busy()) return;
        const article = trigger.closest('[data-related-task-uuid]');
        const key = this.getDraft() ? article.dataset.draftItem : article.dataset.relatedTaskUuid;
        let content = this.contents.get(key);
        if (!content) {
            content = document.createElement('div'); content.dataset.applicationTaskContent = ''; content.dataset.applicationDetailKey = key;
            content.dataset.draftItem = key; this.contents.set(key, content);
        }
        for (const other of this.contents.values()) if (other !== content) this.cache.append(other);
        const panel = article.closest('[data-application-related-panel]');
        if (this.modal.parentElement !== panel) panel.append(this.modal);
        this.body.replaceChildren(content); this.activeKey = key;
        await this.load(content);
        if (content.querySelector('[data-application-task-detail]') && this.activeKey === key) bootstrap.Modal.getOrCreateInstance(this.modal).show(trigger);
    }

    bodyData(content, section) {
        const {panel, draft, item, uuid} = this.identity(content);
        const body = new FormData();
        body.set('uuid', uuid); body.set('application_uuid', panel.dataset.applicationUuid || '');
        body.set('context', this.context); body.set('section', section);
        if (this.context === 'add') body.set('application_name', draft.ownerName());
        const original = item && draft.originals.task.get(item.uuid);
        if (item && (!original || draft.comparable('task', original) !== draft.comparable('task', item))) {
            body.set('draft', JSON.stringify({...(item.uuid?{uuid:item.uuid,version:item.version}:{}),data:draft.taskPayload(item)}));
        }
        return body;
    }

    async load(content, section = 'all', button = null, refreshRow = false, force = false) {
        if (!content.isConnected || this.requests.has(content)) return;
        if (section === 'all' && !force && content.querySelector('[data-application-task-detail]')) { this.mount(); return; }
        const target = section === 'all' ? content : content.querySelector(`[data-application-detail-section="${section}"]`);
        if (!target) return;
        const request = new AbortController(); this.requests.set(content, request);
        try {
            const response = await apiFetch(urlbase+'backend/applications/getTaskDetail', {method:'POST',body:this.bodyData(content,section),signal:request.signal,...(button?{loader:button}:{})});
            const data = await response.json();
            if (!content.isConnected || request.signal.aborted) return;
            if (data.result !== true || typeof data.output !== 'string') throw new Error(data.message || this.identity(content).panel.dataset.reloadError);
            if (section === 'all') target.innerHTML = data.output;
            else {
                const template = document.createElement('template'); template.innerHTML = data.output;
                smoothReplace(target, template.content.firstElementChild.innerHTML);
            }
            if (refreshRow && typeof data.rowOutput === 'string') {
                const template = document.createElement('template'); template.innerHTML = data.rowOutput;
                const identity = this.identity(content);
                identity.panel.dataset.currentTaskUuid = data.currentTaskUuid || '';
                identity.article.replaceWith(template.content.firstElementChild);
            }
            this.mount(); this.refreshed();
        } catch (error) {
            if (!request.signal.aborted && content.isConnected) showAlert('danger', error.message || this.identity(content).panel.dataset.reloadError);
        } finally { this.requests.delete(content); }
    }

    /** Aggiorna il solo task completato, senza ricaricare l'intero elenco. */
    async refreshTask() {
        const content = this.contents.get(this.activeKey);
        if (content) await this.load(content, 'all', null, true, true);
    }

    mount() {
        if (!this.modal.isConnected) document.body.append(this.modal);
        for (const [key, content] of this.contents) {
            const {article, item, draft} = this.identity(content);
            if (!article) { this.forget(key); continue; }
            const root = content.querySelector('[data-application-task-detail]');
            if (!root) continue;
            const old = this.entries.get(key);
            if (old?.root === root) { this.decorate(content); continue; }
            const imageFiles = draft ? this.getImages()?.filesFor(key) || [] : [...old?.upload.files || []];
            const documentFiles = draft ? this.getDocuments()?.filesFor(key) || [] : [...old?.documents.files || []];
            if (old) this.dispose(old);
            const entry = {root, content, key, item, draft, initializing:true};
            this.entries.set(key, entry);
            const instanceId = root.dataset.detailInstance;
            entry.gallery = new DetailGallery({root,instanceId,containerId:'#galleryOne-'+instanceId}, output => this.galleryChanged(entry, output));
            entry.upload = new UploadPreviewImgManager(entry.gallery, {root,instanceId,saveImagesUrl:urlbase+'backend/tasks/saveImages',onFilesChange:() => this.filesChanged(entry)});
            entry.upload.files = [...imageFiles];
            for (const {id,file} of imageFiles) entry.upload.addPreview(file,id);
            entry.documents = DocumentsManager.mountAll(root.querySelector('[data-application-detail-documents]'), {onChange:detail => this.count(entry,'document',detail.count)})[0];
            entry.documents.files = [...documentFiles]; entry.documents.sync(false);
            entry.documentListener = () => this.filesChanged(entry);
            entry.documents.root.addEventListener('documents:pending',entry.documentListener);
            entry.initializing = false; entry.upload.syncUnsavedState(); this.decorate(content);
        }
    }

    forget(key) {
        const content = this.contents.get(key);
        this.requests.get(content)?.abort(); this.requests.delete(content);
        const entry = this.entries.get(key); if (entry) this.dispose(entry);
        this.entries.delete(key); content?.remove(); this.contents.delete(key);
        if (this.activeKey === key) this.activeKey = null;
    }

    dispose(entry) {
        entry.disposing = true;
        entry.documents.root.removeEventListener('documents:pending',entry.documentListener);
        entry.upload.destroy(); entry.gallery.destroy(); entry.documents.destroy();
    }
    filesChanged(entry) {
        if (entry.disposing || entry.initializing || !entry.draft) return;
        entry.item = entry.draft.items.task.find(item => item.draftId === entry.key);
        if (!entry.item) return;
        const images = this.getImages(), documents = this.getDocuments();
        if (entry.upload.files.length) images.staged.set(entry.key,[...entry.upload.files]); else images.staged.delete(entry.key);
        if (entry.documents.files.length) documents.staged.set(entry.key,[...entry.documents.files]); else documents.staged.delete(entry.key);
        if (entry.item.uuid) {
            entry.draft.updateTaskImageCount(entry.item.uuid, Number(entry.item.image_count || 0));
            entry.draft.updateTaskDocumentCount(entry.item.uuid, Number(entry.item.document_count || 0));
        } else {
            const template=document.createElement('template'); template.innerHTML=entry.item.previewOutput;
            for (const [kind,count] of [['image',entry.upload.files.length],['document',entry.documents.files.length]]) {
                template.content.querySelector(`[data-${kind}-count]`)?.replaceChildren(String(count));
                this.identity(entry.content).article?.querySelector(`[data-${kind}-count]`)?.replaceChildren(String(count));
            }
            entry.item.previewOutput=template.innerHTML;
        }
        entry.draft.updateDirty();
    }

    count(entry, kind, value) {
        if (!Number.isSafeInteger(value)) return;
        if (entry.draft && entry.item.uuid) entry.draft[kind === 'image'?'updateTaskImageCount':'updateTaskDocumentCount'](entry.item.uuid,value);
        else this.identity(entry.content).article?.querySelector(`[data-${kind}-count]`)?.replaceChildren(String(value));
    }

    galleryChanged(entry, output) {
        if (entry.draft) entry.item = entry.draft.items.task.find(item => item.draftId === entry.key);
        const template = document.createElement('template'); template.innerHTML = output;
        const images = [...template.content.querySelectorAll('.preview-item')];
        this.count(entry,'image',images.length);
        const source = images.find(node => node.querySelector('.gallery-one-cover-badge'))?.querySelector('img');
        const article = this.identity(entry.content).article;
        const box = article?.querySelector('[data-task-cover]');
        const target = box?.querySelector('[data-task-cover-content]');
        if (target) {
            if (source) { const image=source.cloneNode(); image.className='img-polaroid'; image.width=56; image.height=56; image.alt=''; target.replaceChildren(image); }
            else target.replaceChildren(box.querySelector('[data-task-cover-empty]').content.cloneNode(true));
            if (entry.item) {
                const previous=document.createElement('template'); previous.innerHTML=entry.item.previewOutput;
                previous.content.querySelector('[data-task-cover]')?.replaceWith(box.cloneNode(true)); entry.item.previewOutput=previous.innerHTML;
            }
        }
    }

    decorate(content) {
        const {article,item} = this.identity(content);
        const edit = article.querySelector('[data-draft-id], [data-application-record]');
        if (!edit) return;
        content.querySelectorAll('[data-application-detail-edit]').forEach(button => {
            if (item) button.dataset.draftId=item.draftId;
            else if (edit.dataset.applicationRecord) button.dataset.applicationRecord=edit.dataset.applicationRecord;
            button.dataset.applicationName=edit.dataset.applicationName || '';
        });
    }

    entryBusy(entry) { return entry.upload.isSubmitting || entry.gallery.pendingRequests || entry.documents.pending; }
    busy() { return this.requests.size > 0 || [...this.entries.values()].some(entry => this.entryBusy(entry)); }
}
