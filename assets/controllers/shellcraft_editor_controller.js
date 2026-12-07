import { Controller } from '@hotwired/stimulus';

/*
 * Shellcraft fix-Aufgaben: CodeMirror 6 (entschieden 03.12.2026) über dem Textfeld. Das Textfeld bleibt die Quelle
 * für die Live Component (data-model="norender|answer") und der Rückfall ohne JS bzw. solange CodeMirror lädt
 * (Zeilennummern-Spalte, Tab rückt ein, Strg+Enter prüft).
 *
 * CodeMirror hängt sich in den Platzhalter (host). Live Components lassen per JS hinzugefügte Elemente beim
 * Neuzeichnen stehen; neu aufgebaut wird nur, wenn sich key ändert (anderer Schritt, oder fertig/Lösung gezeigt).
 * In Makefiles fügt Tab einen echten Tab ein, und Tabs/Leerzeichen sind sichtbar – darum geht es dort ja.
 */
let codemirror = null;

function loadCodeMirror() {
    codemirror ??= Promise.all([
        import('@codemirror/state'),
        import('@codemirror/view'),
        import('@codemirror/commands'),
        import('@codemirror/language'),
        import('@lezer/highlight'),
        import('@codemirror/lang-yaml'),
        import('@codemirror/legacy-modes/mode/shell'),
        import('@codemirror/legacy-modes/mode/properties'),
        import('@codemirror/legacy-modes/mode/dockerfile'),
    ]).then(([state, view, commands, language, highlight, yaml, shell, properties, dockerfile]) => ({
        state, view, commands, language, highlight, yaml, shell, properties, dockerfile,
    }));

    return codemirror;
}

export default class extends Controller {
    static targets = ['text', 'gutter', 'host'];
    static values = { tabs: Boolean, language: String, key: String };

    connect() {
        this.sync();
        this.mount();
    }

    disconnect() {
        this.view?.destroy();
        this.view = null;
    }

    keyValueChanged(value, previous) {
        if (previous !== undefined && previous !== '' && value !== previous) {
            this.view?.destroy();
            this.view = null;
            this.mount();
        }
    }

    async mount() {
        if (!this.hasHostTarget || this.view) {
            return;
        }
        let cm;
        try {
            cm = await loadCodeMirror();
        } catch {
            return; // Rückfall: Textfeld
        }
        if (!this.element.isConnected || this.view) {
            return;
        }
        const { EditorState } = cm.state;
        const { EditorView, keymap, lineNumbers, highlightActiveLine, highlightActiveLineGutter, drawSelection, highlightWhitespace, highlightSpecialChars } = cm.view;
        const { defaultKeymap, history, historyKeymap, indentLess } = cm.commands;
        const { syntaxHighlighting, HighlightStyle, StreamLanguage, indentUnit } = cm.language;
        const { tags } = cm.highlight;
        const text = this.textTarget;
        const readOnly = text.readOnly;
        const indent = this.tabsValue ? '\t' : '  ';

        const style = HighlightStyle.define([
            { tag: [tags.keyword, tags.definitionKeyword, tags.moduleKeyword], color: '#c4a7e7' },
            { tag: [tags.propertyName, tags.attributeName, tags.definition(tags.propertyName)], color: '#9ccfd8' },
            { tag: [tags.string, tags.special(tags.string)], color: '#a6d189' },
            { tag: [tags.number, tags.bool, tags.null, tags.atom], color: '#e5c890' },
            { tag: [tags.comment, tags.lineComment], color: '#6e6e73', fontStyle: 'italic' },
            { tag: [tags.variableName, tags.special(tags.variableName)], color: '#f2cdcd' },
            { tag: [tags.operator, tags.punctuation, tags.separator], color: '#8e8e93' },
            { tag: [tags.heading, tags.typeName, tags.className], color: '#f5f5f7', fontWeight: '600' },
        ]);
        const languages = {
            yaml: () => cm.yaml.yaml(),
            sh: () => StreamLanguage.define(cm.shell.shell),
            make: () => StreamLanguage.define(cm.shell.shell),
            ini: () => StreamLanguage.define(cm.properties.properties),
            dockerfile: () => StreamLanguage.define(cm.dockerfile.dockerFile),
        };

        const submit = () => {
            this.element.closest('.sc-player')?.querySelector('[data-live-action-param="check"]')?.click();
            return true;
        };
        const insertIndent = (view) => {
            view.dispatch(view.state.replaceSelection(indent));
            return true;
        };

        this.view = new EditorView({
            parent: this.hostTarget,
            state: EditorState.create({
                doc: text.value,
                extensions: [
                    lineNumbers(),
                    highlightActiveLineGutter(),
                    highlightActiveLine(),
                    highlightSpecialChars(),
                    drawSelection(),
                    history(),
                    indentUnit.of(indent),
                    EditorState.tabSize.of(4),
                    this.tabsValue ? highlightWhitespace() : [],
                    syntaxHighlighting(style),
                    (languages[this.languageValue] ?? (() => []))(),
                    EditorState.readOnly.of(readOnly),
                    EditorView.editable.of(!readOnly),
                    EditorView.contentAttributes.of({ 'aria-label': 'Dateiinhalt', spellcheck: 'false', autocapitalize: 'off' }),
                    keymap.of([
                        { key: 'Mod-Enter', run: submit },
                        { key: 'Tab', run: insertIndent, shift: indentLess },
                        ...historyKeymap,
                        ...defaultKeymap,
                    ]),
                    EditorView.updateListener.of((update) => {
                        if (update.docChanged) {
                            text.value = update.state.doc.toString();
                            text.dispatchEvent(new Event('input', { bubbles: true }));
                        }
                    }),
                ],
            }),
        });
        this.element.classList.add('is-cm');
        if (!readOnly && document.activeElement === text) {
            this.view.focus();
        } else if (!readOnly && !document.activeElement?.closest('input, textarea, [contenteditable]')) {
            this.view.focus();
        }
    }

    // ------------------------------------------------------------ Rückfall: Textfeld

    sync() {
        const lines = this.textTarget.value.split('\n').length;
        this.gutterTarget.textContent = Array.from({ length: lines }, (_, i) => i + 1).join('\n');
        this.textTarget.rows = Math.max(6, lines + 1);
    }

    scroll() {
        this.gutterTarget.scrollTop = this.textTarget.scrollTop;
    }

    key(event) {
        if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
            event.preventDefault();
            this.element.closest('.sc-player')?.querySelector('[data-live-action-param="check"]')?.click();
            return;
        }
        if (event.key === 'Tab' && !event.shiftKey && !this.textTarget.readOnly) {
            event.preventDefault();
            const indent = this.tabsValue ? '\t' : '  ';
            const { selectionStart: start, selectionEnd: end, value } = this.textTarget;
            this.textTarget.value = value.slice(0, start) + indent + value.slice(end);
            this.textTarget.selectionStart = this.textTarget.selectionEnd = start + indent.length;
            this.textTarget.dispatchEvent(new Event('input', { bubbles: true }));
        }
    }
}
