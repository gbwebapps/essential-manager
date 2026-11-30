/* Import delle utility risalendo di un livello */
import { urlbase, apiFetch, showAlert, askConfirm, smoothReplace } from '../backend.js';

/** Root e instanceId opzionali consentono gallerie indipendenti senza cambiare il contratto degli endpoint. */
export class GalleryOneManager {
    constructor(config = {}) {

        if (!config.root && GalleryOneManager.instance) {
            return GalleryOneManager.instance;
        }
        if (!config.root) GalleryOneManager.instance = this;
        this.root = typeof config.root === 'string' ? document.querySelector(config.root) : (config.root ?? document);
        if (!(this.root instanceof HTMLElement) && this.root !== document) throw new Error('GalleryOne: root non valido.');
        this.instanceId = config.instanceId ?? '';
        if (typeof this.instanceId !== 'string' || (this.instanceId && !/^[a-zA-Z0-9_-]+$/.test(this.instanceId))) throw new Error('GalleryOne: instanceId non valido.');
        this.formSelector = '#getImages' + (this.instanceId ? '-' + this.instanceId : '');
        this.destroyed = false;
        this.pendingRequests = 0;

        this.showGalleryUrl = config.showGalleryUrl ?? urlbase + 'backend/galleryOne/showGallery';
        this.deleteImageUrl = config.deleteImageUrl ?? urlbase + 'backend/galleryOne/deleteImage';
        this.removeCoverUrl = config.removeCoverUrl ?? urlbase + 'backend/galleryOne/removeCover';
        this.setCoverUrl = config.setCoverUrl ?? urlbase + 'backend/galleryOne/setCover';
        
        this.containerId = config.containerId ?? '#imagesData' + (this.instanceId ? '-' + this.instanceId : '');
        /* Rimosso this.container per evitare nodi orfani (fantasma) */
        
        this.onSubmit = this.onSubmit.bind(this);
        this.onClick = this.onClick.bind(this);
        
        this.eventsBound = false;
        this.bindEvents();
    }

    bindEvents() {
        if (this.eventsBound) return;
        this.eventsBound = true;

        this.root.addEventListener('submit', this.onSubmit);
        this.root.addEventListener('click', this.onClick);
    }

    async onClick(e) {
        if (e.defaultPrevented) return;
        const btn = e.target.closest('.galleryOneAction');
        if (!btn) return;

        e.preventDefault();

        const wrapper = btn.closest('.preview-item');
        if ( ! wrapper) return;

        const formData = new FormData();
        ['id', 'uuid', 'entity', 'context', 'filename'].forEach(key => {
            formData.append(key, wrapper.dataset[key]);
        });

        const ok = await askConfirm(btn.dataset.message);
        if (ok) {
            this.handleAction(btn.dataset.action, formData);
        }
    }

    onSubmit(e) {
        if (e.target.matches(this.formSelector)) {
            e.preventDefault();
            const formData = new FormData(e.target);
            this.refresh(formData, e.submitter);
        }
    }

    async refresh(formData, loader) {
        ++this.pendingRequests;
        try {
            const response = await apiFetch(this.showGalleryUrl, {
                method: 'POST',
                body: formData,
                loader
            });
            const data = await response.json();
            this.handleResponse(data, false);
        } catch (err) {
            console.error(err);
        } finally { --this.pendingRequests; }
    }

    async handleAction(action, formData) {
        ++this.pendingRequests;
        try {
            const actionUrls = {
                deleteImage: this.deleteImageUrl,
                removeCover: this.removeCoverUrl,
                setCover: this.setCoverUrl
            };

            if ( ! actionUrls[action]) return;

            const response = await apiFetch(actionUrls[action], {
                method: 'POST',
                body: formData
            });
            const data = await response.json();
            this.handleResponse(data, true);
        } catch (err) {
            console.error(err);
        } finally { --this.pendingRequests; }
    }

    handleResponse(data, showSuccess) {
        if (this.destroyed) return;
        if (data.result === false) {
            showAlert('danger', data.message);
            return;
        }

        if (data.result === true) {
            if (Object.hasOwn(data, 'avatarUrl')) {
                const avatar = document.querySelector('[data-admin-avatar]');
                const placeholder = document.querySelector('[data-admin-avatar-placeholder]');
                if (avatar && placeholder) {
                    if (data.avatarUrl) avatar.src = data.avatarUrl;
                    else avatar.removeAttribute('src');

                    avatar.classList.toggle('d-none', !data.avatarUrl);
                    placeholder.classList.toggle('d-none', Boolean(data.avatarUrl));
                }
            }

            if (showSuccess) {
                showAlert('success', data.message);
            }
            
            /* Peschiamo il nodo VIVO dal DOM un attimo prima di agire */
            const currentContainer = this.root.querySelector(this.containerId);
            if (currentContainer) {
                let output = data.output;
                if (this.instanceId) {
                    const template = document.createElement('template');
                    template.innerHTML = output;
                    const images = template.content.querySelector('#imagesData');
                    if (images) images.id += '-' + this.instanceId;
                    template.content.querySelectorAll('[id^="galleryOne-container-"]').forEach(node => { if (!node.id.endsWith('-' + this.instanceId)) node.id += '-' + this.instanceId; });
                    output = template.innerHTML;
                }
                smoothReplace(currentContainer, output);
            }
        }
    }

    destroy() {
        this.destroyed = true;
        this.root.removeEventListener('submit', this.onSubmit);
        this.root.removeEventListener('click', this.onClick);
        if (GalleryOneManager.instance === this) GalleryOneManager.instance = null;
    }
}
