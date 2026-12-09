# Shellcraft – Lektionen schreiben

Lektionen sind YAML-Dateien in `content/shellcraft/<modul>/NN-name.yaml`. Nach jeder Änderung:

```bash
make shellcraft        # prüft alle Inhalte (Schema, IDs, Regeln, Musterlösungen)
make test              # spielt zusätzlich jede Lektion mit ihren Musterlösungen durch
```

Eine geänderte Datei ist sofort sichtbar, es muss kein Cache geleert werden.

## Module

`content/shellcraft/modules.yaml` legt Reihenfolge (= Empfehlung), Titel, Beschreibung, Icon
([Lucide](https://lucide.dev/icons), z. B. `lucide:git-branch`) und Farbe fest. Ein Modul ohne Lektionen erscheint
als „bald“. Die Modul-ID ist der Ordnername; `review`, `leaderboard`, `stats`, `settings`, `willkommen` und `wort` sind
reserviert.

`area: wissen` stellt ein Modul in die zweite Reihe **„Wissen“** (Konzepte verstehen statt Befehle tippen),
`area: mathe` in die dritte Reihe **„Mathe“**, `area: natur` in die Reihe **„Natur“** (Naturwissenschaft),
`area: sprache` in die Reihe **„Sprache“** (Fremdwörter;
alle Aufgaben dieses Bereichs speisen das Popup „Fremdwort des Tages“); ohne `area` ist es ein Terminal-Modul. Jedes Modul bekommt in `templates/tool/shellcraft/_module_anim.html.twig` eine
eigene kleine Szene für die Kachel (ohne Szene steht das Icon groß da).

## Aufbau einer Lektion

```yaml
id: text.grep                 # <modul>.<dateiname ohne Nummer> – wird geprüft
title: grep – Text finden
summary: Ein Satz für die Modulseite.

levels:                       # genau vier, Markdown
  - |                         # 1 Ganz ohne Vorwissen: Alltagsvergleich, kein Fachwort ohne Erklärung
  - |                         # 2 Einsteiger: die Grundform und die 3–4 wichtigsten Schalter
  - |                         # 3 Fortgeschritten: Kombinationen, Stolperfallen, Alltag im Homelab
  - |                         # 4 Experte: wie es intern funktioniert, Randfälle, was Profis wissen

steps:                        # Erklärungen und Aufgaben in beliebiger Reihenfolge
  - type: explain
    …
```

**Die Reihenfolge der Dateien** (`01-`, `02-` …) ist die empfohlene Reihenfolge. Die Nummer gehört nicht zur ID, die
Datei darf also umnummeriert werden.

> **IDs nie ändern**, sobald jemand mit der Lektion gelernt hat: Fortschritt und Wiederholung hängen an
> `<lektion>.<aufgaben-id>`. Texte, Optionen und Regeln darf man jederzeit ändern. Eine gelöschte Aufgabe verschwindet
> einfach aus der Wiederholung.

## Erst erklären, dann fragen

Eine Lektion ist eine **Lern-Strecke**, keine Fragenliste (entschieden 08.12.2026): Nach den vier Erklär-Stufen
kommen **mindestens zwei bis drei `explain`-Schritte**, bevor die erste Aufgabe auftaucht, und zwischen den
Aufgabenblöcken steht wieder eine Erklärung. Faustregel: Alles, was eine Aufgabe abfragt, stand vorher in einem
Erklärschritt – die Aufgabe prüft, ob es sitzt, sie bringt nichts Neues.

Ein `explain`-Schritt darf ruhig lang sein (Beispiel aus dem Alltag, Herkunft eines Begriffs, eine Formel, eine
Animation). Die vier Stufen oben bleiben die *Zusammenfassung* des Themas in vier Tiefen, die Strecke darunter
führt Schritt für Schritt hindurch.

**Ausnahme Wortpakete:** In `words/*` erklärt jeder Erklärschritt **vier Wörter** und wird direkt danach abgefragt,
dann folgen die nächsten vier. Dort steht also nur ein `explain` vor der ersten Aufgabe – die Strecke wechselt
blockweise zwischen Erklären und Fragen (erklärt 08.12.2026, bewusst so gebaut).

**Ausnahme Natur – die Führung:** In den Bereichen aus `Module::TOUR_AREAS` (heute `natur`, später `technik` und
`menschen`) gilt seit 09.12.2026 die umgekehrte Reihenfolge: **erst die ganze Führung, dann alle Aufgaben**.
Erklären ist dort der Zweck, die Aufgaben sind **Bonusfragen** – man kann die Lektion nach dem letzten
Erklärschritt abschließen. `app:shellcraft:validate` erzwingt das: Steht in einer solchen Lektion ein
`explain` hinter einer Aufgabe, ist es ein Fehler. Beim Schreiben heißt das: alle `explain`-Blöcke zuerst in die
Datei, danach die Aufgaben in der Reihenfolge, in der sie gefragt werden sollen.

**Stand 08.12.2026:** Alle 49 Lektionen haben eine Strecke. Zum Prüfen:

```bash
grep -c '^  - type: explain' content/shellcraft/*/*.yaml
```

## Schritt-Typen

Gemeinsam für alle Aufgaben: `id` (kurz, `a-z0-9-`, eindeutig in der Lektion), optional `hint` (wird nach dem
zweiten Fehlversuch automatisch gezeigt, vorher per Knopf; kostet die halben XP) und `explain` (erscheint nach der
Lösung in der Rückmeldung). Texte dürfen Markdown enthalten (`Code`, **fett**, *kursiv*, Listen, Links).

### explain – Erklärseite

```yaml
- type: explain
  title: Erst gucken, dann löschen     # optional
  body: |
    Markdown. Ein Codeblock mit Sprache `terminal` wird als Terminal gezeichnet:
    ```terminal
    $ ls *.log
    app.log  error.log
    ```
  code: |                              # optional: Terminal-Kasten unter dem Text ($ = Eingabe)
    $ grep -rn APP_SECRET config/
    config/packages/framework.yaml:3:    secret: …
```

### choice / predict – Auswahl

```yaml
- type: choice
  id: flag-i
  question: Welcher Schalter …?
  options: ['-i', '-v', '-c', '-l']     # 2–6, werden pro Benutzer gemischt
  answer: '-i'                          # Liste = Mehrfachauswahl (alle richtigen anklicken, dann prüfen)

- type: predict                         # „Was gibt dieser Befehl aus?“ – wie choice, mit Pflichtfeld code
  id: count
  code: |
    $ grep -c ERROR fehler.log
  options: ['2', '4']
  answer: '2'
```

Optionen mit Zeilenumbruch gehen (`"rot\nblau"`), sie werden mehrzeilig angezeigt.

### command – einen Befehl tippen

```yaml
- type: command
  id: recursive
  task: Suche rekursiv in `config/` nach `DATABASE_URL` mit Zeilennummern.
  prompt: 'wolfgang@abyss:~/hub$'       # optional
  accept:                               # Alternativen – eine passende reicht
    - 'grep -rn DATABASE_URL config/'   # ein Text = Regel tokens
    - regex: '^grep …$'
  solution: grep -rn DATABASE_URL config/   # Pflicht, muss die eigene Prüfung bestehen
```

### Tab-Vervollständigung (`files:`)

In `command`- und `terminal`-Aufgaben ergänzt Tab wie in Bash: das erste Wort aus einer festen Befehlsliste,
weitere Wörter aus den Namen, die es in der Aufgabe „gibt“. Ohne Angabe sind das Wörter aus `Code` im
Aufgabentext und aus bereits angezeigten Ausgaben. Mit `files:` legst du sie selbst fest (Ordner mit `/` am Ende):

```yaml
files: [compose.yaml, config/, src/, var/log/app.log]
```

Nie die Lösung hineinschreiben – Tab soll helfen, nicht verraten.

### terminal – Übungsterminal

```yaml
- type: terminal
  id: pipe-hub
  task: Zeige nur die Container mit „hub“ im Namen.
  scenario:                             # Befehle zum Ausprobieren → Ausgabe (zählen nicht als Fehler)
    'docker ps': |
      CONTAINER ID  IMAGE    NAMES
      …
  goal:                                 # wie accept: der Befehl, der die Aufgabe löst
    - 'docker ps | grep hub'
  goal_output: |                        # Ausgabe, wenn das Ziel erreicht ist
    …
  solution: docker ps | grep hub
```

Alles, was weder im Szenario steht noch das Ziel löst, gilt als Fehlversuch. `help` und `clear` gehen immer, mit
↑/↓ blättert man durch frühere Eingaben. Szenario-Befehle werden mit zusammengefassten Leerzeichen verglichen
(`docker  ps` = `docker ps`), sonst exakt.

### fix – Datei reparieren

```yaml
- type: fix
  id: fix-ports
  task: nginx soll auf Port 8080 erreichbar sein …
  language: yaml                        # yaml | make | ini | dockerfile | sh | text (Dateiname im Editor; make: Tab = echter Tab)
  file: .env                            # optional, Dateiname über dem Editor (Standard je nach language)
  broken: |                             # steht zu Beginn im Editor
    …
  accept:
    - contains: '8080:80'               # mehrere Bedingungen in einer Alternative müssen alle gelten
      not_contains: '80:8080'
  solution: |                           # Pflicht; erscheint bei „Lösung zeigen“ im Editor
    …
```

Die Prüfung stellt zusätzlich sicher, dass die **kaputte Datei die Regeln nicht schon besteht**.

## Schritt-Typen für den Bereich „Wissen“

Für Konzepte reichen oft `choice` und `explain`. Dazu kommen vier Typen für Abläufe und Begriffe (Beispiele in
`identity/02-oauth.yaml`):

### flow – Ablauf mit Pfeilen

```yaml
- type: flow
  title: Der Ablauf im Ganzen            # optional
  body: Einleitung in Markdown            # optional
  actors: [Du (Browser), Hub, Google-Login] # 2–5 Spalten
  messages:                              # Pfeile, erscheinen nacheinander
    - [Du (Browser), Hub, Klick auf „Anmelden“]        # Kurzform [von, an, Text]
    - {from: Hub, to: Google-Login, label: Code tauschen, note: Server zu Server}
```

Ohne `ask` ist ein flow eine Erklärung (keine `id`). **Mit `ask`** hält er vor einer Nachricht an und fragt, was als
Nächstes kommt – dann ist er eine Aufgabe und braucht `id` (dazu optional `hint`, `explain`):

```yaml
  id: after-code
  ask:
    at: 5                                # Nummer der gesuchten Nachricht (1-basiert)
    question: Was macht der Hub mit dem Code?
    options: [..., ...]                  # wie choice
    answer: ...
```

Die gesuchte Nachricht wird als neutrale Zeile mit „?“ gezeigt (ohne Richtung), nach der Antwort erscheint der Rest.

### order – Reihenfolge

```yaml
- type: order
  id: flow-order
  question: Bring die Schritte in die richtige Reihenfolge.
  items: [erst, dann, danach, zuletzt]   # 3–8, in RICHTIGER Reihenfolge – angezeigt wird gemischt
```

Bei einem Fehler bleibt der richtige Anfang stehen.

### match – Zuordnen

```yaml
- type: match
  id: roles
  question: Wer ist wer?
  pairs:                                 # 2–6 Paare [links, rechts]; rechts wird gemischt
    - [Client, der Hub]
    - [Resource Server, die Kalender-API]
```

Bedienung: links antippen (Tasten 1–6), dann rechts (a–f). Bei einem Fehler bleiben die richtigen Paare verbunden.

### spot – Fehler finden

```yaml
- type: spot
  id: redirect-wildcard
  question: Welche Zeile ist gefährlich?
  language: yaml                         # yaml | make | ini | dockerfile | sh | text | http | json
  file: oauth-client.yaml                # optional, Dateiname über dem Code
  code: |
    …
  answer: 5                              # genau eine Zeilennummer
```

## Bereich „Mathe“

### Formeln

LaTeX zwischen Dollarzeichen, überall wo Markdown erlaubt ist (Erklärungen, Fragen, Hinweise, `explain`, und im
Bereich Mathe auch in Optionen, `order`-Schritten und `match`-Paaren):

```yaml
question: Berechne $\dfrac{5^7}{5^5}$.          # im Text
body: |
  $$x_{1,2} = -\frac{p}{2} \pm \sqrt{\left(\frac{p}{2}\right)^2 - q}$$   # eigener Block, auch mehrzeilig
```

- Optionen mit Formeln in **einfache Anführungszeichen**: `options: ['$a^7$', '$a^{12}$']`. In einfachen
  Anführungszeichen wird `'` verdoppelt: `'$f''(x)$'` ergibt $f'(x)$.
- Kein `: ` (Doppelpunkt + Leerzeichen) in Text ohne Anführungszeichen – YAML hält das für einen Schlüssel.
  Gedankenstrich nehmen: `question: Leite ab – $f(x) = x^3$`.
- `$HOME`, „5 $“ bleiben Text. Ein Dollarzeichen erzwingen: `\$`.
- Abkürzungen: `\R`, `\N`, `\Z`, `\Q` für die Zahlenmengen.
- Gezeichnet wird mit KaTeX: <https://katex.org/docs/supported.html>.

### number – Ergebnis eintippen

```yaml
- type: number
  id: pq
  question: Löse $x^2 + 2x - 15 = 0$.
  answer: [3, -5]          # eine Zahl, ein Ausdruck ("1/16", "10*ln(2)") oder eine Liste (mehrere Lösungen)
  # answer: 3x^2 - 2       # Term mit x: wird an mehreren Stellen verglichen, Umformungen sind egal
  tolerance: 0.006         # optional, absolute Toleranz für Gerundetes (Standard: praktisch exakt)
  unit: Stunden            # optional, steht hinter dem Eingabefeld
  solution: $t = 10 \ln 2 \approx 6{,}93$   # optional, schöne Lösung für „Lösung zeigen“ (Standard: answer)
  graph: …                 # optional, siehe unten
  hint: …
  explain: …
```

Die Eingabe darf rechnen: `3/4`, `1,5`, `sqrt(2)` oder `√2`, `2pi`, `x^2` oder `x²`, `e^3x` (= $e^{3x}$), `ln`,
`lg`, `sin`, `abs`. Mehrere Lösungen trennt man mit `;`, Reihenfolge egal; `x =`, `x₁ =`, `L = {…}` und
`f'(x) =` davor werden ignoriert. Unlesbares (z. B. `2, 3`) zählt nicht als Fehlversuch.

Zahlen so wählen, dass man ohne Taschenrechner auskommt.

### graph – Funktionsgraph

An `explain`, `choice`/`predict` und `number`. Wird auf dem Server als SVG gezeichnet.

```yaml
graph:
  x: [-3, 4]                       # sichtbarer Bereich (Standard -5…5)
  y: [-3, 6]
  functions:                       # bis zu drei sehen gut aus; Schreibweise wie bei number
    - x^2 - 1                      # Kurzform
    - { f: 2x - 2, label: t, dashed: true }
  points: [[2, 2, 'P(2|2)']]       # optional, mit Beschriftung
  area: { f: 1, from: 0, to: 2 }   # optional, Fläche zwischen Funktion Nr. 1 und x-Achse
```

## Bereich „Natur“ (Naturwissenschaft)

Jede Lektion hängt an **Alltagsbeispielen** (Stuhl, GPS, Natron, Handy-Akku); Stufe 3 bringt Zahlen und typische
Missverständnisse, Stufe 4 den Stand der Forschung und offene Fragen. Formeln wie im Bereich Mathe (`$…$`),
kleine Rechnungen als `number`.

### anim – Bild oder Animation

An `explain` und `choice`: `anim: light-clock` bindet eine fertige Szene aus
`templates/tool/shellcraft/anims/_<name>.html.twig` ein (SVG/CSS, läuft in Schleife, kein JS). Eine neue Szene:
Template anlegen, Namen in `Step::ANIMS` eintragen – `validate` kennt nur diese Liste, und
`ShellcraftPagesTest::testScienceAnimationsRender` rendert jede davon.

```yaml
- type: explain
  title: Die Lichtuhr
  body: Links ruht die Uhr, rechts fährt sie mit 0,6 c.
  anim: light-clock
```

**Stand 09.12.2026: 129 Szenen.** Sie teilen sich in drei Bauarten, die man mischen darf (viele Physik-Szenen
bestehen aus einem SVG **und** einer Kistenreihe darunter):

1. **Frei gezeichnetes SVG** – alles, was einen Vorgang oder eine Geometrie zeigt (Lichtuhr, Doppelspalt,
   pn-Übergang, Trafo). Stile: `_shellcraft.scss` → „Bereich Natur: Animationen“ und „Physik-Diagramme“.
2. **Der Baukasten `.sc-dia`** – Kisten, Pfeile, Tabellen, Stapel (Terminal, Wissen, Mathe, Thermodynamik).
3. **Mathe-/Physik-Bausteine** – `.sc-fn__*` (Achsen, Kurven, Pfeile), `.sc-sci__*` (Kernteilchen, Feldlinien,
   Magnetpole, Bänder, Spulen).

Der Baukasten `.sc-dia` (`_shellcraft.scss` → „Lern-Diagramme“), damit alles gleich aussieht:

| Baustein | wofür |
| --- | --- |
| `.sc-dia` / `--col` / `--tight` / `--center` | Reihe oder Spalte; alles bricht auf schmalen Schirmen um |
| `.sc-dia__box` (`--good --bad --warn --cool --ghost`) | beschriftete Kiste: `<b>` Titel, `<em>` Satz, `<dl>` Wertepaare |
| `.sc-dia__arrow` (`--down --both --none`) | Pfeil mit Beschriftung darüber |
| `.sc-dia__stack` / `__layer` | gestapelte Schichten (Docker-Image, Adressräume) |
| `.sc-dia__tree` | Verzeichnisbaum oder Dateiausschnitt, `white-space: pre`, mit `<mark>`/`<ins>` hervorheben |
| `.sc-dia__cols` | eine Zeile Ausgabe, Spalte für Spalte beschriftet (`ls -l`, Portangabe) |
| `.sc-dia__matrix` | kleine Tabelle (`grid-template-columns` am Element), Zellen `is-keep` / `is-reset` |
| `.sc-dia--seq2/3/4/5/6` + `--i` | die Kette leuchtet der Reihe nach durch |
| `.sc-dia__meter` (`--w` in %, `--mc` Farbe) | Balken in einer Kiste (Massenanteile, Wirkungsgrade, Verbrauch) |
| `.sc-fn__*`, `.sc-cg__*`, `.sc-log`, `.sc-share`, `.sc-tiles` | Mathe-SVG, Commit-Graph, Zehnerleiter, Anteilsbalken, Hundertfeld |

Für SVG-Szenen zusätzlich (Abschnitt „Physik-Diagramme“):

| Baustein | wofür |
| --- | --- |
| `.sc-sci__p` / `__n` / `__electron` / `__hole` | Proton, Neutron, Elektron, Loch |
| `.sc-sci__field` (`--dash`), `.sc-sci__coil`, `.sc-sci__magn` / `__mags` | Feldlinie, Spule, Nord- und Südpol |
| `.sc-sci__band` (`--empty`), `.sc-sci__gap` | Bändermodell: besetztes Band, leeres Band, Bandlücke |
| `.sc-sci__hot` / `__cold` / `__insul` / `__warp` / `__bh` | warm, kalt, Isolierung, gekrümmtes Gitter, schwarzes Loch |
| `.sc-sci__tiny--l` / `--r`, `.sc-sci__sub` | linksbündige/rechtsbündige Kleinschrift, Beschriftung in einer Form |
| `.sc-sci-drift` (`--dx`, `--dy`, `--n`), `.sc-sci-pulse`, `.sc-sci-push-l/-r` | Teilchen läuft, Teil leuchtet auf, Abstoßen |

**Falle bei `.sc-sci-drift`:** Die Animation setzt `transform` – ein Element mit eigenem
`transform="translate(…)"` springt dadurch auf den Nullpunkt. Solche Elemente gehören in ein
`<g transform="translate(…)">`, animiert wird das Kind. Ebenso überschreiben die CSS-Klassen ein
`stroke="…"`-Attribut: eine abweichende Farbe als `style="stroke: …"` setzen.

**Pfeile im SVG** zeichnet man als Pfad, nicht als Zeichen: `↑ → ↓ ←` kommen je nach Schriftart farbig aus einer
Emoji-Fallback-Schrift. Vorlage aus `_domains`: ein `<path d="M0 7 L0 -7 M-3.5 -2.5 L0 -7 L3.5 -2.5"/>` in
`transform="translate(x y) rotate(grad)"`, 0° zeigt nach oben.

Zwei Regeln für den Inhalt einer Szene: Sie **wiederholt den Erklärtext nicht**, sondern zeigt, was im Fließtext
schwer zu sagen ist (Wege, Schichten, Größenverhältnisse) – und die `<figcaption>` bringt einen Gedanken, der
sonst nirgends steht. Was eine spätere Aufgabe abfragt, darf darin vorkommen; was ein späterer Erklärschritt erst
aufbaut, möglichst nicht.

## Bereich „Sprache“ (Fremdwörter)

Ein Paket = eine Lektion mit **acht Wörtern** (`content/shellcraft/words/NN-thema.yaml`). Die vier Stufen:
1 Alltagssprache, 2 Wortart + Beispielsatz, 3 Herkunft/Wortfamilie/Verwechslungsgefahr, 4 Ton und Feinheiten.
Bewährter Aufbau: `explain` (vier Wörter mit Bedeutung, Beispielsatz und Herkunft) → `match` → `choice` →
`explain` (die anderen vier) → `match` → `choice` → `explain` („und jetzt in echten Sätzen“) → je ein `cloze`
pro Wort → zwei `choice` mit ganzen Sätzen. Das Popup nimmt neue Wörter zuerst über `choice`/`match`, deshalb
sollte jedes Wort in einer davon vorkommen.

### cloze – Lückentext zum Auswählen

```yaml
- type: cloze
  id: cloze-diffamieren
  text: Wer einen Kollegen mit erfundenen Geschichten im ganzen Büro ___, muss mit einer Abmahnung rechnen.
  options: [diffamiert, insinuiert, relativiert, kolportiert]   # 2–6, mit der Lösung
  answer: diffamiert
  hint: Jemanden schlechtmachen, seinen Ruf ruinieren.
  explain: '*diffamieren* – hier in der 3. Person.'
```

Genau eine Lücke (`___`, drei oder mehr Unterstriche). Gespielt wird wie `choice` – **getippt wird nichts**
(entschieden 08.12.2026), die Antwortkarten stehen unter dem Satz, Tasten 1–4 wählen aus. Die Ablenker stehen
am besten in derselben grammatischen Form wie die Lösung, sonst verrät die Grammatik die Antwort. `validate`
meldet, wenn die Lösung schon im Satz steht.

## Prüfregeln

| Regel | Prüft | Typisch für |
| --- | --- | --- |
| `tokens` (oder einfach ein Text) | wie eine Shell zerlegt: Anführungszeichen egal, Kurzschalter aufgefaltet (`-rn` = `-r -n`), Reihenfolge der Schalter egal, `/` am Pfadende egal, `--opt=wert` = `--opt wert`. Argumente müssen in der richtigen Reihenfolge stehen. | fast alle Befehle |
| `exact` | gleicher Text, Leerzeichen zusammengefasst | wenn es auf jedes Zeichen ankommt |
| `regex` | regulärer Ausdruck auf die ganze Eingabe (ohne Begrenzer; `(?m)` für Zeilenanfänge) | Sonderfälle, Einrückung, Tabs |
| `contains` / `not_contains` | Text kommt (nicht) vor, Leerzeichen zusammengefasst; Liste = alle | fix-Aufgaben |

Achtung: `contains` fasst Leerraum zusammen – ob eingerückt, mit Tab oder Leerzeichen, ist ihm egal. Wo es genau
darauf ankommt (YAML-Einrückung, Makefile-Tabs), `regex` nehmen; Beispiele in `compose/01-basics.yaml` und
`make/01-basics.yaml`.

Grenzen von `tokens`: Schalter mit Wert (`-n 5`) werden als Schalter plus Argument gelesen – vertauscht der Lernende
die Reihenfolge zweier solcher Schalter, passt es nicht mehr. Dann eine zweite Alternative ergänzen. `sudo` davor,
andere Pfadschreibweisen (`./config`) usw. ebenfalls als Alternative.

## Gute Lektionen

- 5–8 Aufgaben, gemischte Typen, eine Erklärseite vor neuen Ideen. Die erste Aufgabe darf leicht sein.
- Aus dem echten Homelab: echte Ordner (`config/`, `/etc/caddy`), echte Container-Namen, echte Fehlermeldungen.
- Jede Aufgabe mit `explain` – die Rückmeldung ist der Moment, in dem man am meisten lernt.
- Stufe 1 der Erklärung ohne Fachwörter, Stufe 4 darf richtig tief gehen.
