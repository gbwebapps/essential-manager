import { apiFetch, urlbase, showAlert } from './backend.js';
import { StepSorter } from './StepSorter.js';

/**
 * Completa e riordina i passi delle schede proprietario, usando le autorizzazioni Tasks.
 * Il chiamante può fornire una conferma locale per le bozze del form Edit.
 * @param {string} panelSelector Pannello Projects oppure Applications.
 * @param {Function} reloadPanel Renderer esistente che conserva i dettagli aperti.
 * @param {object} options Riordino facoltativo e callback della bozza.
 * @returns {Function} Inizializzatore dei riordinamenti dopo un refresh del pannello.
 */
export function initOwnerStepActions(panelSelector, reloadPanel, { sorting = false, stageOrder = null, onSorted = null, isBlocked = () => false } = {}) {
    let busy = false;
    const sorters = new Map();
    const blocked = panel => busy || isBlocked() || panel.dataset.loading === 'true';

    const refreshSorters = () => {
        for (const [list, sorter] of sorters) {
            if (!list.isConnected) { sorter.destroy(); sorters.delete(list); }
        }
        if (!sorting) return;
        document.querySelectorAll(`${panelSelector} [data-owner-step-sort]`).forEach(list => {
            if (sorters.has(list)) return;
            const panel = list.closest(panelSelector);
            sorters.set(list, new StepSorter(list, {
                rowSelector: '[data-owner-step]',
                isBlocked: () => blocked(panel),
                onCommit: async rows => {
                    if (blocked(panel)) return false;
                    busy = true;
                    panel.dataset.ownerStepsBusy = 'true';
                    try {
                        if (panel.matches('[data-application-draft-panel], [data-project-draft-panel]')) return stageOrder ? await stageOrder(list, rows) : false;
                        const body = new FormData();
                        body.set('uuid', list.dataset.taskUuid);
                        body.set('version', list.dataset.stepOrderVersion);
                        rows.forEach(row => body.append('order[]', row.dataset.ownerStep));
                        const response = await apiFetch(urlbase + 'backend/tasks/reorderSteps', { method: 'POST', body });
                        const data = await response.json();
                        if (data.result !== true) { showAlert('danger', data.message || panel.dataset.reloadError); return false; }
                        list.dataset.stepOrderVersion = data.version;
                        rows.forEach((row, index) => { row.querySelector('.task-step-number').textContent = String(index + 1); });
                        delete panel.dataset.ownerStepsBusy;
                        await onSorted?.(list);
                        return true;
                    } catch (_) {
                        showAlert('danger', panel.dataset.reloadError);
                        return false;
                    } finally { busy = false; delete panel.dataset.ownerStepsBusy; refreshSorters(); }
                }
            }));
        });
    };

    document.addEventListener('change', event => {
        const checkbox = event.target.closest('[data-owner-step-completion]');
        if (checkbox?.closest(panelSelector)) checkbox.form.requestSubmit();
    });
    document.addEventListener('submit', async event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.matches('[data-owner-step-form]')) return;
        const panel = form.closest(panelSelector);
        if (!panel) return;
        event.preventDefault();
        const checkbox = form.querySelector('[data-owner-step-completion]');
        if (blocked(panel)) { checkbox.checked = !checkbox.checked; return; }
        const body = new FormData(form);
        const completed = checkbox.checked;
        body.set('completed', completed ? '1' : '0');
        const controls = [...panel.querySelectorAll('[data-owner-step-completion]')].map(node => [node, node.disabled]);
        controls.forEach(([node]) => { node.disabled = true; });
        busy = true;
        panel.dataset.ownerStepsBusy = 'true';
        try {
            const response = await apiFetch(urlbase + 'backend/tasks/' + (completed ? 'completeStep' : 'reopenStep'), { method: 'POST', body });
            const data = await response.json();
            if (data.result !== true) {
                checkbox.checked = !completed;
                showAlert('danger', data.message || panel.dataset.reloadError);
                return;
            }
            delete panel.dataset.ownerStepsBusy;
            await reloadPanel(panel, panel.querySelector('[data-related-reload]'));
        } catch (_) {
            if (checkbox.isConnected) checkbox.checked = !completed;
            showAlert('danger', panel.dataset.reloadError);
        } finally {
            controls.forEach(([node, disabled]) => { if (node.isConnected) node.disabled = disabled; });
            busy = false;
            delete panel.dataset.ownerStepsBusy;
            refreshSorters();
        }
    });
    refreshSorters();
    return refreshSorters;
}
