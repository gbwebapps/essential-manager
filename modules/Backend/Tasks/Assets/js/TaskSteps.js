import { StepSorter } from './StepSorter.js';
import { initChecklistPicker } from './ChecklistPicker.js';

function focusStep(input) {
    if ( ! input) return;
    input.focus({ preventScroll: true });
    const rect = input.getBoundingClientRect();
    if (rect.top < 0 || rect.bottom > window.innerHeight) {
        input.scrollIntoView({ block: 'nearest', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' });
    }
}

function updateStepRows(editor) {
    const rows = [...editor.querySelectorAll('[data-task-step-list] > [data-task-step-row]')];
    rows.forEach((row, index) => {
        const input = row.querySelector('[data-step-title]');
        const id = `${editor.dataset.fieldPrefix}-step-${row.dataset.stepKey}`;
        input.id = id;
        input.name = `steps[${index}][title]`;
        row.querySelector('[data-step-uuid]').name = `steps[${index}][uuid]`;
        row.querySelector('[data-step-number]').textContent = String(index + 1);
        const errorBox=row.querySelector('[data-work-field-error]');
        errorBox.dataset.workFieldError = `steps.${index}.title`;
        if(editor.dataset.standalone==='true'){const otherClasses=[...errorBox.classList].filter(name=>!name.startsWith('error_step_'));errorBox.className=`error_step_${index}_title ${otherClasses.join(' ')}`;}
        row.querySelector('[data-step-drag-handle]').disabled = editor.dataset.busy === 'true' || rows.length < 2;
        const label = row.querySelector('[data-step-label]');
        label.htmlFor = id;
        label.textContent = `${editor.dataset.stepLabel} ${index + 1}`;
        row.querySelector('[data-task-step-remove]').disabled = editor.dataset.busy === 'true' || (editor.dataset.optionalSteps !== 'true' && rows.length === 1);
    });
    editor.querySelector('[data-task-step-add]').disabled = editor.dataset.busy === 'true';
    editor.dispatchEvent(new CustomEvent('tasksteps:change', { bubbles: true }));
}

function createStepRow(editor, step = {}) {
    const row = editor.querySelector('[data-task-step-template]').content.firstElementChild.cloneNode(true);
    row.dataset.stepKey = editor.dataset.nextStepKey || '0';
    editor.dataset.nextStepKey = String(Number(row.dataset.stepKey) + 1);
    row.querySelector('[data-step-title]').value = step.title || '';
    row.querySelector('[data-step-uuid]').value = step.uuid || '';
    return row;
}

export function fillTaskSteps(editor, steps) {
    if ( ! editor) return;
    editorSorters.get(editor)?.finish(false);
    editor.dataset.checklistRevision = String(Number(editor.dataset.checklistRevision || 0) + 1);
    editor.dataset.nextStepKey = '0';
    delete editor.dataset.busy;
    const items = Array.isArray(steps) && steps.length ? steps : (editor.dataset.optionalSteps === 'true' ? [] : [{}]);
    editor.querySelector('[data-task-step-list]').replaceChildren(...items.map(step => createStepRow(editor, step)));
    updateStepRows(editor);
}

/**
 * Anima una modifica locale includendo lo spazio tra le righe.
 * @param {HTMLElement} list Contenitore del quale animare altezza e righe.
 * @param {Function} change Mutazione sincrona da applicare.
 * @param {HTMLElement|null} removingRow Riga da sfumare prima della rimozione.
 * @param {object} options Selettore delle righe annidate e segnale opzionale di annullamento.
 * @returns {Promise<void>} Si risolve dopo la transizione o il suo annullamento.
 */
export async function animateTaskListChange(list, change, removingRow = null, { rowSelector = null, signal = null } = {}) {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        change();
        return;
    }

    const rows = () => rowSelector ? [...list.querySelectorAll(rowSelector)] : [...list.children];
    const before = new Map(rows().map(row => [row, row.getBoundingClientRect().top]));
    const previousHeight = list.getBoundingClientRect().height;
    const previousStyle = { height: list.style.height, overflow: list.style.overflow };
    const animations = [];
    const cancel = () => animations.forEach(animation => animation.cancel());
    signal?.addEventListener('abort', cancel, { once: true });
    try {
        if (removingRow) {
            const fade = removingRow.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 100, easing: 'ease-out', fill: 'forwards' });
            animations.push(fade);
            await fade.finished;
        }
        if (signal?.aborted) return;
        change();
        const nextHeight = list.getBoundingClientRect().height;
        list.style.height = `${previousHeight}px`;
        list.style.overflow = 'hidden';
        const timing = { duration: 240, easing: 'cubic-bezier(.4, 0, .2, 1)', fill: 'both' };
        animations.push(list.animate([{ height: `${previousHeight}px` }, { height: `${nextHeight}px` }], timing));
        for (const row of rows()) {
            if (before.has(row)) {
                const offset = before.get(row) - row.getBoundingClientRect().top;
                if (offset !== 0) animations.push(row.animate([{ transform: `translateY(${offset}px)` }, { transform: 'translateY(0)' }], timing));
            } else {
                animations.push(row.animate([{ opacity: 0 }, { opacity: 1 }], timing));
            }
        }
        await Promise.all(animations.map(animation => animation.finished));
    } catch (error) {
        if (!signal?.aborted) throw error;
    } finally {
        signal?.removeEventListener('abort', cancel);
        animations.forEach(animation => animation.cancel());
        list.style.height = previousStyle.height;
        list.style.overflow = previousStyle.overflow;
    }
}

/** Reindicizza i passi riletti dal server senza duplicare listener o ricreare l'editor. */
export function refreshTaskSteps(editor) {
    [...editor.querySelectorAll('[data-task-step-list] > [data-task-step-row]')].forEach((row, index) => { row.dataset.stepKey = String(index); });
    editor.dataset.nextStepKey = String(editor.querySelectorAll('[data-task-step-list] > [data-task-step-row]').length);
    updateStepRows(editor);
    initStepSort(editor);
}

const editorSorters = new WeakMap();

/** Collega il riordino locale; sostituisce solo l'istanza del pannello effettivamente ricaricato. */
function initStepSort(editor) {
    const list = editor.querySelector('[data-task-step-list]');
    if (editorSorters.get(editor)?.list === list) return;
    destroyTaskStepSort(editor);
    editorSorters.set(editor, new StepSorter(list, {
        rowSelector: '[data-task-step-row]',
        isBlocked: () => editor.dataset.busy === 'true' || (editor.closest('form')?.dataset.saving === 'true' || editor.closest('form')?.dataset.notesAnimating === 'true'),
        onCommit: () => {
            updateStepRows(editor);
            editor.dispatchEvent(new Event('input', { bubbles: true }));
            return true;
        }
    }));
}

/** Annulla un trascinamento pendente quando il form viene sostituito o il modale viene chiuso. */
export function destroyTaskStepSort(editor) {
    editorSorters.get(editor)?.destroy();
    editorSorters.delete(editor);
}

export function initTaskSteps(form) {
    const editor = form.querySelector('[data-task-steps]');
    if (!editor) return;
    if (editor.dataset.bound === 'true') { initStepSort(editor); return; }
    editor.dataset.bound = 'true';
    initChecklistPicker(editor, steps => appendTaskSteps(editor, steps));
    refreshTaskSteps(editor);
    editor.addEventListener('click', async event => {
        const add = event.target.closest('[data-task-step-add]');
        const remove = event.target.closest('[data-task-step-remove]');
        if (( ! add && ! remove) || editor.dataset.busy === 'true' || form.dataset.notesAnimating === 'true') return;
        const list = editor.querySelector('[data-task-step-list]');
        if (remove && list.children.length <= 1 && editor.dataset.optionalSteps !== 'true') return;
        editor.dataset.busy = 'true';
        updateStepRows(editor);
        try {
            if (add) {
                const row = createStepRow(editor);
                await animateTaskListChange(list, () => {
                    list.append(row);
                    updateStepRows(editor);
                });
                focusStep(row.querySelector('[data-step-title]'));
            } else {
                const row = remove.closest('[data-task-step-row]');
                const next = row.nextElementSibling || row.previousElementSibling;
                await animateTaskListChange(list, () => {
                    row.remove();
                    updateStepRows(editor);
                }, row);
                focusStep(next?.querySelector('[data-step-title]'));
            }
        } finally {
            delete editor.dataset.busy;
            updateStepRows(editor);
        }
    });
}


/**
 * Accoda copie dei titoli senza rimuovere passi compilati, UUID o note esistenti.
 * @param {HTMLElement} editor Editor inizializzato, anche nei modali.
 * @param {Array<{title:string}>} steps Copie restituite dal backend.
 * @returns {Promise<boolean>} False se il limite o una transizione impediscono l'applicazione.
 */
async function appendTaskSteps(editor, steps) {
    if (editor.closest('form')?.dataset.notesAnimating === 'true' || editor.dataset.busy === 'true' || !Array.isArray(steps) || !steps.length) return false;
    const list = editor.querySelector('[data-task-step-list]');
    const first = list.children.length === 1 ? list.firstElementChild : null;
    const placeholder = first && !first.querySelector('[data-step-title]').value.trim() && !first.querySelector('[data-step-uuid]').value && !first.querySelector('[data-modal-note-row]');
    if (list.children.length - (placeholder ? 1 : 0) + steps.length > 100) return false;
    editor.dataset.busy = 'true'; updateStepRows(editor);
    try {
        await animateTaskListChange(list, () => {
            if (placeholder) first.remove();
            steps.forEach(step => list.append(createStepRow(editor, { title: step.title })));
            updateStepRows(editor);
        });
        editor.dispatchEvent(new Event('input', { bubbles: true }));
        return true;
    } finally { delete editor.dataset.busy; updateStepRows(editor); }
}
