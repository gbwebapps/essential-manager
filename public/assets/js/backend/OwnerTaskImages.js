import { UploadPreviewImgManager } from './components/UploadPreview.js';
import { GalleryOneManager } from './components/GalleryOne.js';
import { apiFetch, urlbase, handleValidationImages, showAlert } from './backend.js';

/** Osserva la risposta nativa senza aggiungere richieste o modificare GalleryOne. */
class OwnerTaskGallery extends GalleryOneManager {
    /** @param {object} config Configurazione nativa dell'istanza. @param {Function} onCount Sincronizza il conteggio dalla risposta autorizzata. */
    constructor(config, onCount) { super(config); this.onCount = onCount; }
    /** @param {object} data Risposta nativa. @param {boolean} showSuccess Mostra il messaggio previsto dal componente. @returns {void} Riusa il render e notifica il conteggio senza altre richieste. */
    handleResponse(data, showSuccess) {
        super.handleResponse(data, showSuccess);
        if (!this.destroyed && data.result === true && typeof data.output === 'string') this.onCount(data.output);
    }
}

/** Immagini del singolo modale task: istanze native isolate e file delle bozze conservati soltanto in RAM. */
export class OwnerTaskImages {
    /** @param {HTMLElement} modal Radice del solo modale task. @param {string} module Modulo interno autorizzato. @param {Function} changed Sincronizza lo stato non salvato. @param {Function} countChanged Aggiorna il conteggio nella lista del proprietario. */
    constructor(modal, module, changed, countChanged = () => {}, recordLoaded = () => {}) {
        if (!['projects','applications'].includes(module)) throw new Error('Unsupported task image owner');
        this.module = module;
        this.instanceId = module + '-task';
        this.owner = module === 'projects' ? 'project' : 'application';
        this.previewSelector = '#previewImages-' + this.instanceId;
        this.gallerySelector = '#galleryOne-' + this.instanceId;
        this.uuidSelector = `input[name=uuid][form="getImages-${this.instanceId}"]`;
        this.contextSelector = `input[name=context][form="getImages-${this.instanceId}"]`;
        this.modal = modal;
        this.changed = changed;
        this.countChanged = countChanged;
        this.recordLoaded = recordLoaded;
        this.staged = new Map();
        this.emptyGallery = modal.querySelector(this.gallerySelector).innerHTML;
        this.generation = 0;
    }

    /** Invalida letture/anteprime ancora in corso e ricrea soltanto le istanze locali del modale. */
    reset(record = null, ownerUuid = '', loadGallery = false, keepGallery = false) {
        const currentGallery = this.modal.querySelector(this.gallerySelector);
        const sameTask = record?.uuid && this.modal.querySelector(this.uuidSelector).value === record.uuid;
        const output = keepGallery && sameTask ? currentGallery.innerHTML : record?.imagesOutput;
        this.generation++;
        this.request?.abort();
        this.upload?.destroy(); this.gallery?.destroy();
        this.modal.querySelector(this.previewSelector).replaceChildren();
        const previousGallery = currentGallery;
        const galleryContainer = previousGallery.cloneNode(false);
        galleryContainer.innerHTML = this.emptyGallery;
        previousGallery.replaceWith(galleryContainer);
        this.modal.querySelector('[data-owner-task-gallery]').hidden = !record?.uuid;
        this.modal.querySelector('[data-owner-task-upload]').hidden = false;
        this.gallery = new OwnerTaskGallery({ root: this.modal, instanceId: this.instanceId, containerId: this.gallerySelector }, output => this.syncCount(output));
        this.upload = new UploadPreviewImgManager(this.gallery, { root: this.modal, instanceId: this.instanceId, onFilesChange: this.changed });
        const files = this.filesFor(record?.draftId);
        this.upload.files = [...files];
        for (const {id, file} of files) this.upload.addPreview(file, id);
        this.modal.querySelector(this.uuidSelector).value = record?.uuid || '';
        if (output) this.applyGallery({...record, imagesOutput:output});
        else if (record?.uuid && loadGallery) this.loadGallery(record.uuid, ownerUuid);
        this.changed();
    }

    /** Rilegge solo la galleria senza sostituire i campi o le note modificati in bozza. */
    async loadGallery(uuid, owner) {
        const generation = this.generation;
        const request = new AbortController(); this.request = request;
        const body = new FormData(); body.set('uuid', uuid); body.set(this.owner + '_uuid', owner);
        try {
            const response = await apiFetch(urlbase + `backend/${this.module}/getTaskForModal`, {method:'POST',body,signal:request.signal,loader:this.modal.querySelector(`[form="getImages-${this.instanceId}"][type=submit]`)});
            const data = await response.json();
            if (generation === this.generation && data.result === true) this.applyGallery(data.record);
        } catch (error) {
            if (generation === this.generation && !request.signal.aborted) {
                this.modal.querySelector('[data-owner-task-gallery]').hidden = true;
                showAlert('danger', this.modal.dataset.saveError);
            }
        } finally { if (generation === this.generation) this.request = null; }
    }

    /** Il record e la galleria provengono dal controllo server sul task e sul suo progetto. */
    applyGallery(record) {
        this.modal.querySelector('[data-owner-task-gallery]').hidden = !record?.uuid;
        this.modal.querySelector('[data-owner-task-upload]').hidden = record.imagesWritable === false;
        this.modal.querySelector(this.uuidSelector).value = record.uuid;
        this.modal.querySelector(this.contextSelector).value = record.imagesWritable === false ? 'show' : 'edit';
        if (typeof record.imagesOutput === 'string') this.gallery.handleResponse({result:true,output:record.imagesOutput}, false);
        this.recordLoaded(record);
    }

    /** @param {string} output HTML nativo della sola galleria corrente. @returns {void} Sincronizza il badge senza ricaricare il progetto. */
    syncCount(output) {
        const uuid = this.modal.querySelector(this.uuidSelector).value;
        if (!uuid) return;
        const template = document.createElement('template'); template.innerHTML = output;
        const count = [...template.content.querySelectorAll('.preview-item')].filter(item => item.dataset.uuid === uuid && item.dataset.entity === 'tasks').length;
        this.countChanged(uuid, count);
        document.querySelectorAll('[data-related-task-uuid]:not([data-draft-item])').forEach(article => {
            if (article.dataset.relatedTaskUuid === uuid) article.querySelector('[data-image-count]')?.replaceChildren(String(count));
        });
    }

    /** @param {string} id Identita locale della bozza. @returns {Array} File della sola bozza richiesta. */
    filesFor(id) { return this.staged.get(id) || []; }
    /** @param {Array} items Task ancora presenti nella bozza. @returns {boolean} Elimina riferimenti rimossi e rileva file non salvati. */
    hasPending(items = []) {
        const present = new Set(items.map(item => item.draftId));
        for (const id of this.staged.keys()) if (!present.has(id)) this.staged.delete(id);
        return Boolean(this.upload?.files.length || items.some(item => this.filesFor(item.draftId).length));
    }
    /** @param {string} id Bozza corrente. @returns {boolean} Confronta la selezione con l'ultimo salvataggio locale. */
    hasChanges(id) { return JSON.stringify((this.upload?.files || []).map(file => file.id)) !== JSON.stringify(this.filesFor(id).map(file => file.id)); }
    /** @param {string} id Bozza validata sul server. @returns {void} Conserva i Blob in RAM, senza upload. */
    commit(id) { if (this.upload.files.length) this.staged.set(id, [...this.upload.files]); else this.staged.delete(id); this.changed(); }
    /** @param {FormData} body Richiesta del modale. @param {string} name Campo multipart. @returns {void} Conserva gli ID nativi delle anteprime. */
    append(body, name = 'images') { for (const {id,file} of this.upload?.files || []) body.append(`${name}[${id}]`, file); }
    /** @param {object} errors Errori nativi checkImages. @returns {void} Limita il render alle anteprime di questo modale. */
    showErrors(errors) { handleValidationImages(errors, this.modal); }
    /** @returns {void} Scarta tutti i file locali dopo reset o salvataggio del proprietario. */
    clear() { this.staged.clear(); this.reset(); }
}
