import { UploadPreviewImgManager } from './components/UploadPreview.js';
import { GalleryOneManager } from './components/GalleryOne.js';
import { urlbase } from './backend.js';

/** Installa i componenti nativi sul proprietario; le bozze dei task mantengono il proprio ciclo di vita. */
export function initOwnerImages(module, getDraft) {
    if (!['projects', 'applications'].includes(module)) throw new Error('Unsupported image owner');
    const galleryOneManager = document.getElementById('galleryOne')
        ? new GalleryOneManager({ containerId: '#galleryOne' }) : null;
    const imagePreviewManager = document.getElementById('uploadPreview')
        ? new UploadPreviewImgManager(galleryOneManager, {
            saveImagesUrl: urlbase + `backend/${module}/saveImages`,
            onFilesChange: () => getDraft()?.updateDirty()
        }) : null;
    return { galleryOneManager, imagePreviewManager };
}
