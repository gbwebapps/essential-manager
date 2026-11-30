import { OwnerDraft } from './OwnerDraft.js';

/** Bozze dei task e delle note: conserva le rotte e il contesto del modulo Applications. */
export class ApplicationDraft extends OwnerDraft {
    constructor(options) { super({ ...options, module: 'applications' }); }
    applicationName() { return this.ownerName(); }
}
