import { GeneralDataManager } from './modules/Crud.js';
import { apiFetch, showAlert, smoothReplace } from './backend.js';

/** Adapter privato Manager: attende il render del solo pannello prima di aggiornare la sua baseline. */
export class ScopedGeneralDataManager extends GeneralDataManager {
    async getGeneralData(formData, loader) {
        if (this.destroyed || this.isSubmitting) return;
        this.isSubmitting = true;
        try {
            if (await this.hooks.onGeneralDataBefore?.(formData) === false) return;
            const panel = document.getElementById(this.config.containerId);
            const response = await apiFetch(this.config.url, {method:'POST', body:formData, loader});
            const data = await response.json();
            if (data.result !== true || data.errors) { if (data.message) showAlert('danger', data.message); return; }
            if (this.destroyed || !panel?.isConnected || panel !== document.getElementById(this.config.containerId)
                || this.config.acceptResponse?.() === false) return;
            if (typeof data.output !== 'string') throw new Error('Invalid general panel response');
            await smoothReplace(panel, data.output);
            await this.hooks.onGeneralDataAfter?.(data);
        } catch (error) {
            console.error('Errore ScopedGeneralDataManager:', error);
            await this.hooks.onGeneralDataError?.(error);
        } finally { this.isSubmitting = false; }
    }
}
