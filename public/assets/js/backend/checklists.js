import { ScopedGeneralDataManager as GeneralDataManager } from './ScopedGeneralDataManager.js';
import { PanelFormState } from './PanelFormState.js';
import { updateNavigationCounts } from './ManagerFeedback.js';
import { initTaskSteps, refreshTaskSteps } from './TaskSteps.js';
import { urlbase, action, apiFetch, showAlert, smoothReplace, markUnsavedClean, initOffcanvasAutoClose, initRangeDatePicker } from './backend.js';
import { ListManager, AddManager, EditManager, DeleteManager, MetaDataManager } from './modules/Crud.js';

const actions = {
    showAll: function() {
        const listManager = new ListManager({
            controller: 'checklists',
            url: urlbase + 'backend/checklists/showAll',
            rootId: 'checklists-list',
            containerId: 'showAll-checklists-container',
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
            controller: 'checklists',
            urls: {
                softDelete: urlbase + 'backend/checklists/softDelete',
                restoreDelete: urlbase + 'backend/checklists/restoreDelete',
                hardDelete: urlbase + 'backend/checklists/hardDelete'
            },
            listManager: listManager
        }).init();

        initRangeDatePicker('#wrapper-checklists-created_at-from', '#wrapper-checklists-created_at-to');
        initRangeDatePicker('#wrapper-checklists-updated_at-from', '#wrapper-checklists-updated_at-to');
        initOffcanvasAutoClose('checklists-actionsOffcanvas');
    },

    add: function() {
        new AddManager({
            url: urlbase + 'backend/checklists/add',
            formSelector: '#checklists-add',
            resetSelector: '#add-reset',
            containerId: 'add-checklists-container'
        }, {

            onResetAfter: data => { initChecklistSteps(); updateNavigationCounts(data); },
            onAddAfter: updateNavigationCounts
        }).init();
    },

    edit: function() {
        new EditManager({
            url: urlbase + 'backend/checklists/edit',
            formSelector: '#checklists-edit',
            refreshSelector: '#edit-refresh',
            containerId: 'edit-checklists-container'
        }, {
            onRefreshAfter: () => { initChecklistSteps(); markUnsavedClean(document.querySelector('#checklists-edit')); }
        }).init();
        initPanels();
    },

    show: function() {
        initPanels();
    }
};

function initPanels() {
    let snapshot=null;
    new GeneralDataManager({url:urlbase+'backend/checklists/getGeneralData',formSelector:'#getGeneralData',acceptResponse:()=>action!=='edit'||snapshot===panelState?.snapshot('general')}, {
        onGeneralDataBefore: async()=>{ if (EditManager.instances.get('#checklists-edit')?.isSubmitting) return false; if (action==='edit') { if (!await panelState.confirm('general')) return false; snapshot=panelState.snapshot('general'); } },
        onGeneralDataAfter: ()=>panelState?.rebase('general')
    }).init();
    new MetaDataManager({ url: urlbase + 'backend/checklists/getMetaData', formSelector: '#getMetaData' }).init();
}


let panelState=null;
function initChecklistSteps() {
    const form = document.querySelector('#checklists-add, #checklists-edit');
    if (form) initTaskSteps(form);
    if (panelState?.form !== form) {
        panelState?.destroy();
        panelState=form?.id==='checklists-edit'?new PanelFormState(form,{general:'#generalData',steps:'[data-checklist-steps-panel]'}):null;
    }
}

/** Reload dei soli passi, senza ricreare il form o alterare nome e descrizione. */
document.addEventListener('click',async event=>{
    const button=event.target.closest('[data-checklist-steps-reload]');
    const panel=button?.closest('[data-checklist-steps-panel]');
    if (!panel || button.disabled || panel.dataset.loading==='true' || EditManager.instances.get('#checklists-edit')?.isSubmitting) return;
    const editing=panel.dataset.context==='edit';
    panel.dataset.loading='true';
    try {
        if (editing && !await panelState.confirm('steps')) return;
        const snapshot=editing?panelState.snapshot('steps'):null;
        const uuid=document.getElementById('uuid')?.value || document.querySelector('#getGeneralData [name=uuid]')?.value;
        const body=new FormData();body.set('uuid',uuid);body.set('context',editing?'edit':'show');
        const response=await apiFetch(urlbase+'backend/checklists/getSteps',{method:'POST',body,loader:button});const data=await response.json();
        if (data.result!==true) { showAlert('danger',data.message);return; }
        if (!panel.isConnected || (editing && snapshot!==panelState.snapshot('steps'))) return;
        const holder=document.createElement('template');holder.innerHTML=data.output;
        const next=holder.content.querySelector('[data-checklist-steps-panel]');
        if (!next) throw new Error('Invalid checklist steps response');
        await smoothReplace(panel,next.innerHTML);
        if (editing) { refreshTaskSteps(panel); panelState.rebase('steps'); }
    } catch (_) { showAlert('danger',document.getElementById('js-i18n-errors')?.dataset.errRequest || ''); }
    finally { delete panel.dataset.loading; }
});

initChecklistSteps();
if (actions[action]) actions[action]();
