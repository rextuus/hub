import { Controller } from '@hotwired/stimulus';
import { getComponent } from '@symfony/ux-live-component';

/*
 * Shellcraft-Player (Live Component): nach jedem Neuzeichnen das Eingabefeld fokussieren, im Übungsterminal ans
 * Ende scrollen und mit ↑/↓ durch frühere Eingaben blättern.
 */
export default class extends Controller {
    static targets = ['terminal'];
    static values = { history: Array };

    async connect() {
        this.position = null;
        this.focusInput();
        this.component = await getComponent(this.element);
        this.component.on('render:finished', () => {
            this.position = null;
            this.focusInput();
            if (this.hasTerminalTarget) {
                const body = this.terminalTarget.querySelector('.sc-term__body');
                body.scrollTop = body.scrollHeight;
            }
        });
    }

    focusInput() {
        const input = this.element.querySelector('[data-sc-focus]:not([readonly])');
        if (input && document.activeElement !== input && !document.activeElement?.closest('.sc-feedback')) {
            input.focus({ preventScroll: true });
            if (input.tagName === 'INPUT') {
                input.setSelectionRange(input.value.length, input.value.length);
            }
        }
    }

    /** Sonderzeichen-Leiste (Handy): Zeichen an der Cursorposition einfügen, Fokus bleibt im Eingabefeld. */
    insert({ params: { char } }) {
        const input = this.element.querySelector('input[data-sc-focus]:not([readonly])');
        if (!input) {
            return;
        }
        const start = input.selectionStart ?? input.value.length;
        const end = input.selectionEnd ?? start;
        input.value = input.value.slice(0, start) + char + input.value.slice(end);
        input.focus({ preventScroll: true });
        input.setSelectionRange(start + char.length, start + char.length);
        input.dispatchEvent(new Event('input', { bubbles: true }));
    }

    /** write: Enter prüft, Umschalt+Enter macht eine neue Zeile. */
    submitOnEnter(event) {
        if (event.key !== 'Enter' || event.shiftKey || event.isComposing) {
            return;
        }
        event.preventDefault();
        event.target.dispatchEvent(new Event('input', { bubbles: true }));
        event.target.form?.requestSubmit();
    }

    history(event) {
        if (event.key !== 'ArrowUp' && event.key !== 'ArrowDown') {
            return;
        }
        const entries = this.historyValue;
        if (!entries.length) {
            return;
        }
        event.preventDefault();
        if (this.position === null) {
            this.position = entries.length;
        }
        this.position += event.key === 'ArrowUp' ? -1 : 1;
        this.position = Math.max(0, Math.min(entries.length, this.position));
        const value = this.position === entries.length ? '' : entries[this.position];
        event.target.value = value;
        event.target.dispatchEvent(new Event('input', { bubbles: true }));
    }
}
