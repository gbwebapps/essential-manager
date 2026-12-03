import { ProjectTaskDetails } from './ProjectTaskDetails.js';
import { ProjectTaskDocuments } from './ProjectTaskDocuments.js';
import { DocumentsManager } from './components/Documents.js';
import { OwnerTaskActions } from './OwnerTaskActions.js';
import { OwnerTaskImages } from './OwnerTaskImages.js';
import { initOwnerImages } from './OwnerImages.js';
import { disposeNoteCollapses } from './NoteCollapse.js';
import { initOwnerStepActions } from './OwnerStepActions.js';
import { fillTaskSteps } from './TaskSteps.js';
import { TaskModalEditor } from './TaskModalEditor.js';
import { updateNavigationCounts, showModalMessages } from './ManagerFeedback.js';
import { urlbase, action, apiFetch, markUnsavedClean, showAlert, initOffcanvasAutoClose, initRangeDatePicker, askConfirm } from './backend.js';
import { ProjectDraft } from './ProjectDraft.js';
import { setControlValue } from '../components/TomSelect.js';
import { ListManager, AddManager, EditManager, DeleteManager, GeneralDataManager, MetaDataManager } from './modules/Crud.js';

let projectDocuments = [];
const pendingProjectDocuments = () => projectDocuments.some(manager => manager.files.length > 0);
function initProjectDocuments() {
    projectDocuments.filter(manager => !manager.root.isConnected).forEach(manager => manager.destroy());
    const root = document.querySelector('#projects-add, #projects-edit, #show-projects-container');
    projectDocuments = root ? DocumentsManager.mountAll(root) : [];
}
document.addEventListener('documents:pending', event => {
    if (event.target.closest('#projects-add, #projects-edit')) projectDraft?.updateDirty();
});

let projectDraft = null;
let projectTaskImages = null;
let projectTaskDocuments = null;
let ownerImages = { imagePreviewManager: null, galleryOneManager: null };
let projectTaskDetails = null;
let refreshStepSorters = () => {};
let refreshTaskActions = () => {};

const actions = {
    showAll: function() {
        const listManager = new ListManager({
            controller: 'projects',
            url: urlbase + 'backend/projects/showAll',
            rootId: 'projects-list',
            containerId: 'showAll-projects-container',
            searchFields: ['name'],
            searchDates: ['created_at', 'updated_at']
        }, {
            onShowAfter: async data => {
                updateNavigationCounts(data);
                const counts = data.trashCounts;
                const filters = ['active', 'trashed', 'all'];
                if (!counts || !filters.every(filter => Number.isSafeInteger(counts[filter]) && counts[filter] >= 0)) return;
                listManager.root.querySelectorAll('[data-trash-count]').forEach(badge => {
                    const filter = badge.dataset.trashCount;
                    if (!filters.includes(filter)) return;
                    badge.textContent = String(counts[filter]);
                    badge.hidden = false;
                });
            }
        });
        listManager.init();

        new DeleteManager({
            controller: 'projects',
            urls: {
                softDelete: urlbase + 'backend/projects/softDelete',
                restoreDelete: urlbase + 'backend/projects/restoreDelete',
                hardDelete: urlbase + 'backend/projects/hardDelete'
            },
            listManager: listManager
        }).init();

        initRangeDatePicker('#wrapper-projects-created_at-from', '#wrapper-projects-created_at-to');
        initRangeDatePicker('#wrapper-projects-updated_at-from', '#wrapper-projects-updated_at-to');
        initOffcanvasAutoClose('projects-actionsOffcanvas');
    },

    add: function() {
        ownerImages = initOwnerImages('projects', () => projectDraft);
        new AddManager({
            url: urlbase + 'backend/projects/add',
            formSelector: '#projects-add',
            resetSelector: '#add-reset',
            containerId: 'add-projects-container',
            ...ownerImages
        }, {
            onAddBefore: formData => projectDraft.appendTo(formData),
            onResetAfter: data => { initProjectDocuments(); projectDraft.reset(); updateNavigationCounts(data); },
            onAddAfter: updateNavigationCounts
        }).init();
    },

    edit: function() {
        ownerImages = initOwnerImages('projects', () => projectDraft);
        new EditManager({
            url: urlbase + 'backend/projects/edit',
            formSelector: '#projects-edit',
            refreshSelector: '#edit-refresh',
            containerId: 'edit-projects-container',
            ...ownerImages
        }, {
            onEditBefore: formData => {
                if (projectTaskDetails?.busy() || document.querySelector('[data-owner-step-sort][aria-busy=true], [data-project-action-form][data-saving=true], [data-owner-task-action][data-busy=true], [data-owner-steps-busy=true]')) return false;
                projectDraft.appendTo(formData);
            },
            onRefreshBefore: () => !projectTaskDetails?.busy() && !document.querySelector('[data-owner-step-sort][aria-busy=true], [data-project-action-form][data-saving=true], [data-owner-task-action][data-busy=true], [data-owner-steps-busy=true]'),
            onRefreshAfter: () => { initProjectDocuments(); projectDraft.hydrate(); projectTaskDetails?.mount(); markUnsavedClean(document.querySelector('#projects-edit')); },
            onEditAfter: updateNavigationCounts
        }).init();
        initPanels();
    },

    show: function() {
        ownerImages = initOwnerImages('projects', () => projectDraft);
        initPanels();
    }
};

function initPanels() {
    new GeneralDataManager({ url: urlbase + 'backend/projects/getGeneralData', formSelector: '#getGeneralData' }).init();
    new MetaDataManager({ url: urlbase + 'backend/projects/getMetaData', formSelector: '#getMetaData' }).init();
}

function initProjectActions() {
    document.querySelectorAll('[data-project-action-modal]').forEach(modal => {
        const form = modal.querySelector('[data-project-action-form]');
        const taskEditor = new TaskModalEditor(form);
        const taskDocuments = modal.dataset.projectActionKind === 'task' ? new ProjectTaskDocuments(modal, () => projectDraft?.updateDirty(), (uuid, count) => projectDraft?.updateTaskDocumentCount(uuid, count)) : null;
        if (taskDocuments) { projectTaskDocuments = taskDocuments; if (projectDraft) projectDraft.taskDocuments = taskDocuments; }
        const taskImages = modal.dataset.projectActionKind === 'task' ? new OwnerTaskImages(modal, 'projects', () => projectDraft?.updateDirty(), (uuid, count) => projectDraft?.updateTaskImageCount(uuid, count), record => taskDocuments?.applyRecord(record)) : null;
        if (taskImages) { projectTaskImages = taskImages; if (projectDraft) projectDraft.taskImages = taskImages; }
        let resetRecord = null;
        let contextUuid = '';
        let contextName = '';

        /** Apre l'editor completo direttamente sulla sezione richiesta dal dettaglio. */
        const detailShortcut = trigger => {
            const area = trigger?.dataset.projectDetailEdit;
            if (!area || !taskEditor.ready) return;
            const run = () => {
                if (area === 'steps') form.querySelector('[data-task-step-add]')?.click();
                else if (area === 'notes') form.querySelector('[data-task-note-fieldset] [data-modal-note-add]')?.click();
                form.querySelector(area === 'steps' ? '[data-task-steps]' : '[data-task-note-fieldset]')?.scrollIntoView({block:'nearest',behavior:'smooth'});
            };
            if (modal.classList.contains('show')) run();
            else modal.addEventListener('shown.bs.modal', run, {once:true});
        };
        /** Ripristina i campi iniziali mantenendo UUID, contesto e identità della bozza. */
        const resetForm = (keepGallery = false) => {
            if (form.dataset.saving === 'true') return;
            const record = resetRecord;
            form.reset();
            form.dataset.draftId = record?.draftId || '';
            taskEditor.reset(record);
            taskDocuments?.reset(record, keepGallery);
            taskImages?.reset(record, contextUuid, Boolean(projectDraft), keepGallery);
            showModalMessages(form, modal.querySelector('[data-project-action-feedback]'), projectDraft ? projectDraft.text('notice') : modal.dataset.saveNotice);
            modal.querySelector('[data-project-action-submit-label]').textContent = projectDraft ? projectDraft.text(record ? 'updateButton' : 'addButton') : modal.dataset.saveLabel;
            modal.querySelector('.modal-title').textContent = record ? modal.dataset.editTitle : modal.dataset.addTitle;
            form.elements.namedItem('uuid').value = record?.uuid || '';
            for (const name of ['title', 'description', 'status', 'content']) {
                const field = form.elements.namedItem(name);
                if (field) field.value = record?.[name] ?? (name === 'status' ? 'todo' : '');
            }
            const status = form.elements.namedItem('status');
            // TomSelect applica il reset nativo nel ciclo successivo.
            if (status) setTimeout(() => setControlValue(status, record?.status || 'todo'), 0);
            form.elements.namedItem('project_uuid').value = contextUuid;
            const contextField = form.querySelector('[data-task-owner-name], [data-project-action-name]');
            if (contextField instanceof HTMLInputElement) contextField.value = contextName;
            else if (contextField) contextField.textContent = contextName;
        };
        modal.querySelector('[data-modal-reset]').addEventListener('click', () => resetForm(true));
        modal.addEventListener('show.bs.modal', event => {
            if (form.dataset.saving === 'true' || EditManager.instances.get('#projects-edit')?.isSubmitting || document.querySelector('[data-owner-step-sort][aria-busy=true], [data-owner-steps-busy=true]')) { event.preventDefault(); return; }
            taskEditor.cancel();
            const trigger = event.relatedTarget;
            const panel = trigger?.closest('[data-project-related-panel]');
            const kind = modal.dataset.projectActionKind;
            const record = projectDraft ? projectDraft.find(kind, trigger?.dataset.draftId) : (trigger?.dataset.projectRecord ? JSON.parse(trigger.dataset.projectRecord) : null);
            resetRecord = record ? structuredClone(record) : null;
            contextUuid = trigger?.dataset.projectUuid || panel?.dataset.projectUuid || modal.dataset.projectUuid || '';
            contextName = projectDraft ? projectDraft.projectName() : (trigger?.dataset.projectName || panel?.dataset.projectName || modal.dataset.projectName || '');
            resetForm();
            if (projectDraft) detailShortcut(trigger);
            if (kind === 'task' && record?.uuid && ! projectDraft) {
                const body = new FormData();
                body.set('uuid', record.uuid); body.set('project_uuid', contextUuid);
                taskEditor.load(urlbase + 'backend/projects/getTaskForModal', body,
                    loaded => { resetRecord = structuredClone(loaded); resetForm(); detailShortcut(trigger); },
                    () => showModalMessages(form, modal.querySelector('[data-project-action-feedback]'), modal.dataset.saveError, 'error'));
            }
        });
        modal.addEventListener('hidden.bs.modal', () => {
            taskEditor.cancel(); resetRecord = null; resetForm();
        });
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const feedback = modal.querySelector('[data-project-action-feedback]');
            if (form.dataset.saving === 'true' || !taskEditor.ready || taskEditor.steps?.dataset.busy === 'true' || taskDocuments?.manager?.pending) return;
            const draftMode = projectDraft && modal.dataset.draftMode === 'true';
            const kind = modal.dataset.projectActionKind;
            const body = new FormData(form);
            if (kind === 'task') { taskEditor.appendTo(body, action === 'edit'); taskImages.append(body); }
            if (draftMode) {
                if (action === 'edit') {
                    body.set('context', 'edit');
                    if (resetRecord?.version) body.set('version', resetRecord.version);
                } else {
                    body.delete('uuid');
                    body.delete('project_uuid');
                }
            }
            const projectUuid = form.elements.namedItem('project_uuid').value;
            const draftId = form.dataset.draftId || '';
            const generation = projectDraft?.generation;
            form.dataset.saving = 'true';
            const controls = [...form.querySelectorAll('input, textarea, select, button')].map(control => [control, control.disabled]);
            controls.forEach(([control]) => { control.disabled = true; });
            const endpoint = draftMode ? (kind === 'task' ? 'validateTaskDraft' : 'validateNoteDraft') : (kind === 'task' ? 'saveTask' : 'saveNote');
            try {
                const response = await apiFetch(urlbase + 'backend/projects/' + endpoint, { method: 'POST', body });
                const data = await response.json();
                if (draftMode && generation !== projectDraft.generation) return;
                if (data.result !== true) {
                    showModalMessages(form, feedback, data.message || modal.dataset.saveError, data.changed === false ? 'neutral' : 'error', data.errors || {});
                    taskEditor.showErrors();
                    taskImages?.showErrors(data.errors || {});
                    taskDocuments?.showErrors(data.errors || {});
                    return;
                }
                if (draftMode) {
                    if ( ! projectDraft.hasChanges(kind, data.data, draftId) && !taskImages?.hasChanges(draftId) && !taskDocuments?.hasChanges(draftId)) {
                        showModalMessages(form, feedback, modal.dataset.noChanges);
                        return;
                    }
                    form.dataset.draftId = projectDraft.upsert(kind, data.data, draftId, data.previewOutput);
                    taskImages?.commit(form.dataset.draftId);
                    taskDocuments?.commit(form.dataset.draftId);
                    resetRecord = { ...structuredClone(data.data), draftId: form.dataset.draftId };
                    modal.querySelector('[data-project-action-submit-label]').textContent = projectDraft.text('updateButton');
                    showModalMessages(form, feedback, projectDraft.text('updatedFeedback'), 'success');
                } else {
                    const record = data.record;
                    resetRecord = structuredClone(record);
                    form.elements.namedItem('uuid').value = record.uuid;
                    modal.querySelector('.modal-title').textContent = modal.dataset.editTitle;
                    showModalMessages(form, feedback, data.message, 'success');
                    updateNavigationCounts(data);
                    if (kind === 'task') {
                        taskEditor.reset(record);
                        taskDocuments?.reset(record);
                        taskImages?.reset(record, contextUuid);
                        setControlValue(form.elements.namedItem('status'), record.status);
                        form.querySelectorAll('input, textarea, select, button').forEach(control => {
                            if ( ! controls.some(([existing]) => existing === control)) controls.push([control, control.disabled]);
                            control.disabled = true;
                        });
                    }
                    const panel = document.querySelector(`[data-project-related-panel="${kind}"][data-project-uuid="${projectUuid}"]`);
                    if (panel) await reloadRelatedPanel(panel, panel.querySelector('[data-related-reload]'));
                    const list = ListManager.instances['showAll-projects-container'];
                    if (list) await list.showAll();
                }
            } catch (error) {
                showModalMessages(form, feedback, modal.dataset.saveError, 'error');
            } finally {
                controls.forEach(([control, disabled]) => { if (control.isConnected) control.disabled = disabled; });
                delete form.dataset.saving;
            }
        });
    });
}

function initRelatedPanels() {
    document.addEventListener('click', async event => {
        const button = event.target.closest('[data-related-reload]');
        const panel = button?.closest('[data-project-related-panel]');
        if ( ! panel || panel.hasAttribute('data-project-draft-panel')) return;
        await reloadRelatedPanel(panel, button);
    });
}

async function reloadRelatedPanel(panel, button) {
    if (panel.dataset.loading === 'true' || panel.dataset.ownerStepsBusy === 'true' || projectTaskDetails?.busy()) return;
    const container = panel.querySelector('[data-related-items]');
    const kind = panel.dataset.projectRelatedPanel;
    if ( ! ['task', 'note'].includes(kind)) return;

    panel.dataset.loading = 'true';
    container.setAttribute('aria-busy', 'true');
    try {
        let output = container.innerHTML;
        if (panel.dataset.projectUuid) {
            const body = new FormData();
            body.set('uuid', panel.dataset.projectUuid);
            body.set('context', panel.dataset.relatedContext === 'show' ? 'show' : 'edit');
            const response = await apiFetch(urlbase + 'backend/projects/' + (kind === 'task' ? 'getTasks' : 'getNotes'), { method: 'POST', body, loader: button });
            const data = await response.json();
            if (data.result !== true || typeof data.output !== 'string') throw new Error('Invalid related panel response');
            updateNavigationCounts(data);
            output = data.output;
        }
        if ( ! container.isConnected) return;
        button.disabled = true;
        await replaceRelatedPanel(container, output);
    } catch (error) {
        if (panel.isConnected) showAlert('danger', panel.dataset.reloadError);
    } finally {
        delete panel.dataset.loading;
        container.removeAttribute('aria-busy');
        button.disabled = false;
    }
}

async function replaceRelatedPanel(container, output) {
    const opened = new Set([...container.querySelectorAll('.collapse.show, .collapsing')].filter(element => {
        return container.querySelector(`[aria-controls="${element.id}"]`)?.getAttribute('aria-expanded') === 'true';
    }).map(element => element.id));
    const template = document.createElement('template');
    template.innerHTML = output;
    template.content.querySelectorAll('.collapse').forEach(element => {
        if ( ! opened.has(element.id)) return;
        element.classList.add('show');
        template.content.querySelectorAll(`[aria-controls="${element.id}"]`).forEach(toggle => toggle.setAttribute('aria-expanded', 'true'));
    });

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        disposeNoteCollapses(container);
        container.replaceChildren(template.content);
        refreshStepSorters(); projectTaskDetails?.mount();
        return;
    }

    const height = container.getBoundingClientRect().height;
    await container.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 120, easing: 'ease-in', fill: 'forwards' }).finished;
    if ( ! container.isConnected) return;
    const focusId = container.contains(document.activeElement) ? document.activeElement.id : null;
    disposeNoteCollapses(container);
    container.replaceChildren(template.content);
    const nextHeight = container.getBoundingClientRect().height;
    container.style.height = `${height}px`;
    container.style.overflow = 'hidden';
    const animation = container.animate([
        { height: `${height}px`, opacity: 0 },
        { height: `${nextHeight}px`, opacity: 1 }
    ], { duration: 220, easing: 'ease-in-out', fill: 'forwards' });
    await animation.finished;
    container.getAnimations().forEach(current => current.cancel());
    container.style.height = '';
    container.style.overflow = '';
    refreshStepSorters(); projectTaskDetails?.mount();
    if (focusId && document.activeElement === document.body) document.getElementById(focusId)?.focus({ preventScroll: true });
}

if (['add', 'edit'].includes(action)) {
    projectDraft = new ProjectDraft({
        onStateChange: () => refreshTaskActions(),
        hasExternalChanges: () => Boolean(pendingProjectDocuments() || projectTaskDocuments?.hasPending(projectDraft?.items.task) || ownerImages.imagePreviewManager?.files.length || projectTaskImages?.hasPending(projectDraft?.items.task)),
        replacePanel: replaceRelatedPanel,
        isBusy: () => Boolean(EditManager.instances.get('#projects-edit')?.isSubmitting),
        resetModals: () => {
            document.querySelectorAll('[data-project-action-modal]').forEach(modal => {
                const form = modal.querySelector('[data-project-action-form]');
                form.reset();
                form.dataset.draftId = '';
                fillTaskSteps(form.querySelector('[data-task-steps]'));
            });
        }
    });
    projectDraft.hydrate();
}

/** Cancella solo l'elemento del pannello corrente, senza toccare il form principale. */
document.addEventListener('submit', async event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.matches('[data-related-delete]')) return;
    const panel = form.closest('[data-project-related-panel]');
    if (!panel) return;
    event.preventDefault();
    if (form.dataset.busy === 'true' || panel.dataset.ownerStepsBusy === 'true') return;
    form.dataset.busy = 'true';
    const button = form.querySelector('[type="submit"]');
    button.disabled = true;
    try {
        if (!await askConfirm(form.dataset.confirm)) return;
        const endpoint = form.dataset.relatedDelete === 'task' ? 'deleteTask' : 'deleteNote';
        const response = await apiFetch(urlbase + 'backend/projects/' + endpoint, { method: 'POST', body: new FormData(form) });
        const data = await response.json();
        if (data.result !== true) { showAlert('danger', data.message); return; }
        updateNavigationCounts(data);
        await reloadRelatedPanel(panel, panel.querySelector('[data-related-reload]'));
        if (data.message) showAlert('success', data.message);
    } catch (error) {
        showAlert('danger', panel.dataset.reloadError);
    } finally {
        delete form.dataset.busy;
        if (button.isConnected) button.disabled = false;
    }
});

const ownerTaskActions = new OwnerTaskActions({
    module: 'projects', getDraft: () => projectDraft, replacePanel: replaceRelatedPanel,
    isBlocked: () => Boolean(projectTaskDetails?.busy() || EditManager.instances.get('#projects-edit')?.isSubmitting || document.querySelector('[data-project-action-form][data-saving=true], [data-owner-step-sort][aria-busy=true], .modal.show'))
});
refreshTaskActions = () => ownerTaskActions.refresh();

initRelatedPanels();
initProjectActions();
refreshStepSorters = initOwnerStepActions('[data-project-related-panel="task"]', (panel,button) => projectTaskDetails ? projectTaskDetails.refreshTask() : reloadRelatedPanel(panel,button), {
    sorting: true, isBlocked: () => Boolean(EditManager.instances.get('#projects-edit')?.isSubmitting || document.querySelector('[data-project-action-form][data-saving=true], [data-owner-task-action][data-busy=true], [data-owner-steps-busy=true]')),
    onSorted:()=>projectTaskDetails?.refreshTask(),
    stageOrder: (list, rows) => projectDraft.stageTaskOrder(list, rows)
});

if (actions[action]) {
    actions[action]();
}
initProjectDocuments();

if (['add','edit','show'].includes(action)) {
    projectTaskDetails = new ProjectTaskDetails({getDraft:()=>projectDraft,getImages:()=>projectTaskImages,getDocuments:()=>projectTaskDocuments,context:action,refreshed:()=>{refreshStepSorters();refreshTaskActions();}});
    projectTaskDetails.mount();
}
