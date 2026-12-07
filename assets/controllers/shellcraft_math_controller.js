import { Controller } from '@hotwired/stimulus';

/*
 * Shellcraft: zeichnet Formeln (.sc-math mit data-tex, erzeugt von Content/Markdown.php) mit KaTeX. Beobachtet den
 * ganzen Bereich, weil der Player (Live Component) nach jeder Aktion neu zeichnet und die Platzhalter zurückbringt
 * (das Morphen entfernt dabei auch data-rendered). KaTeX und sein CSS werden erst geladen, wenn eine Formel auftaucht.
 */
let katexPromise = null;

export default class extends Controller {
    static values = { css: String };

    connect() {
        this.render();
        this.observer = new MutationObserver(() => this.render());
        this.observer.observe(this.element, { childList: true, subtree: true });
    }

    disconnect() {
        this.observer?.disconnect();
    }

    async render() {
        const pending = [...this.element.querySelectorAll('.sc-math[data-tex]')].filter((el) => el.dataset.rendered !== el.dataset.tex);
        if (!pending.length) {
            return;
        }
        const katex = await this.load();
        pending.forEach((el) => {
            try {
                katex.render(el.dataset.tex, el, {
                    displayMode: el.classList.contains('sc-math--block'),
                    throwOnError: false,
                    strict: 'ignore',
                    macros: { '\\R': '\\mathbb{R}', '\\N': '\\mathbb{N}', '\\Z': '\\mathbb{Z}', '\\Q': '\\mathbb{Q}' },
                });
            } catch {
                // bleibt als TeX-Text stehen
            }
            el.dataset.rendered = el.dataset.tex;
        });
    }

    load() {
        if (!katexPromise) {
            if (this.cssValue && !document.querySelector('link[data-katex]')) {
                const link = Object.assign(document.createElement('link'), { rel: 'stylesheet', href: this.cssValue });
                link.dataset.katex = '';
                document.head.append(link);
            }
            katexPromise = import('katex').then((module) => module.default);
        }

        return katexPromise;
    }
}
