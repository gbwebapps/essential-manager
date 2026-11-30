import { OwnerDraft } from './OwnerDraft.js';

/** Bozze dei task e delle note: conserva le rotte e il contesto del modulo Projects. */
export class ProjectDraft extends OwnerDraft {
    constructor(options) { super({ ...options, module: 'projects' }); }
    projectName() { return this.ownerName(); }
}
