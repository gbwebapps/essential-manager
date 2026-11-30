import { UploadPreviewImgManager } from './components/UploadPreview.js';
import { GalleryOneManager } from './components/GalleryOne.js';
import { urlbase, setUnsavedExternalState } from './backend.js';

// Conserva in RAM i nodi nativi: un render della lista non ricrea file o listener dell'istanza.
const instances = new Map();

/** Mantiene il controllo di uscita anche per anteprime temporaneamente fuori dalla pagina corrente. */
function syncUnsaved() {
    const form = document.getElementById('studio-image-changes');
    if (form) setUnsavedExternalState(form, [...instances.values()].some(entry => entry.upload.files.length > 0));
}

/** @param {HTMLElement} node Contenitore immagini del task. @returns {void} Applica lo stato autorizzato dal server. */
function syncWritable(node) {
    const writable = node.dataset.imagesWritable === 'true';
    node.querySelector('[data-task-upload-preview]').hidden = !writable;
    node.querySelector('input[name=context][form]').value = writable ? 'edit' : 'show';
    node.querySelectorAll('.galleryOneAction').forEach(button => { button.hidden = !writable; });
}

/** @param {HTMLElement} scope Lista che sta per essere renderizzata. @returns {void} Parcheggia i pannelli lasciando segnaposti ripristinabili. */
export function parkStudioImages(scope) {
    scope.querySelectorAll('[data-studio-task-images]').forEach(node => {
        const slot = document.createElement('div');
        slot.dataset.studioImageSlot = node.dataset.studioTaskImages;
        node.replaceWith(slot);
    });
}

/**
 * Riaggancia componenti e code dei file al task corretto dopo letture, mutazioni o paginazione.
 * @param {HTMLElement} scope Workspace Studio.
 * @returns {void} Le istanze inattive senza file o richieste vengono liberate.
 */
export function mountStudioImages(scope) {
    if (!scope) return;
    scope.querySelectorAll('[data-studio-task-images], [data-studio-image-slot]').forEach(node => {
        const instanceId = node.dataset.studioTaskImages || node.dataset.studioImageSlot;
        let entry = instances.get(instanceId);
        if (entry && entry.root !== node) {
            if (node.hasAttribute('data-studio-task-images')) {
                // Rilegge la galleria dal nuovo HTML, conservando la coda e gli errori di UploadPreview.
                const gallery = node.querySelector(`#${CSS.escape('galleryOne-' + instanceId)}`);
                if (gallery && !entry.gallery.pendingRequests && !entry.upload.isSubmitting) {
                    entry.root.querySelector(`#${CSS.escape('galleryOne-' + instanceId)}`).innerHTML = gallery.innerHTML;
                }
                entry.root.dataset.imagesWritable = node.dataset.imagesWritable;
            }
            node.replaceWith(entry.root);
        } else if (!entry && node.hasAttribute('data-studio-task-images')) {
            const gallery = new GalleryOneManager({ root: node, instanceId, containerId: '#galleryOne-' + instanceId });
            const upload = new UploadPreviewImgManager(gallery, {
                root: node, instanceId, saveImagesUrl: urlbase + 'backend/studio/tasks/saveImages', onFilesChange: syncUnsaved
            });
            entry = { root: node, gallery, upload };
            instances.set(instanceId, entry);
        }
        if (entry) syncWritable(entry.root);
    });
    for (const [key, entry] of instances) {
        if (!entry.root.isConnected && entry.upload.files.length === 0 && !entry.upload.isSubmitting && !entry.gallery.pendingRequests) {
            entry.upload.destroy(); entry.gallery.destroy(); instances.delete(key);
        }
    }
    syncUnsaved();
}

/** @param {string} uuid Task eliminato con successo. @returns {void} Scarta solo le sue anteprime locali. */
export function forgetStudioImages(uuid) {
    for (const [key, entry] of instances) {
        if (entry.root.dataset.imagesTask !== uuid) continue;
        entry.upload.destroy(); entry.gallery.destroy(); instances.delete(key);
    }
    syncUnsaved();
}

document.addEventListener('essential:studio-images-state', event => {
    const node = event.detail.panel.querySelector('[data-studio-task-images]');
    if (!node) return;
    const fields = document.createElement('template'); fields.innerHTML = event.detail.output;
    node.dataset.imagesWritable = fields.content.querySelector('[data-studio-images-writable]')?.dataset.studioImagesWritable || 'false';
    syncWritable(node);
});
