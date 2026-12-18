import { Controller } from '@hotwired/stimulus';

/*
 * Praxis-IT, Passwörter teilen (PracticeSecretController). Ende-zu-Ende: Verschlüsselt wird hier im Browser mit
 * AES-256-GCM. Der Schlüssel steht nur im Link hinter dem # – diesen Teil schickt der Browser nie an den Server.
 * Der Server bekommt nur Chiffrat und IV und löscht beides beim ersten Abholen.
 *
 * Anlegen:  data-controller="practice-secret" data-practice-secret-mode-value="create"
 * Abholen:  data-controller="practice-secret" data-practice-secret-mode-value="reveal"
 */
export default class extends Controller {
    static targets = ['label', 'secret', 'lifetime', 'result', 'link', 'error', 'output', 'value', 'button', 'intro'];
    static values = { mode: String, url: String, token: String };

    connect() {
        if (!window.crypto?.subtle) {
            this.fail('Dieser Browser kann hier nicht verschlüsseln (nur über https möglich).');
            if (this.hasButtonTarget) this.buttonTarget.disabled = true;
        }
        if ('reveal' === this.modeValue && !this.key()) {
            this.fail('Der Link ist unvollständig: Der Teil hinter dem # fehlt. Bitte den ganzen Link öffnen.');
            if (this.hasButtonTarget) this.buttonTarget.disabled = true;
        }
    }

    async create(event) {
        event.preventDefault();
        this.clearError();
        const plain = this.secretTarget.value;
        if ('' === plain.trim()) {
            this.fail('Erst das Passwort eintragen.');
            return;
        }
        this.buttonTarget.disabled = true;
        try {
            const key = crypto.getRandomValues(new Uint8Array(32));
            const iv = crypto.getRandomValues(new Uint8Array(12));
            const cryptoKey = await crypto.subtle.importKey('raw', key, 'AES-GCM', false, ['encrypt']);
            const cipher = await crypto.subtle.encrypt({ name: 'AES-GCM', iv }, cryptoKey, new TextEncoder().encode(plain));
            const response = await fetch(this.urlValue, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({
                    _token: this.tokenValue,
                    label: this.labelTarget.value,
                    lifetime: this.lifetimeTargets.find((input) => input.checked)?.value,
                    ciphertext: b64url(new Uint8Array(cipher)),
                    iv: b64url(iv),
                }),
            });
            const data = await response.json();
            if (!response.ok) {
                throw new Error(data.error || 'Speichern fehlgeschlagen.');
            }
            this.secretTarget.value = '';
            this.labelTarget.value = '';
            this.linkTarget.value = `${data.url}#${b64url(key)}`;
            this.resultTarget.hidden = false;
            this.linkTarget.select();
        } catch (error) {
            this.fail(error.message);
        } finally {
            this.buttonTarget.disabled = false;
        }
    }

    async reveal(event) {
        event.preventDefault();
        this.clearError();
        const key = this.key();
        this.buttonTarget.disabled = true;
        try {
            const response = await fetch(this.urlValue, { method: 'POST', headers: { 'X-CSRF-Token': this.tokenValue, Accept: 'application/json' } });
            const data = await response.json();
            if (!response.ok) {
                throw new Error(data.error || 'Abholen fehlgeschlagen.');
            }
            const cryptoKey = await crypto.subtle.importKey('raw', fromB64url(key), 'AES-GCM', false, ['decrypt']);
            const plain = await crypto.subtle.decrypt({ name: 'AES-GCM', iv: fromB64url(data.iv) }, cryptoKey, fromB64url(data.ciphertext));
            this.valueTarget.textContent = new TextDecoder().decode(plain);
            this.outputTarget.hidden = false;
            if (this.hasIntroTarget) this.introTarget.hidden = true;
            // Schlüssel aus Adresszeile und Verlauf nehmen
            history.replaceState(null, '', window.location.pathname);
        } catch (error) {
            this.fail(error instanceof DOMException ? 'Entschlüsseln fehlgeschlagen. Ist der Link vollständig?' : error.message);
            this.buttonTarget.disabled = false;
        }
    }

    async copy(event) {
        const source = event.params.source === 'link' ? this.linkTarget.value : this.valueTarget.textContent;
        await navigator.clipboard.writeText(source);
        const button = event.currentTarget;
        const before = button.textContent;
        button.textContent = 'Kopiert ✓';
        setTimeout(() => { button.textContent = before; }, 1500);
    }

    key() {
        return window.location.hash.slice(1);
    }

    fail(message) {
        if (!this.hasErrorTarget) return;
        this.errorTarget.textContent = message;
        this.errorTarget.hidden = false;
    }

    clearError() {
        if (this.hasErrorTarget) this.errorTarget.hidden = true;
    }
}

function b64url(bytes) {
    let binary = '';
    bytes.forEach((b) => { binary += String.fromCharCode(b); });
    return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
}

function fromB64url(text) {
    const base64 = text.replace(/-/g, '+').replace(/_/g, '/') + '==='.slice((text.length + 3) % 4);
    return Uint8Array.from(atob(base64), (c) => c.charCodeAt(0));
}
