import { apiFetch, urlbase, askConfirm, showAlert } from './backend.js';
import { updateNavigationCounts } from './ManagerFeedback.js';

/** Azioni operative dei pannelli proprietari: un solo invio e nessuna perdita delle bozze Edit. */
export class OwnerTaskActions {
    constructor({ module, getDraft, replacePanel, isBlocked }) {
        const owner = { projects:'project', applications:'application' }[module];
        if (!owner) throw new Error('Unsupported task action owner');
        this.selector = `[data-${owner}-related-panel="task"]`;
        Object.assign(this, { module, owner, getDraft, replacePanel, isBlocked });
        document.addEventListener('submit', event => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !form.matches('[data-owner-task-action]') || !form.closest(this.selector)) return;
            event.preventDefault();
            this.submit(form);
        });
        this.refresh();
    }

    /** Aggiorna visibilità e disponibilità anche dopo il render di una bozza locale. */
    refresh() {
        for (const panel of document.querySelectorAll(this.selector)) {
            for (const row of panel.querySelectorAll('[data-related-task-uuid]')) {
                const current = row.dataset.relatedTaskUuid === panel.dataset.currentTaskUuid;
                row.dataset.taskCurrent = String(current);
                row.querySelectorAll('[data-task-current-pin]').forEach(pin => { pin.hidden = !current; });
            }
            for (const form of panel.querySelectorAll('[data-owner-task-action]')) {
                const uuid = form.elements.namedItem('uuid').value;
                form.hidden = form.dataset.ownerTaskAction === 'setCurrentTask' && uuid === panel.dataset.currentTaskUuid;
                const dirty = this.getDraft() && !this.getDraft().taskActionReady(uuid);
                const button = form.querySelector('button');
                button.disabled = Boolean(dirty || panel.dataset.ownerStepsBusy === 'true' || form.dataset.busy === 'true');
                button.title = dirty ? form.dataset.saveFirst : '';
            }
        }
    }

    async submit(form) {
        const panel = form.closest(this.selector);
        const action = form.dataset.ownerTaskAction;
        if (!['setCurrentTask','archiveTask'].includes(action) || this.isBlocked() || panel.dataset.loading === 'true' || panel.dataset.ownerStepsBusy === 'true') return;
        const draft = this.getDraft();
        const uuid = form.elements.namedItem('uuid').value;
        if (draft && !draft.taskActionReady(uuid)) { showAlert('warning', form.dataset.saveFirst); return; }
        form.dataset.busy = 'true';
        panel.dataset.ownerStepsBusy = 'true';
        const controls = [...panel.querySelectorAll('button, input')].map(control => [control, control.disabled]);
        const body = new FormData(form);
        controls.forEach(([control]) => { control.disabled = true; });
        try {
            if (form.dataset.confirm && !await askConfirm(form.dataset.confirm)) return;
            if (!panel.isConnected || (draft && !draft.taskActionReady(uuid))) return;
            const response = await apiFetch(urlbase + `backend/${this.module}/${action}`, {method:'POST', body});
            const data = await response.json();
            if (data.result !== true) { showAlert('danger', data.message || panel.dataset.reloadError); return; }
            if (typeof data.output !== 'string' || data.uuid !== uuid) throw new Error('Invalid task action response');
            updateNavigationCounts(data);
            if (!panel.isConnected) return;
            panel.dataset.currentTaskUuid = data.currentTaskUuid || '';
            if (draft) await draft.acceptTaskAction(data);
            else await this.replacePanel(panel.querySelector('[data-related-items]'), data.output);
            if (data.message) showAlert('success', data.message);
        } catch (_) {
            if (panel.isConnected) showAlert('danger', panel.dataset.reloadError);
        } finally {
            delete form.dataset.busy;
            delete panel.dataset.ownerStepsBusy;
            controls.forEach(([control, disabled]) => { if (control.isConnected) control.disabled = disabled; });
            this.refresh();
        }
    }
}
