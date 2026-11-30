/* Import delle utility risalendo di un livello */
import { langDefinitions, apiFetch, urlbase, handleValidationImages, showAlert, setUnsavedExternalState } from '../backend.js';

/** Root e instanceId opzionali isolano anteprime, form e listener; omessi conservano il singleton di pagina. */
export class UploadPreviewImgManager {
    constructor(galleryOneManager = null, config = {}) {

        if (!config.root && UploadPreviewImgManager.instance) {
            return UploadPreviewImgManager.instance;
        }
        if (!config.root) UploadPreviewImgManager.instance = this;
        this.root = typeof config.root === 'string' ? document.querySelector(config.root) : (config.root ?? document);
        if (!(this.root instanceof HTMLElement) && this.root !== document) throw new Error('UploadPreview: root non valido.');
        const instanceId = config.instanceId ?? '';
        if (typeof instanceId !== 'string' || (instanceId && !/^[a-zA-Z0-9_-]+$/.test(instanceId))) throw new Error('UploadPreview: instanceId non valido.');
        const suffix = instanceId ? '-' + instanceId : '';
        this.saveSelector = '#saveImages' + suffix;
        this.onFilesChange = config.onFilesChange ?? null;
        this.events = new AbortController();
        this.destroyed = false;

        this.saveImagesUrl = config.saveImagesUrl ?? urlbase + 'backend/uploadPreview/saveImages';

        /* Salviamo i selettori stringa, NON i nodi del DOM, così rimangono validi per sempre */
        this.inputSelector = '#inputImages' + suffix;
        this.previewSelector = '#previewImages' + suffix;
        this.triggerSelector = '#buttonImages' + suffix;
        this.dropZoneSelector = '#drop-zone-area' + suffix;

        this.galleryOneManager = galleryOneManager;

        this.files = []; 

        /* Variabili di stato coerenti con l'architettura dei tuoi Manager */
        this.eventsBound = false;
        this.isSubmitting = false; 

        this.bindEvents();
    }

    /* Recupera il form responsabile del salvataggio delle immagini */
    getUnsavedForm() {
        const standaloneForm = this.root.querySelector(`${this.saveSelector}[data-unsaved-check]`);

        if (standaloneForm) return standaloneForm;

        const input = this.root.querySelector(this.inputSelector);

        return input?.closest('form[data-unsaved-check]') || null;
    }

    /* Sincronizza la coda immagini con il controllo delle modifiche non salvate */
    syncUnsavedState() {
        const form = this.getUnsavedForm();

        if (form) {
            setUnsavedExternalState(form, this.files.length > 0);
        }
        if (typeof this.onFilesChange === 'function') this.onFilesChange(this.files);
    }

    /* Animazione ingresso miniatura */
    smoothAdd(container, element) {
        if ( ! container || !element) return;
        element.style.opacity = 0;
        element.style.transform = 'scale(0.95)';
        element.style.transition = 'opacity 0.2s ease, transform 0.2s ease';
        container.appendChild(element);
        requestAnimationFrame(() => {
            element.style.opacity = 1;
            element.style.transform = 'scale(1)';
        });
    }

    /* Animazione uscita miniatura */
    smoothRemove(element) {
        if ( ! element) return;
        element.style.height = element.offsetHeight + 'px';
        element.style.overflow = 'hidden';
        element.style.transition = 'opacity 0.2s ease, transform 0.2s ease, height 0.2s ease, margin 0.2s ease, padding 0.2s ease';
        element.offsetHeight;
        
        requestAnimationFrame(() => {
            element.style.opacity = 0;
            element.style.transform = 'scale(0.95)';
            element.style.height = 0;
            element.style.margin = 0;
            element.style.padding = 0;
        });

        element.addEventListener('transitionend', () => {
            if (element.parentNode) element.parentNode.removeChild(element);
            
            /* Aggiornato: Se la coda è vuota, puliamo del tutto il contenitore principale */
            const previewContainer = this.root.querySelector(this.previewSelector);
            if (previewContainer && this.files.length === 0) {
                previewContainer.innerHTML = '';
            }
        }, { once: true });
    }

    /* DELEGAZIONE DEGLI EVENTI: Listener unici sul document */
    bindEvents() {

        /* 1. Click sul pulsante Scegli Immagini OPPURE sull'area Drop Zone */
        this.root.addEventListener('click', e => {
            const btn = e.target.closest(this.triggerSelector);
            const dropZone = e.target.closest(this.dropZoneSelector);
            
            /* Se il click non è né sul pulsante né sull'area drop, esce */
            if ( ! btn && ! dropZone) return;
            
            const input = this.root.querySelector(this.inputSelector);
            if (input) input.click();
        }, { signal: this.events.signal });

        /* 2. Cambio stato dell'input file (Selezione immagini) */
        this.root.addEventListener('change', e => {
            if ( ! e.target.matches(this.inputSelector)) return;

            const newFiles = Array.from(e.target.files);
            newFiles.forEach(fileBlob => {
                if (fileBlob.type.startsWith('image/')) {
                    this.addPreview(fileBlob);
                }
            });
            e.target.value = ''; /* Reset immediato del valore nativo */
        }, { signal: this.events.signal });

        /* 3. Rimozione della miniatura */
        this.root.addEventListener('click', e => {
            const removeBtn = e.target.closest('.remove-preview');
            if ( ! removeBtn) return;

            /* Sicurezza: verifichiamo che il pulsante appartenga al nostro contenitore attivo */
            const previewContainer = this.root.querySelector(this.previewSelector);
            if ( ! previewContainer || !previewContainer.contains(removeBtn)) return;

            const id = removeBtn.dataset.id;
            this.files = this.files.filter(f => f.id !== id);
            this.syncUnsavedState();
            this.removePreview(id);
        }, { signal: this.events.signal });

        /* 4. Submit del Form "Salva Immagini" autonomo */
        this.root.addEventListener('submit', async e => {
            if ( ! e.target.matches(this.saveSelector)) return;

            e.preventDefault();

            if (this.isSubmitting) return;
            this.isSubmitting = true;

            try {
                await this.saveImages(e.target);
            } catch (err) {
                console.error(err);
            } finally {
                this.isSubmitting = false;
            }
        }, { signal: this.events.signal });

        /* 5. Effetti visivi Drag & Drop */
        this.root.addEventListener('dragover', e => {
            e.preventDefault(); 
            const dropZone = e.target.closest(this.dropZoneSelector);
            if (dropZone) {
                dropZone.classList.add('is-dragover');
            }
        }, { signal: this.events.signal });

        this.root.addEventListener('dragleave', e => {
            e.preventDefault();
            const dropZone = e.target.closest(this.dropZoneSelector);
            if (dropZone) {
                dropZone.classList.remove('is-dragover');
            }
        }, { signal: this.events.signal });

        /* 6. Gestione del rilascio file (Drop) */
        this.root.addEventListener('drop', e => {
            e.preventDefault(); 
            const dropZone = e.target.closest(this.dropZoneSelector);
            
            if (dropZone) {
                dropZone.classList.remove('is-dragover');
                
                /* Estrae i file e li passa alla funzione esistente per creare l'anteprima */
                const newFiles = Array.from(e.dataTransfer.files);
                newFiles.forEach(fileBlob => {
                    if (fileBlob.type.startsWith('image/')) {
                        this.addPreview(fileBlob);
                    }
                });
            }
        }, { signal: this.events.signal });
    }

    /* Generazione anteprima locale */
    addPreview(fileBlob, existingId = null) {
        const id = existingId || (Date.now().toString(36) + Math.random().toString(36).slice(2, 7));
        if ( ! existingId) {
            this.files.push({ id, file: fileBlob });
            this.syncUnsavedState();
        }

        const reader = new FileReader();
        reader.onload = e => {
            if (this.destroyed) return;
            const col = document.createElement('div');
            col.className = 'col-6 col-md-4 col-lg-3 mb-3';
            col.dataset.id = id;
            col.innerHTML = `
                <div class="position-relative preview-item rounded border overflow-hidden app-bg-surface-elevated p-1 shadow-sm" data-id="${id}">
                    <img src="${e.target.result}" class="img-fluid w-100 d-block" alt="">
                    <div class="preview-overlay d-flex align-items-center justify-content-center">
                        <button type="button" class="btn app-btn-danger btn-sm remove-preview" data-id="${id}">
                            <i class="fa-solid fa-trash me-1"></i> <span data-i18n-text='{"key":"backend/global.buttons.remove"}'>${ langDefinitions.dataset.remove }</span>
                        </button>
                    </div>
                </div>
                <div class="error-msg app-text-danger text-center small fw-bold px-1 pt-1" id="error-img-${id}">&nbsp;</div>
            `;

            this.smoothAdd(this.getRow(), col);
        };
        reader.readAsDataURL(fileBlob);
    }

    removePreview(id) {
        const previewContainer = this.root.querySelector(this.previewSelector);
        if ( ! previewContainer) return;

        const el = previewContainer.querySelector(`[data-id="${id}"]`);
        if (el) {
            const col = el.closest('.col-6, .col-md-4, .col-lg-3');
            if (col) this.smoothRemove(col);
        }
    }

    getRow() {
        const previewContainer = this.root.querySelector(this.previewSelector);
        if ( ! previewContainer) return null;

        let row = previewContainer.querySelector('.row');
        if ( ! row) {
            row = document.createElement('div');
            row.className = 'row';
            previewContainer.innerHTML = '';
            previewContainer.appendChild(row);
        }
        return row;
    }

    /* Svuota lo stato: richiamato direttamente da AddManager ed EditManager */
    reset() {
        this.files = [];
        this.syncUnsavedState();
        const previewContainer = this.root.querySelector(this.previewSelector);
        if (previewContainer) {
            previewContainer.innerHTML = '';
        }
    }

    /* Invio asincrono dei file accumulati al Controller */
    async saveImages(formElement) {
        try {

            /* Costruiamo il FormData qui dentro */
            const formData = new FormData(formElement);
            // Fotografa anche il reload prima che la coda globale disabiliti i campi di altri form.
            const galleryForm = this.galleryOneManager?.root.querySelector(this.galleryOneManager.formSelector);
            const galleryData = galleryForm ? new FormData(galleryForm) : null;

            /* Iniettiamo i file con i loro ID reali prima dell'invio */
            this.files.forEach(({ id, file }) => {
                formData.append(`images[${id}]`, file);
            });
                    
            const response = await apiFetch(this.saveImagesUrl, {
                method: 'POST',
                body: formData
            });

            const data = await response.json();
            if (this.destroyed) return;

            /* Gestione Errori di Validazione */
            if (data.imagesErrors) {

                if (typeof handleValidationImages === 'function') {
                    handleValidationImages(data.imagesErrors, this.root);
                }
                
                if (data.message && typeof showAlert === 'function') {
                    showAlert('danger', data.message);
                }
                
                return;
            }

            /* Gestione errore di validazione server-side */
            if (data.result === false) {
                showAlert('danger', data.message);
                return;
            }

            /* Caso di successo totale */
            if (data.result === true) {
                showAlert('success', data.message);
                
                /* Svuota l'anteprima locale e azzera l'array dei file */
                this.reset();

                /* Aggiornamento automatico della galleria esistente (Decoupling) */
                if (this.galleryOneManager) {
                    /* Recuperiamo il form di reload nascosto della galleria (#getImages) */
                    if (galleryData) {
                        await this.galleryOneManager.refresh(galleryData);
                    }
                }
            }
        } catch (err) {
            console.error('Errore durante il salvataggio delle immagini:', err);
        }
    }

    /** Scollega l'istanza quando un pannello dinamico viene rimosso; le risposte tardive sono ignorate. */
    destroy() {
        if (this.destroyed) return;
        this.destroyed = true;
        this.events.abort();
        const form = this.getUnsavedForm();
        if (form) setUnsavedExternalState(form, false);
        this.files = [];
        this.onFilesChange = null;
        if (UploadPreviewImgManager.instance === this) UploadPreviewImgManager.instance = null;
    }

}
