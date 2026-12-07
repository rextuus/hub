import { Controller } from '@hotwired/stimulus';

/*
 * Shellcraft: Tastenkürzel für die ganze Seite. Knöpfe und Links melden sich mit data-sc-key an
 * (enter, esc, h, 1–9, a–f); „?“ öffnet die Hilfe. In Eingabefeldern greifen nur Enter (über das Formular) und Esc.
 */
export default class extends Controller {
    static targets = ['help'];

    connect() {
        this.onKey = this.onKey.bind(this);
        window.addEventListener('keydown', this.onKey);
    }

    disconnect() {
        window.removeEventListener('keydown', this.onKey);
    }

    onKey(event) {
        if (event.defaultPrevented || event.altKey || event.metaKey || event.isComposing) {
            return;
        }
        const typing = event.target.closest('input, textarea, select, [contenteditable]');
        const dialogOpen = this.hasHelpTarget && this.helpTarget.open;

        if (event.key === 'Escape') {
            if (dialogOpen) {
                return;
            }
            if (typing) {
                event.target.blur();
                return;
            }
            this.press('esc', event);
            return;
        }
        if (typing || dialogOpen || event.ctrlKey) {
            return;
        }
        if (event.key === '?') {
            event.preventDefault();
            this.helpTarget?.showModal();
            return;
        }
        if (event.key === 'Enter') {
            // Auf einem fokussierten Knopf/Link macht Enter ohnehin dessen Aktion
            if (event.target.closest('button, a')) {
                return;
            }
            this.press('enter', event);
            return;
        }
        if (/^[1-9a-fh]$/.test(event.key)) {
            this.press(event.key, event);
        }
    }

    press(key, event) {
        const element = [...this.element.querySelectorAll(`[data-sc-key="${key}"]`)]
            .find((el) => !el.disabled && el.offsetParent !== null);
        if (element) {
            event.preventDefault();
            element.click();
        }
    }
}
