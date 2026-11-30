/**
 * Riordina righe esistenti dalla sola maniglia, con puntatore oppure tastiera.
 * La conferma riceve l'ordine finale; false o errore ripristinano l'ordine iniziale.
 * Non salva dati: il chiamante decide tra bozza locale e transazione remota.
 */
export class StepSorter {
    constructor(list, { rowSelector, isBlocked = () => false, onCommit }) {
        this.list = list;
        this.rowSelector = rowSelector;
        this.isBlocked = isBlocked;
        this.onCommit = onCommit;
        this.events = new AbortController();
        this.animations = new Map();
        this.status = document.createElement('span');
        this.status.className = 'visually-hidden';
        this.status.setAttribute('role', 'status');
        list.before(this.status);
        const signal = this.events.signal;
        list.addEventListener('pointerdown', event => this.pointerDown(event), { signal });
        list.addEventListener('keydown', event => this.keyDown(event), { signal });
        list.addEventListener('focusout', event => {
            if (!this.moving && this.drag?.keyboard && event.target === this.drag.handle) this.finish(false);
        }, { signal });
    }

    rows() { return [...this.list.children].filter(row => row.matches(this.rowSelector)); }

    /** Blocca nuove interazioni durante salvataggi e transizioni esterne. */
    available(handle) {
        return handle && !handle.disabled && !this.saving && !this.isBlocked() && this.rows().length > 1;
    }

    begin(handle, keyboard) {
        const row = handle.closest(this.rowSelector);
        if (!row || row.parentElement !== this.list || !this.available(handle)) return false;
        this.drag = { row, handle, keyboard, order: this.rows() };
        handle.setAttribute('aria-pressed', 'true');
        row.classList.add('task-step-sorting');
        return true;
    }

    pointerDown(event) {
        const handle = event.target.closest('[data-step-drag-handle]');
        if (event.button !== 0 || event.isPrimary === false || this.drag || !this.available(handle)) return;
        event.preventDefault();
        const start = { x: event.clientX, y: event.clientY, pointer: event.pointerId };
        const capture = this.pointerEvents = new AbortController();
        handle.setPointerCapture(event.pointerId);
        window.addEventListener('pointermove', move => {
            if (move.pointerId !== start.pointer) return;
            if (!this.drag) {
                if (Math.hypot(move.clientX - start.x, move.clientY - start.y) < 5) return;
                if (!this.begin(handle, false)) { this.stopPointer(); return; }
                const bounds = this.drag.row.getBoundingClientRect();
                this.drag.offset = start.y - bounds.top;
                this.drag.ghost = this.drag.row.cloneNode(true);
                const ghost = this.drag.ghost;
                ghost.classList.add('task-step-sort-ghost');
                ghost.removeAttribute('data-task-step-row'); ghost.removeAttribute('data-work-step'); ghost.removeAttribute('data-owner-step');
                ghost.classList.remove('task-step-sorting');
                ghost.setAttribute('aria-hidden', 'true');
                ghost.inert = true;
                ghost.querySelectorAll('[id],[name],[form]').forEach(node => {
                    node.removeAttribute('id'); node.removeAttribute('name'); node.removeAttribute('form');
                });
                Object.assign(ghost.style, { left: `${bounds.left}px`, width: `${bounds.width}px`, top: '0' });
                // Conserva gli stili del contenitore e non introduce campi nel form originale.
                this.list.append(ghost);
                this.drag.row.classList.add('task-step-sort-placeholder');
                this.drag.scroll = this.scrollContainer();
                this.tick();
            }
            this.drag.y = move.clientY;
            move.preventDefault();
        }, { signal: capture.signal, passive: false });
        window.addEventListener('pointerup', up => {
            if (up.pointerId === start.pointer) this.finish(true);
        }, { signal: capture.signal });
        window.addEventListener('pointercancel', cancel => {
            if (cancel.pointerId === start.pointer) this.finish(false);
        }, { signal: capture.signal });
        window.addEventListener('blur', () => this.finish(false), { signal: capture.signal });
        window.addEventListener('keydown', key => {
            if (key.key === 'Escape') { key.preventDefault(); this.finish(false); }
        }, { signal: capture.signal });
        this.pointerHandle = handle;
        this.pointerId = event.pointerId;
    }

    /** Scorre anche il corpo del modale mentre si trascina vicino ai bordi. */
    scrollContainer() {
        for (let node = this.list.parentElement; node; node = node.parentElement) {
            if (/(auto|scroll)/.test(getComputedStyle(node).overflowY) && node.scrollHeight > node.clientHeight) return node;
        }
        return null;
    }

    tick() {
        if (!this.drag || this.drag.keyboard) return;
        const { y, offset, ghost, scroll } = this.drag;
        if (Number.isFinite(y)) {
            ghost.style.transform = `translateY(${y - offset}px)`;
            const bounds = scroll?.getBoundingClientRect() || { top: 0, bottom: window.innerHeight };
            const top = Math.max(0, bounds.top), bottom = Math.min(window.innerHeight, bounds.bottom);
            const speed = y < top + 40 ? -12 : (y > bottom - 40 ? 12 : 0);
            if (speed) { if (scroll) scroll.scrollTop += speed; else window.scrollBy(0, speed); }
            const peers = this.rows().filter(row => row !== this.drag.row);
            const next = peers.find(row => { const rect = row.getBoundingClientRect(); return y < rect.top + rect.height / 2; });
            this.moveBefore(next || null);
        }
        this.frame = requestAnimationFrame(() => this.tick());
    }

    /** Muove i nodi reali senza ricostruire input, note o listener; anima soltanto le altre righe. */
    moveBefore(next) {
        const { row, ghost } = this.drag;
        const reference = next || ghost || null;
        if (row === reference || row.nextElementSibling === reference) return;
        const before = new Map(this.rows().map(node => [node, node.getBoundingClientRect().top]));
        this.animations.forEach(animation => animation.cancel()); this.animations.clear();
        this.moving = true;
        this.list.insertBefore(row, reference);
        if (this.drag.keyboard) this.drag.handle.focus({ preventScroll: true });
        this.moving = false;
        this.animateRows(before, this.drag.keyboard ? null : row);
        this.status.textContent = `${this.drag.handle.getAttribute('aria-label')}: ${this.rows().indexOf(row) + 1} / ${this.rows().length}`;
    }

    /** Riprende dalle posizioni visibili anche dopo una risposta negativa del server. */
    animateRows(before, except = null) {
        if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
            this.rows().filter(node => node !== except).forEach(node => {
                const offset = before.get(node) - node.getBoundingClientRect().top;
                if (!offset) return;
                const animation = node.animate([{ transform: `translateY(${offset}px)` }, { transform: 'none' }], { duration: 180, easing: 'ease-in-out' });
                this.animations.set(node, animation);
                animation.finished.catch(() => {}).finally(() => { if (this.animations.get(node) === animation) this.animations.delete(node); });
            });
        }
    }

    keyDown(event) {
        const handle = event.target.closest('[data-step-drag-handle]');
        if (!handle) return;
        if (!this.drag) {
            if (![' ', 'Enter'].includes(event.key) || !this.available(handle)) return;
            event.preventDefault(); this.begin(handle, true); return;
        }
        if (!this.drag.keyboard || handle !== this.drag.handle) return;
        if ([' ', 'Enter', 'Escape'].includes(event.key)) {
            event.preventDefault(); this.finish(event.key !== 'Escape'); return;
        }
        if (!['ArrowUp', 'ArrowDown', 'Home', 'End'].includes(event.key)) return;
        event.preventDefault();
        const rows = this.rows(), index = rows.indexOf(this.drag.row);
        const target = event.key === 'Home' ? 0 : event.key === 'End' ? rows.length - 1 : index + (event.key === 'ArrowUp' ? -1 : 1);
        if (target < 0 || target >= rows.length || target === index) return;
        this.moveBefore(target < index ? rows[target] : rows[target + 1] || null);
        handle.focus({ preventScroll: true });
    }

    stopPointer() {
        cancelAnimationFrame(this.frame);
        this.pointerEvents?.abort(); this.pointerEvents = null;
        if (this.pointerHandle?.hasPointerCapture(this.pointerId)) this.pointerHandle.releasePointerCapture(this.pointerId);
        this.pointerHandle = null;
    }

    /** Conferma una sola volta; il ripristino usa gli stessi nodi e non perde bozze delle note. */
    async finish(commit) {
        this.stopPointer();
        const drag = this.drag;
        if (!drag) return;
        this.drag = null;
        drag.ghost?.remove();
        drag.row.classList.remove('task-step-sort-placeholder', 'task-step-sorting');
        drag.handle.setAttribute('aria-pressed', 'false');
        const after = this.rows();
        const changed = after.some((row, index) => row !== drag.order[index]);
        let accepted = !commit || !changed;
        if (commit && changed) {
            this.saving = true; this.list.setAttribute('aria-busy', 'true');
            try { accepted = (await this.onCommit(after, drag.order)) !== false; }
            catch (_) { accepted = false; }
            finally { this.saving = false; this.list.removeAttribute('aria-busy'); }
        }
        if ((!commit || !accepted) && this.list.isConnected) {
            const before = new Map(this.rows().map(row => [row, row.getBoundingClientRect().top]));
            this.animations.forEach(animation => animation.cancel()); this.animations.clear();
            this.list.append(...drag.order);
            this.animateRows(before);
        }
        if (drag.keyboard && drag.handle.isConnected) drag.handle.focus({ preventScroll: true });
    }

    destroy() {
        this.finish(false);
        this.events.abort();
        this.animations.forEach(animation => animation.cancel()); this.animations.clear();
        this.status.remove();
    }
}
