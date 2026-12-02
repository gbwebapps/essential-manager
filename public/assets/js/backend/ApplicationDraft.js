import { OwnerImageDraft } from './OwnerImageDraft.js';

/** Bozze del modulo Applications, con immagini conservate in memoria fino al salvataggio del proprietario. */
export class ApplicationDraft extends OwnerImageDraft {
    constructor(options) { super({ ...options, module: 'applications' }); }
    applicationName() { return this.ownerName(); }
}
