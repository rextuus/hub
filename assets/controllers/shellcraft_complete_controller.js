import { Controller } from '@hotwired/stimulus';

/*
 * Shellcraft: Tab-Vervollständigung wie in Bash, ganz im Browser (docs/shellcraft/concept.md → „Das simulierte
 * Terminal“). Erstes Wort: Befehlsnamen. Weitere Wörter: die Namen, die der Server mitgibt (words) – nie aus der
 * Lösung. Eindeutig → ergänzen (mit Leerzeichen bzw. ohne nach „/“), mehrdeutig → bis zum gemeinsamen Anfang,
 * zweites Tab → Kandidaten anzeigen. Die Tab-Taste der Handy-Leiste schickt ein Tab an das Eingabefeld.
 */
const COMMANDS = [
    'apt', 'awk', 'cat', 'cd', 'chmod', 'chown', 'clear', 'cp', 'curl', 'cut', 'dig', 'docker', 'du', 'df', 'echo',
    'export', 'find', 'free', 'git', 'grep', 'head', 'help', 'history', 'htop', 'ip', 'journalctl', 'jq', 'kill',
    'less', 'ln', 'ls', 'make', 'man', 'mkdir', 'mv', 'nano', 'ping', 'ps', 'pwd', 'rm', 'rmdir', 'rsync', 'scp',
    'sed', 'sort', 'ss', 'ssh', 'ssh-keygen', 'sudo', 'systemctl', 'tail', 'tar', 'tee', 'top', 'touch',
    'traceroute', 'uniq', 'vim', 'wc', 'wg', 'which', 'xargs',
];
const OPERATORS = ['|', '||', '&&', ';', '&', 'sudo'];

export default class extends Controller {
    static targets = ['input', 'list'];
    static values = { words: Array };

    connect() {
        this.lastTab = null;
    }

    key(event) {
        if (event.key !== 'Tab' || event.shiftKey || event.ctrlKey || event.altKey) {
            if (event.key !== 'Tab') {
                this.lastTab = null;
            }
            return;
        }
        const input = this.inputTarget;
        if (input.readOnly) {
            return;
        }
        event.preventDefault();
        const caret = input.selectionStart ?? input.value.length;
        const before = input.value.slice(0, caret);
        const start = before.search(/\S*$/);
        const word = before.slice(start);
        const previous = before.slice(0, start).trim().split(/\s+/).filter(Boolean);
        const commandPosition = previous.length === 0 || OPERATORS.includes(previous[previous.length - 1]);
        const pool = commandPosition ? COMMANDS : this.wordsValue;
        const candidates = [...new Set(pool)].filter((c) => c.startsWith(word) && c !== '').sort();

        if (candidates.length === 1) {
            const done = candidates[0];
            this.replace(input, start, caret, done + (done.endsWith('/') ? '' : ' '));
            this.show([]);
            this.lastTab = null;
            return;
        }
        if (candidates.length === 0) {
            this.lastTab = null;
            return;
        }
        const common = candidates.reduce((a, b) => {
            let i = 0;
            while (i < a.length && a[i] === b[i]) {
                i++;
            }
            return a.slice(0, i);
        });
        if (common.length > word.length) {
            this.replace(input, start, caret, common);
            this.lastTab = null;
            return;
        }
        // zweites Tab an derselben Stelle: Kandidaten zeigen
        const state = `${input.value}|${caret}`;
        if (this.lastTab === state) {
            this.show(candidates);
        }
        this.lastTab = state;
    }

    replace(input, start, end, text) {
        input.value = input.value.slice(0, start) + text + input.value.slice(end);
        const position = start + text.length;
        input.setSelectionRange(position, position);
        input.dispatchEvent(new Event('input', { bubbles: true }));
    }

    show(candidates) {
        if (!this.hasListTarget) {
            return;
        }
        this.listTarget.textContent = candidates.slice(0, 40).join('  ');
        this.listTarget.hidden = candidates.length === 0;
    }

    /** Tab-Taste der Sonderzeichen-Leiste (Handy) */
    tab(event) {
        event.preventDefault();
        this.inputTarget.focus({ preventScroll: true });
        this.key(new KeyboardEvent('keydown', { key: 'Tab' }));
    }
}
