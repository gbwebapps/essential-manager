import { askConfirm, langDefinitions, markUnsavedClean, setUnsavedExternalState } from './backend.js';

/** Baseline indipendenti dei pannelli: un reload non rende pulite le bozze degli altri. */
export class PanelFormState {
    constructor(form, regions, externalChanges = () => false) {
        Object.assign(this, {form, regions, externalChanges});
        this.baselines = new Map(Object.keys(regions).map(key => [key, this.snapshot(key)]));
        this.events = new AbortController();
        for (const event of ['input', 'change', 'tasksteps:change']) form.addEventListener(event, () => this.sync(), {signal:this.events.signal});
        this.sync();
    }

    snapshot(key) {
        const panel = this.form.querySelector(this.regions[key]);
        return JSON.stringify([...panel?.querySelectorAll('input[name], textarea[name], select[name]') || []]
            .filter(field => field.form === this.form && field.type !== 'file' && !['button','submit','reset'].includes(field.type))
            .map(field => [field.name, field.tagName === 'SELECT' ? [...field.selectedOptions].map(option => option.value)
                : ['checkbox','radio'].includes(field.type) ? [field.checked, field.value] : field.value]));
    }

    hasChanges(key = null) {
        return (key ? [key] : Object.keys(this.regions)).some(name => this.snapshot(name) !== this.baselines.get(name));
    }

    async confirm(key) { return !this.hasChanges(key) || askConfirm(langDefinitions?.dataset.unsavedChanges || ''); }
    rebase(key) { this.baselines.set(key, this.snapshot(key)); this.sync(); }
    sync() {
        if (!this.form.isConnected) return;
        const dirty = this.hasChanges() || this.externalChanges();
        markUnsavedClean(this.form);
        setUnsavedExternalState(this.form, dirty);
    }
    destroy() { this.events.abort(); }
}
