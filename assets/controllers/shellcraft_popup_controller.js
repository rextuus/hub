import { Controller } from '@hotwired/stimulus';

/*
 * Shellcraft: Popup „Fremdwort des Tages“ (templates/tool/shellcraft/_word_popup.html.twig). Öffnet sich kurz nach
 * dem Laden als modaler Dialog; Esc, „Heute nicht“ und „Schließen“ machen ihn zu. Ob er heute kommt, entscheidet
 * der Server (WordService::takePopup) – der Browser merkt sich nichts.
 */
export default class extends Controller {
    connect() {
        this.timer = setTimeout(() => {
            if (this.element.isConnected && !this.element.open) {
                this.element.showModal();
                this.element.querySelector('[data-sc-focus]:not([readonly])')?.focus({ preventScroll: true });
            }
        }, 600);
    }

    disconnect() {
        clearTimeout(this.timer);
    }

    close() {
        this.element.close();
    }

    /** Klick auf den abgedunkelten Hintergrund schließt ebenfalls. */
    backdrop(event) {
        if (event.target === this.element) {
            this.element.close();
        }
    }
}
