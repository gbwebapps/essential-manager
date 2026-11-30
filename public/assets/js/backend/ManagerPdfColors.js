import './backend.js';
import { ExportPdfManager } from './modules/ExportPdf.js';

/**
 * Normalizza esclusivamente il documento clonato da html2canvas, inclusi gli pseudo-elementi
 * materializzati dalla libreria e lo sfondo di html/body. La pagina reale resta intatta.
 * @param {Document} documentClone Documento temporaneo del renderer PDF.
 * @returns {void}
 */
function normalizeColors(documentClone) {
    const view = documentClone.defaultView;
    const canvas = documentClone.createElement('canvas');
    canvas.width = canvas.height = 1;
    const context = canvas.getContext('2d');
    if (!view || !context) throw new Error('PDF color conversion unavailable.');
    const cache = new Map();
    const toRgb = value => {
        if (!cache.has(value)) {
            context.clearRect(0, 0, 1, 1);
            context.fillStyle = value;
            context.fillRect(0, 0, 1, 1);
            const rgba = context.getImageData(0, 0, 1, 1).data;
            cache.set(value, `rgba(${rgba[0]},${rgba[1]},${rgba[2]},${rgba[3] / 255})`);
        }
        return cache.get(value);
    };
    const convert = value => {
        const functions = /(?:color-mix|color|oklab|oklch|lab|lch)\(/gi;
        let result = '', offset = 0, match;
        while ((match = functions.exec(value))) {
            let depth = 1, end = functions.lastIndex;
            while (end < value.length && depth) {
                if (value[end] === '(') depth++;
                if (value[end] === ')') depth--;
                end++;
            }
            if (depth) break;
            result += value.slice(offset, match.index) + toRgb(value.slice(match.index, end));
            offset = end; functions.lastIndex = end;
        }
        return result + value.slice(offset);
    };
    // Impedisce che una transizione CSS reintroduca colori interpolati dopo la conversione.
    const freeze = documentClone.createElement('style');
    freeze.textContent = '*,*::before,*::after { transition: none !important; animation: none !important; }';
    documentClone.head.append(freeze);
    for (const element of documentClone.querySelectorAll('*')) {
        const computed = view.getComputedStyle(element);
        for (const property of computed) {
            if (property.startsWith('--') || (!property.includes('color') && !['background-image', 'box-shadow', 'text-shadow', 'filter', 'fill', 'stroke'].includes(property))) continue;
            const value = computed.getPropertyValue(property);
            if (/(?:color-mix|color|oklab|oklch|lab|lch)\(/i.test(value)) element.style.setProperty(property, convert(value), 'important');
        }
    }
}

const manager = ExportPdfManager.instance;
if (manager && document.getElementById(manager.config.wrapperId)) {
    const generate = manager.generatePdf.bind(manager);
    let preparing = false;
    /** Mantiene il componente nativo e aggiunge soltanto il suo hook html2canvas.onclone. */
    manager.generatePdf = async () => {
        if (preparing || manager.isGenerating || manager.destroyed) return;
        const factory = window.html2pdf;
        if (typeof factory !== 'function') return generate();
        let worker;
        preparing = true;
        const capture = function (...args) {
            // Il factory globale viene ripristinato subito: la personalizzazione appartiene a questo worker.
            if (window.html2pdf === capture) window.html2pdf = factory;
            worker = factory.apply(this, args);
            const configure = worker.set;
            worker.set = function (options) {
                this.set = configure;
                const previous = options.html2canvas?.onclone;
                return configure.call(this, {
                    ...options,
                    html2canvas: {
                        ...options.html2canvas,
                        onclone: async (clone, element) => {
                            if (typeof previous === 'function') await previous(clone, element);
                            normalizeColors(clone);
                        }
                    }
                });
            };
            return worker;
        };
        window.html2pdf = capture;
        try { await generate(); }
        finally {
            if (window.html2pdf === capture) window.html2pdf = factory;
            worker?.prop?.overlay?.remove();
            preparing = false;
        }
    };
}
