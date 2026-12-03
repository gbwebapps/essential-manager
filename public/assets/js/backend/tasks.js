import { ScopedGeneralDataManager as GeneralDataManager } from './ScopedGeneralDataManager.js';
import { PanelFormState } from './PanelFormState.js';
import { StepSorter } from './StepSorter.js';
import { UploadPreviewImgManager } from './components/UploadPreview.js';
import { DocumentsManager } from './components/Documents.js';
import { syncTaskDocumentsWritable } from './TaskDocuments.js';
import { GalleryOneManager } from './components/GalleryOne.js';
import { showModalMessages } from './ManagerFeedback.js';
import { TaskModalEditor } from './TaskModalEditor.js';
import { refreshTaskSteps } from './TaskSteps.js';
import { urlbase, action, apiFetch, markUnsavedClean, showAlert, initOffcanvasAutoClose, initRangeDatePicker, askConfirm, setUnsavedExternalState } from './backend.js';
import { ListManager, AddManager, EditManager, DeleteManager, MetaDataManager } from './modules/Crud.js';


// Il percorso è definito dalla vista del contesto, mai da un parametro del form.
const taskRouteBase = document.querySelector('[data-task-route-base]')?.dataset.taskRouteBase || 'backend/tasks/';
const taskEndpoint = name => urlbase + taskRouteBase + name;

/** Cancella testo e associazioni di lingua degli errori del solo form Tasks. */
function clearTaskError(node) {
    node.textContent = '\u00A0';
    node.removeAttribute('data-i18n-text');
    delete node.dataset.validationAlertToken;
}
function taskErrorNodes(scope = document) {
    return [...scope.querySelectorAll('#tasks-add [class], #tasks-edit [class]')].filter(node => [...node.classList].some(name => name.startsWith('error_')));
}
document.addEventListener('submit', event => {
    if (event.target.matches('#tasks-add, #tasks-edit')) taskErrorNodes().forEach(clearTaskError);
}, true);
// Conserva il legame con l'alert chiuso: non tocca errori di richieste più recenti.
const closingTaskErrors = new WeakMap();
document.addEventListener('close.bs.alert', event => {
    if (!event.target.closest('#alert-container')) return;
    closingTaskErrors.set(event.target, taskErrorNodes().map(node => [node, node.dataset.validationAlertToken]));
});
document.addEventListener('closed.bs.alert', event => {
    for (const [node, token] of closingTaskErrors.get(event.target) || []) {
        if (!node.dataset.validationAlertToken || node.dataset.validationAlertToken === token) clearTaskError(node);
    }
    closingTaskErrors.delete(event.target);
});

const actions = {
    showAll: function() {
        const listManager = new ListManager({
            controller: 'tasks',
            storageKey: document.getElementById('tasks-list')?.dataset.archiveList === 'archived' ? 'tasks-archive' : 'tasks',
            url: taskEndpoint(document.getElementById('tasks-list')?.dataset.archiveList === 'archived' ? 'archived' : 'showAll'),
            rootId: 'tasks-list',
            containerId: 'showAll-tasks-container',
            searchFields: ['title', 'project_uuid', 'application_uuid', 'status'],
            searchDates: ['created_at', 'updated_at']
        }, {
            onShowAfter: async data => {
                if (data.navigationCounts) {
                    document.querySelectorAll('[data-navigation-count]').forEach(badge => {
                        const count = data.navigationCounts[badge.dataset.navigationCount];
                        if (Number.isSafeInteger(count)) badge.textContent = String(count);
                    });
                }
                if (typeof data.overviewOutput === 'string') await replaceRelatedPanel(document.getElementById('tasks-overview-container'), data.overviewOutput);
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
        const origin = new URL(window.location.href).searchParams.get('project_uuid');
        if (origin && /^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i.test(origin)) {
            listManager.updateNestedState('searchFields', 'project_uuid', origin);
            listManager.updateState('page', 1);
        }
        listManager.init();

        new DeleteManager({
            controller: 'tasks',
            urls: {
                softDelete: taskEndpoint('softDelete'),
                restoreDelete: taskEndpoint('restoreDelete'),
                hardDelete: taskEndpoint('hardDelete')
            },
            listManager: listManager
        }).init();

        initRangeDatePicker('#wrapper-tasks-created_at-from', '#wrapper-tasks-created_at-to');
        initRangeDatePicker('#wrapper-tasks-updated_at-from', '#wrapper-tasks-updated_at-to');
        initOffcanvasAutoClose('tasks-actionsOffcanvas');
    },

    add: function() {
        mainTaskImages = document.querySelector('#tasks-add #uploadPreview') ? new TaskUploadPreview() : null;
        new AddManager({
            url: taskEndpoint('add'),
            formSelector: '#tasks-add',
            resetSelector: '#add-reset',
            containerId: 'add-tasks-container',
            imagePreviewManager: mainTaskImages
        }, {
            onAddBefore: body => taskFormEditor()?.appendTo(body),
            onResetAfter: data => { initTaskForm(); markUnsavedClean(document.querySelector('#tasks-add')); document.querySelectorAll('[data-navigation-count]').forEach(node => { const count = data.navigationCounts?.[node.dataset.navigationCount]; if (Number.isSafeInteger(count)) node.textContent = String(count); }); }
        }).init();
    },

    edit: function() {
        mainTaskImages = document.querySelector('#tasks-edit #uploadPreview') ? new TaskUploadPreview() : null;
        const galleryOneManager = document.querySelector('#tasks-edit #galleryOne') ? new GalleryOneManager() : null;
        // La risposta nativa include #imagesData: sostituisce il contenitore esterno evitando ID annidati.
        if (galleryOneManager) galleryOneManager.containerId = '#galleryOne';
        new EditManager({
            url: taskEndpoint('edit'),
            formSelector: '#tasks-edit',
            refreshSelector: '#edit-refresh',
            containerId: 'edit-tasks-container',
            imagePreviewManager: mainTaskImages,
            galleryOneManager
        }, {
            onEditBefore: body => taskFormEditor()?.appendTo(body),
            onRefreshAfter: () => { initTaskForm(); markUnsavedClean(document.querySelector('#tasks-edit')); }
        }).init();
        initPanels();
    },

    show: function() {
        DocumentsManager.mountAll(document.getElementById('show-tasks-container'));
        syncTaskDocumentsWritable(document);
        if (document.querySelector('#task-images')) {
            const gallery = new GalleryOneManager();
            gallery.containerId = '#galleryOne';
            new UploadPreviewImgManager(gallery, { saveImagesUrl: taskEndpoint('saveImages') });
        }
        initPanels();
    }
};

function initPanels() {
    let generalSnapshot = null;
    new GeneralDataManager({ url: taskEndpoint('getGeneralData'), formSelector:'#getGeneralData',
        acceptResponse: () => action !== 'edit' || generalSnapshot === mainPanelState?.snapshot('general')
    }, {
        onGeneralDataBefore: async () => {
            if (taskActionBusy || EditManager.instances.get('#tasks-edit')?.isSubmitting) return false;
            initTaskForm();
            if (action !== 'edit') return true;
            if (!mainTaskEditor?.ready || !await mainPanelState.confirm('general')) return false;
            generalSnapshot=mainPanelState.snapshot('general');
        },
        onGeneralDataAfter: () => { if (action === 'edit') mainPanelState.rebase('general'); }
    }).init();
    new MetaDataManager({ url: taskEndpoint('getMetaData'), formSelector: '#getMetaData', containerId: 'task-meta-content' }, {
        onMetaDataBefore: () => {
            const panel = document.getElementById('metaData');
            panel.style.height = `${panel.getBoundingClientRect().height}px`;
            panel.style.overflow = 'hidden';
        },
        onMetaDataAfter: async () => {
            const panel = document.getElementById('metaData');
            const content = document.getElementById('task-meta-content');
            try {
                if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    await panel.animate([{height:panel.style.height},{height:`${content.getBoundingClientRect().height}px`}], {duration:250,easing:'ease-in-out'}).finished;
                }
            } finally { panel.style.height = ''; panel.style.overflow = ''; }
        },
        onMetaDataError: () => {
            const panel = document.getElementById('metaData');
            panel.style.height = ''; panel.style.overflow = '';
        }
    }).init();
}

export async function replaceRelatedPanel(container, output, onReplace = null) {
    if (!container) return;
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

    if (container.innerHTML.trim() === template.innerHTML.trim()) return;

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        container.replaceChildren(template.content);
        onReplace?.();
        return;
    }

    const height = container.getBoundingClientRect().height;
    await container.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 120, easing: 'ease-in', fill: 'forwards' }).finished;
    if ( ! container.isConnected) return;
    const focusId = container.contains(document.activeElement) ? document.activeElement.id : null;
    container.replaceChildren(template.content);
    onReplace?.();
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
    if (focusId && document.activeElement === document.body) document.getElementById(focusId)?.focus({ preventScroll: true });
}

let mainTaskEditor = null;
let mainTaskImages = null;
let mainTaskDocuments = [];
const pendingTaskDocuments = () => mainTaskDocuments.some(manager => manager.files.length > 0);
let mainPanelState = null;

/** Riusa UploadPreview nativo e mantiene l'unione delle bozze immagini/note nel controllo di uscita. */
class TaskUploadPreview extends UploadPreviewImgManager {
    syncUnsavedState() {
        const form = this.getUnsavedForm();
        if (mainPanelState?.form === form) mainPanelState.sync();
        else if (form) setUnsavedExternalState(form, this.files.length > 0 || Boolean(mainTaskEditor?.hasNoteChanges() || pendingTaskDocuments()));
    }
}
document.addEventListener('documents:pending', event => {
    if (!event.target.closest('#tasks-add, #tasks-edit')) return;
    if (mainPanelState) mainPanelState.sync();
    else if (event.target.closest('#tasks-add')) setUnsavedExternalState(document.querySelector('#tasks-add'), Boolean(mainTaskImages?.files.length || pendingTaskDocuments() || mainTaskEditor?.hasNoteChanges()));
});

const stepState = steps => JSON.stringify([...steps.querySelectorAll('[data-step-title], [data-step-uuid]')].map(field=>[field.name,field.value]));

/** Riutilizza l'editor delle bozze e libera il precedente dopo il refresh dei campi. */
function initTaskForm() {
    const form = document.querySelector('#tasks-add, #tasks-edit');
    mainTaskDocuments.filter(manager => !manager.root.isConnected).forEach(manager => manager.destroy());
    mainTaskDocuments = form ? DocumentsManager.mountAll(form) : [];
    const steps = form?.querySelector('[data-task-steps]');
    if (mainTaskEditor?.steps === steps) return;
    mainPanelState?.destroy(); mainPanelState=null;
    mainTaskEditor?.destroy();
    mainTaskEditor = form && steps ? new TaskModalEditor(form, { hasExternalChanges: () => Boolean(mainTaskImages?.files.length || pendingTaskDocuments() || mainPanelState?.hasChanges()) }) : null;
    if (form?.id === 'tasks-edit') mainPanelState = new PanelFormState(form, {general:'#generalData',steps:'[data-task-steps-editor]'}, () => Boolean(mainTaskImages?.files.length || pendingTaskDocuments() || mainTaskEditor?.hasNoteChanges()));
}

/** @returns {TaskModalEditor|null} Editor attuale da serializzare prima del submit. */
function taskFormEditor() {
    initTaskForm();
    return mainTaskEditor;
}

/** @param {FormData} body Payload del form. @returns {unknown} Contesto locale aggiunto dall'eventuale lista incorporata. */
function taskRequestContext(body, source = null) {
    const detail = { body, source, context: null };
    document.dispatchEvent(new CustomEvent('essential:task-request', { detail }));
    return detail.context;
}
/** @param {Object} data Risposta server. @param {unknown} context Stato locale della richiesta. @returns {Promise<boolean>} True se la lista ha consumato i partial senza altre chiamate. */
async function consumeTaskResponse(data, context) {
    const detail = { data, context, handled: false, pending: [] };
    document.dispatchEvent(new CustomEvent('essential:task-response', { detail }));
    await Promise.all(detail.pending);
    return detail.handled;
}

/** Ricarica i soli passi; conserva campi generali, note del task e relativo stato non salvato. */
document.addEventListener('click', async event=>{
    const button=event.target.closest('[data-task-steps-reload]');
    if (!button || button.disabled) return;
    const edit=button.dataset.context==='edit';
    const panel=button.closest(edit?'[data-task-steps-editor]':'[data-task-steps-panel]');
    const form=edit?panel?.closest('#tasks-edit'):null;
    if (!panel || panel.dataset.loading==='true' || taskActionBusy || EditManager.instances.get('#tasks-edit')?.isSubmitting) return;
    initTaskForm();
    if (edit && (mainPanelState.hasChanges('steps') || mainTaskEditor?.hasNoteChanges(true)) && !await askConfirm(panel.dataset.stepReloadConfirm)) return;
    const editor=mainTaskEditor;
    const snapshot=edit?[stepState(panel),editor.notesState(true)]:null;
    panel.dataset.loading='true';button.disabled=true;
    try {
        const body=new FormData();body.set('uuid',panel.dataset.taskUuid);body.set('context',edit?'edit':'show');
        const response=await apiFetch(taskEndpoint('getSteps'),{method:'POST',body,loader:button});const data=await response.json();
        if (data.result!==true) { showAlert('danger',data.message);return; }
        if (!panel.isConnected || (edit && (editor !== mainTaskEditor || stepState(panel)!==snapshot[0] || editor.notesState(true)!==snapshot[1]))) return;
        const template=document.createElement('template');template.innerHTML=data.output;
        const next=template.content.querySelector(edit?'[data-task-steps-editor]':'[data-task-steps-panel]');
        if (!next) throw new Error('Invalid Steps response');

        await replaceRelatedPanel(panel,next.innerHTML);
        if (edit) {
            refreshTaskSteps(panel);
            mainPanelState.rebase('steps');
        } else { initShowStepSort(); }
    } catch (_) {
        showAlert('danger',panel.dataset.reloadError);
    } finally {
        delete panel.dataset.loading;if (button.isConnected) button.disabled=false;
    }
});

let taskActionBusy = false;
function lockTaskActions() {
    if (!taskActionBusy) return;
    document.querySelectorAll('.task-action button, .task-action input[type="checkbox"], [data-task-step-sort] [data-step-drag-handle]').forEach(control => {
        if (!control.disabled) { control.dataset.taskBusy = 'true'; control.disabled = true; }
    });
}

/** Rilegge note in Edit senza scritture né perdita silenziosa delle modifiche locali. */
document.addEventListener('click', async event => {
    const button = event.target.closest('[data-editor-notes-reload]');
    const panel = button?.closest('[data-task-note-fieldset]');
    const form = panel?.closest('#tasks-edit');
    if (!form || button.disabled || panel.dataset.loading === 'true' || taskActionBusy || EditManager.instances.get('#tasks-edit')?.isSubmitting) return;
    const editor = taskFormEditor();
    if (!editor?.ready || (editor.hasNoteChanges('task') && !await askConfirm(document.getElementById('lang-definitions').dataset.unsavedChanges))) return;
    const snapshot = editor.notesState('task');
    panel.dataset.loading = 'true';
    try {
        const body = new FormData(); body.set('uuid', panel.dataset.taskUuid); body.set('context', 'edit'); body.set('scope','task');
        const response = await apiFetch(taskEndpoint('getNotes'), { method: 'POST', body, loader: button });
        const data = await response.json();
        if (data.result !== true || !data.record) throw new Error('Invalid editor notes response');
        if (!panel.isConnected || editor !== mainTaskEditor || editor.notesState('task') !== snapshot) return;
        editor.reloadTaskNotes(data.record.notes);
        mainPanelState.sync();
    } catch (_) {
        if (panel.isConnected) showAlert('danger', panel.dataset.reloadError);
    } finally { delete panel.dataset.loading; }
});

/** Rilegge i dati del solo task aperto nella lista Studio, con loader del pulsante e senza altre richieste. */
document.addEventListener('click', async event => {
    const button = event.target.closest('[data-task-general-reload]');
    const panel = button?.closest('[data-task-detail]');
    if (!panel || button.disabled || panel.dataset.loading === 'true' || taskActionBusy) return;
    panel.dataset.loading = 'true';
    try {
        const body = new FormData(); body.set('uuid', panel.dataset.taskDetail); body.set('context', 'show');
        const response = await apiFetch(taskEndpoint('getGeneralData'), { method:'POST', body, loader:button });
        const data = await response.json();
        if (data.result !== true) { showAlert('danger', data.message); return; }
        if (!panel.isConnected) return;
        await replaceRelatedPanel(panel.querySelector('[data-task-general-content]'), data.output);
    } catch (_) { if (panel.isConnected) showAlert('danger', panel.querySelector('[data-task-steps-panel]')?.dataset.reloadError); }
    finally { delete panel.dataset.loading; }
});

/** Ricarica le note con la stessa transizione dei pannelli Applications. */
async function reloadNotes(panel = document.querySelector('[data-task-related-panel]'), button = null, allNotes = false) {
    if (!panel || panel.dataset.loading === 'true') return;
    const container = panel.querySelector('[data-related-items]');
    panel.dataset.loading = 'true';
    container.setAttribute('aria-busy', 'true');
    try {
        const body = new FormData(); body.set('uuid', panel.dataset.taskUuid); body.set('scope',allNotes?'all':'task');
        const response = await apiFetch(taskEndpoint('getNotes'), { method: 'POST', body, loader: button });
        const data = await response.json();
        if (data.result !== true || typeof data.output !== 'string') throw new Error('Invalid notes response');
        const replacements = [];
        if (container.isConnected) replacements.push(replaceRelatedPanel(container, data.output));
        Object.entries(data.stepOutputs || {}).forEach(([uuid, output]) => {
            document.querySelectorAll('[data-step-note-items]').forEach(node => {
                if (node.dataset.stepNoteItems === uuid) replacements.push(replaceRelatedPanel(node, output));
            });
        });
        await Promise.all(replacements);
    } catch (error) {
        if (panel.isConnected) showAlert('danger', panel.dataset.reloadError);
    } finally {
        delete panel.dataset.loading; container.removeAttribute('aria-busy');
    }
}

document.addEventListener('click', event => {
    const button = event.target.closest('[data-related-reload]');
    const panel = button?.closest('[data-task-related-panel]') || button?.closest('[data-task-note-fieldset]')?.querySelector('[data-task-related-panel]');
    if (panel) reloadNotes(panel, button);
});

document.addEventListener('change', event => {
    const checkbox = event.target.closest('[data-step-completion]');
    if (checkbox) checkbox.form.requestSubmit();
});

/** Invia azioni su task e passi; il server decide identità, appartenenza e permessi. */
document.addEventListener('submit', async event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.matches('.task-action')) return;
    event.preventDefault();
    const checkbox = form.querySelector('[data-step-completion]');
    if (taskActionBusy) { if (checkbox) checkbox.checked = !checkbox.checked; return; }
    taskActionBusy = true; document.documentElement.dataset.taskActionBusy = 'true'; lockTaskActions();
    try {
        if (form.dataset.confirm && !await askConfirm(form.dataset.confirm)) { if (checkbox) checkbox.checked = !checkbox.checked; return; }
        const body = new FormData(form);
        if (form.id === 'tasks-delete-note' && event.submitter) {
            body.set('uuid', event.submitter.value);
            if (event.submitter.dataset.taskUuid) body.set('task_uuid', event.submitter.dataset.taskUuid);
        }
        if (checkbox) body.set('completed', checkbox.checked ? '1' : '0');
        const context = taskRequestContext(body, form);
        const response = await apiFetch(taskEndpoint(form.dataset.endpoint), { method: 'POST', body });
        const data = await response.json();
        if (data.result !== true) { if (checkbox) checkbox.checked = !checkbox.checked; showAlert('danger', data.message); return; }
        if (!await consumeTaskResponse(data, context)) {
            if (data.navigationCounts) document.querySelectorAll('[data-navigation-count]').forEach(badge => { const count=data.navigationCounts[badge.dataset.navigationCount]; if (Number.isSafeInteger(count)) badge.textContent=String(count); });
            if (action === 'showAll' && ['setCurrent','archive','unarchive'].includes(form.dataset.endpoint)) {
                await ListManager.instances['showAll-tasks-container']?.showAll();
                lockTaskActions();
            } else if (typeof data.generalOutput === 'string') {
                await updateStepPanels(data);
            } else if (form.dataset.endpoint === 'deleteNote') {
                await reloadNotes(undefined,null,true);
            } else {
                const generalForm = document.getElementById('getGeneralData');
                const metaForm = document.getElementById('getMetaData');
                if (generalForm) await GeneralDataManager.instances.get('#getGeneralData')?.getGeneralData(new FormData(generalForm));
                lockTaskActions();
                if (metaForm) await MetaDataManager.instances.get('#getMetaData')?.getMetaData(new FormData(metaForm));

            }
            if (action === 'show' && typeof data.notesPanelOutput === 'string') {
                    const template=document.createElement('template'); template.innerHTML=data.notesPanelOutput;
                    const panel=document.querySelector('[data-task-related-panel="note"]');
                    const next=template.content.querySelector('[data-task-related-panel="note"]');
                    if (panel && next) await replaceRelatedPanel(panel,next.innerHTML);
                }
            if (action === 'show' && typeof data.linksBarOutput === 'string') await replaceRelatedPanel(document.getElementById('links-bar-view'),data.linksBarOutput);
        }
        if (data.message) showAlert('success', data.message);
    } catch (error) {
        if (checkbox && checkbox.isConnected) checkbox.checked = !checkbox.checked;
    } finally {
        taskActionBusy = false; delete document.documentElement.dataset.taskActionBusy;
        document.querySelectorAll('[data-task-busy]').forEach(control => { control.disabled = false; delete control.dataset.taskBusy; });
    }
});

/** Conserva anteprime e galleria durante reload/azioni sui campi del task. */
async function updateTaskShowSteps(data) {
    const images = document.getElementById('task-images');
    if (!images) return;
    if (typeof data.stepsOutput === 'string') await replaceRelatedPanel(document.getElementById('task-show-steps'), data.stepsOutput);
    // Solo le azioni aggiornano i controlli dipendenti dallo stato del task.
    const fields = document.createElement('template');
    fields.innerHTML = data.generalOutput ?? data.output ?? '';
    const writable = fields.content.querySelector('[data-task-images-writable]')?.dataset.taskImagesWritable === 'true';
    document.querySelectorAll('[data-task-documents]').forEach(root => { root.dataset.documentsWritable = String(writable); });
    syncTaskDocumentsWritable(document);
    images.querySelector('#uploadPreview').hidden = !writable;
    document.querySelector('#getImages [name=context], input[form=getImages][name=context]').value = writable ? 'edit' : 'show';
    images.querySelectorAll('.galleryOneAction').forEach(button => { button.hidden = !writable; });
}

/** Aggiorna la scheda da un'unica risposta senza richiedere nuovamente task e metadati. */
async function updateStepPanels(data) {
    await Promise.all([
        replaceRelatedPanel(document.getElementById('generalData'), data.generalOutput),
        replaceRelatedPanel(document.getElementById('task-meta-content'), data.metaOutput)
    ]);
    await updateTaskShowSteps(data);
    initShowStepSort();
}

const showStepSorters = new WeakMap();

/** Collega il trascinamento solo ai passi modificabili della scheda Show. */
export function initShowStepSort() {
    document.querySelectorAll('[data-task-step-sort]').forEach(list => {
        if (showStepSorters.has(list)) return;
        list.querySelectorAll('[data-step-drag-handle]').forEach(handle => { handle.disabled = list.children.length < 2; });
        const sorter = new StepSorter(list, {
            rowSelector: '[data-work-step]',
            isBlocked: () => taskActionBusy,
            onCommit: async rows => {
                if (taskActionBusy) return false;
                taskActionBusy = true; document.documentElement.dataset.taskActionBusy = 'true'; lockTaskActions();
                let persisted = false;
                try {
                    const body = new FormData(); body.set('uuid', list.dataset.taskUuid); body.set('version', list.dataset.stepOrderVersion);
                    rows.forEach(row => body.append('order[]', row.dataset.workStep));
                    const response = await apiFetch(taskEndpoint('reorderSteps'), { method: 'POST', body });
                    const data = await response.json();
                    if (data.result !== true) { showAlert('danger', data.message || list.dataset.sortError); return false; }
                    persisted = true;
                    list.dataset.stepOrderVersion = data.version;
                    list.querySelectorAll('input[name=version]').forEach(input => { input.value = data.version; });
                    rows.forEach((row, index) => { row.querySelector('.task-step-number').textContent = String(index + 1); });
                    await replaceRelatedPanel(document.getElementById('task-meta-content'), data.metaOutput);
                    if (data.message) showAlert('success', data.message);
                    return true;
                } catch (_) {
                    // Un errore di rendering dopo la conferma non annulla un ordine gia persistito.
                    if (!persisted && list.isConnected) showAlert('danger', list.dataset.sortError);
                    return persisted;
                } finally {
                    taskActionBusy = false; delete document.documentElement.dataset.taskActionBusy;
                    document.querySelectorAll('[data-task-busy]').forEach(control => { control.disabled = false; delete control.dataset.taskBusy; });
                }
            }
        });
        showStepSorters.set(list, sorter);
    });
}

/** Usa lo stesso modale di Applications, limitato alle note del task o del passo. */
const noteModal = document.getElementById('tasks-note-modal');
if (noteModal) {
    const form = noteModal.querySelector('form');
    let resetRecord = null;
    let taskUuid = '';
    let taskTitle = '';
    let stepTitle = '';
    let stepUuid = '';
    /** Ripristina nota e contesto iniziali; una nota modificata conserva il proprio UUID. */
    const resetForm = () => {
        if (form.dataset.saving === 'true') return;
        form.reset();
        form.elements.namedItem('task_uuid').value = taskUuid;
        form.elements.namedItem('step_uuid').value = resetRecord?.step_uuid || stepUuid;
        form.elements.namedItem('uuid').value = resetRecord?.uuid || '';
        form.elements.namedItem('content').value = resetRecord?.content || '';
        noteModal.querySelector('[data-note-task-title]').textContent = taskTitle;
        noteModal.querySelector('[data-note-step-context]').hidden = !form.elements.namedItem('step_uuid').value;
        noteModal.querySelector('[data-note-step-title]').textContent = stepTitle;
        const feedback = noteModal.querySelector('[data-note-feedback]');
        showModalMessages(form, feedback, feedback.dataset.defaultFeedback);
    };
    noteModal.querySelector('[data-modal-reset]').addEventListener('click', resetForm);
    noteModal.addEventListener('show.bs.modal', event => {
        const trigger = event.relatedTarget;
        const record = trigger?.dataset.taskNoteRecord ? JSON.parse(trigger.dataset.taskNoteRecord) : null;
        resetRecord = record ? structuredClone(record) : null;
        taskUuid = trigger?.dataset.taskUuid || '';
        taskTitle = trigger?.dataset.taskTitle || '';
        stepUuid = trigger?.dataset.taskNoteStep || '';
        stepTitle = trigger?.dataset.taskStepTitle || '';
        resetForm();
    });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (form.dataset.saving === 'true') return;
        const body = new FormData(form);
        const context = taskRequestContext(body, form);
        const controls = [...form.querySelectorAll('input, textarea, button')].map(node => [node, node.disabled]);
        controls.forEach(([node]) => node.disabled = true); form.dataset.saving = 'true';
        const feedback = noteModal.querySelector('[data-note-feedback]');
        try {
            const response = await apiFetch(taskEndpoint('saveNote'), { method: 'POST', body });
            const data = await response.json();
            showModalMessages(form, feedback, data.message, data.result === true ? 'success' : (data.changed === false ? 'neutral' : 'error'), data.errors || {});
            if (data.result === true) {
                form.elements.namedItem('uuid').value = data.uuid;
                resetRecord = { uuid: data.uuid, content: form.elements.namedItem('content').value, step_uuid: form.elements.namedItem('step_uuid').value };
                if (!await consumeTaskResponse(data, context)) await reloadNotes(undefined,null,true);
            }
        } catch (error) {
            showModalMessages(form, feedback, noteModal.dataset.saveError, 'error');
        } finally {
            controls.forEach(([node, disabled]) => node.disabled = disabled); delete form.dataset.saving;
        }
    });
}


/** Modale unico dei passi: riutilizzato da Show e dai dettagli aperti della lista Studio. */
const stepModal = document.getElementById('tasks-step-modal');
if (stepModal) {
    const form = stepModal.querySelector('form');
    const feedback = stepModal.querySelector('[data-step-feedback]');
    let record = null;
    let taskUuid = '';
    let taskTitle = '';
    const reset = () => {
        if (form.dataset.saving === 'true') return;
        form.reset();
        form.elements.namedItem('uuid').value = taskUuid;
        form.elements.namedItem('step_uuid').value = record?.uuid || '';
        form.elements.namedItem('version').value = record?.version || '';
        form.elements.namedItem('title').value = record?.title || '';
        stepModal.querySelector('#tasks-step-task').value = taskTitle;
        stepModal.querySelector('.modal-title').textContent = record ? stepModal.dataset.editTitle : stepModal.dataset.addTitle;
        showModalMessages(form, feedback, feedback.dataset.defaultFeedback);
    };
    stepModal.addEventListener('show.bs.modal', event => {
        if (taskActionBusy || form.dataset.saving === 'true') { event.preventDefault(); return; }
        const trigger = event.relatedTarget;
        record = trigger?.dataset.taskStepRecord ? JSON.parse(trigger.dataset.taskStepRecord) : null;
        taskUuid = trigger?.dataset.taskUuid || stepModal.dataset.taskUuid;
        taskTitle = trigger?.dataset.taskTitle || stepModal.dataset.taskTitle;
        reset();
    });
    stepModal.querySelector('[data-modal-reset]').addEventListener('click', reset);
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (form.dataset.saving === 'true' || taskActionBusy) return;
        const editing = record !== null;
        const body = new FormData(form);
        if (!editing) { body.delete('step_uuid'); body.delete('version'); }
        const context = taskRequestContext(body, form);
        const controls = [...form.querySelectorAll('input,button')].map(node => [node,node.disabled]);
        form.dataset.saving = 'true';
        taskActionBusy = true;
        controls.forEach(([node]) => { node.disabled = true; });
        try {
            const response = await apiFetch(taskEndpoint(editing ? 'editStep' : 'addStep'), { method:'POST', body });
            const data = await response.json();
            showModalMessages(form, feedback, data.message, data.result === true ? 'success' : (data.changed === false ? 'neutral' : 'error'), data.errors || {});
            if (data.result === true) {
                if (!await consumeTaskResponse(data, context)) await updateStepPanels(data);
                if (editing) {
                    record = data.stepRecord;
                    form.elements.namedItem('version').value = record.version;
                    form.elements.namedItem('title').value = record.title;
                } else { form.elements.namedItem('title').value = ''; }
            }
        } catch (_) { showModalMessages(form, feedback, stepModal.dataset.saveError, 'error'); }
        finally {
            controls.forEach(([node,disabled]) => { if (node.isConnected) node.disabled = disabled; });
            delete form.dataset.saving;
            taskActionBusy = false;
        }
    });
}

if (actions[action]) actions[action]();
initTaskForm();
initShowStepSort();
