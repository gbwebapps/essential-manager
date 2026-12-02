import { OwnerImageDraft } from './OwnerImageDraft.js';

/** Bozze del modulo Projects, con immagini conservate in memoria fino al salvataggio del proprietario. */
export class ProjectDraft extends OwnerImageDraft {
    constructor(options) { super({ ...options, module: 'projects' }); }
    projectName() { return this.ownerName(); }
}
