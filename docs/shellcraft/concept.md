# Konzept: Lernplattform für Terminal & Homelab-Werkzeuge

Stand: 07.12.2026 · Status: **umgesetzt** (Phase 1 und 2 vollständig, Phase 3 läuft) – siehe „Stand der Umsetzung“.
Rückfragen für die nächste Runde: [rueckfragen.md](rueckfragen.md) · Lektionen schreiben: [inhalte.md](inhalte.md)

Name: **Shellcraft** (Namespace `App\Tool\Shellcraft`, Route `/shellcraft`).

## Ziel

Ein Tool im Hub, mit dem man die Werkzeuge aus dem Homelab-Alltag spielerisch lernt: Shell, grep, Git, Docker,
Compose-Dateien, Makefiles, WireGuard usw. Es ist in Module und Lektionen gegliedert, jeder sieht seinen
Fortschritt, und falsch beantwortete Aufgaben kommen später zur Wiederholung.

Entscheidungen (02.12.2026):

- **Als Tool im Hub**, keine eigene Anwendung. Login, DB, Backup, Deploy und Monitoring sind schon vorhanden.
- **Alle Hub-Benutzer** dürfen lernen, und jeder hat seinen eigenen Fortschritt.
- **Keine eigene Subdomain**, es läuft unter `wh-company.com/shellcraft`.
- **Keine echte Shell.** Zum Start gibt es nur Aufgaben, die die App selbst prüft (Typen 1–4 unten). Eine echte
  Sandbox wäre später ein eigener Dienst neben dem Hub, nicht Teil der PHP-App.
- **Sprache:** Code, Namen, Routen, IDs und Dateinamen sind englisch. Die Lerninhalte selbst (Erklärungen,
  Aufgabentexte) und die Oberfläche sind deutsch.
- **Reihenfolge frei:** Alle Module und Lektionen sind von Anfang an offen. Die Reihenfolge in `modules.yaml` bzw.
  die Nummern der Lektionsdateien sind nur eine Empfehlung; die Übersicht hebt „Empfohlen als Nächstes“ hervor.
- **Rangliste:** ja (siehe unten).
- **Registrierung:** Jeder mit Einladungscode kann sich selbst ein Konto anlegen (siehe unten).
- **Inhalte schreibt Claude auf Zuruf** („mach ein Modul zu Docker Compose“) als YAML-Dateien; du liest sie durch und
  korrigierst. `app:shellcraft:validate` fängt formale Fehler ab, fachlich prüfst du.

## Stand der Umsetzung (02.12.2026)

Umgesetzt und getestet (`tests/Tool/Shellcraft/`, u. a. ein Test, der **jede** Lektion mit ihren Musterlösungen über
die echte Live Component durchspielt):

- **Inhalte:** `content/shellcraft/` mit 10 Modulen, davon 6 mit Lektionen (Shell 3, Text 3, Git, Docker, Compose,
  Make je 1) – zusammen 10 Lektionen und 55 Aufgaben. Jede Lektion beginnt mit der **Erklärung in vier Stufen**
  (Ganz ohne Vorwissen · Einsteiger · Fortgeschritten · Experte); die gewählte Stufe merkt sich das Profil.
- **Alle Aufgabentypen:** `explain`, `choice` (auch Mehrfachauswahl), `predict`, `command`, `terminal`, `fix`;
  Prüfregeln `exact`, `tokens`, `regex`, `contains`, `not_contains`. `app:shellcraft:validate` (auch in `make lint`).
- **Player** als Live Component: Feedback-Leiste, Hinweis, „Lösung zeigen“, Combo, Weitermachen an der letzten
  Stelle, Abschlussseite mit XP-Zähler, Level-Balken, neuen Abzeichen und Konfetti bei perfekten Lektionen.
- **Fortschritt:** XP, Level (`Leveling`), Streak mit Streak-Schutz, Tagesziel, Leitner-Wiederholung,
  Rangliste (Woche/Gesamt, abschaltbar), Statistik mit Heatmap, Trefferquote, schwächsten Aufgaben, Abzeichen.
- **Optik** nach dem Entwurf („Werkstatt bei Nacht“, `assets/styles/_shellcraft.scss`), Tastaturbedienung
  (`shellcraft_keys_controller.js`), JetBrains Mono selbst gehostet.
- **Im Hub:** Kachel auf der Startseite (`app:projects:seed`, nur angemeldet), EasyAdmin „Shellcraft → Fortschritt“.

Abweichungen vom ursprünglichen Plan:

- IDs in den Dateien sind **kurz** (`id: flag-i`); die volle ID entsteht aus Lektion + Kurz-ID
  (`text.grep.flag-i`). Lektions-IDs sind `<modul>.<dateiname ohne Nummer>` und werden geprüft.
- **XP nur für Neues oder Fälliges:** Wer eine Lektion wiederholt, übt, bekommt aber keine Punkte, bis die Aufgabe
  wieder fällig ist (sonst ließe sich die Rangliste „farmen“). Falsch beantwortet geht sie trotzdem zurück in Kasten 1.
- Der **fix-Editor** ist ein Textfeld mit Zeilennummern (Tab fügt in Makefiles einen echten Tab ein) – CodeMirror
  wird als Nächstes eingebunden (entschieden 03.12.2026, siehe Aufgabentyp `fix`).
- Markdown in Lektionen rendert ein kleiner eigener Renderer (`Content/Markdown.php`) statt einer Bibliothek
  (bestätigt 03.12.2026).

**Nachtrag 03.12.2026 – Bereich „Wissen“ (Pilot):** `area` in `modules.yaml` und eine zweite Reihe „Wissen“ auf der
Übersicht (Empfehlung je Bereich), die Aufgabentypen `flow` (mit und ohne Frage), `order`, `match` und `spot` in
Parser, Prüfung und Player (Tastatur, Handy), Modul `identity` mit eigener Kachel-Szene und der Lektion
**OAuth 2** (`identity/02-oauth.yaml`, 9 Aufgaben). Sessions & Cookies (`01-`) und OpenID Connect & JWT (`03-`)
folgen.

**Nachtrag 07.12.2026 – Bereich „Sprache“:** Modul **Fremdwörter** (`words`) mit fünf Paketen à acht Wörter
(40 Wörter, 60 Aufgaben), Aufgabentypen `cloze` und `write`, Popup „Fremdwort des Tages“ (`WordService`,
`_word_popup.html.twig`, kompakter Player), Seite `/shellcraft/wort`, Schalter in der Statistik, Migration
`Version20261207120000` (`word_popup`, `word_popup_on`). Siehe Abschnitt „Bereich ‚Sprache‘“.

## Inhalte: Dateien im Repo, Fortschritt in der DB

Module, Lektionen und Aufgaben liegen als **YAML-Dateien im Repo**, nicht in der DB. Dafür gibt es drei Gründe:

- Sie sind versioniert und lassen sich im Editor schreiben oder überarbeiten, und reviewen kann man sie auch.
- Claude kann neue Module direkt als Datei liefern (z. B. „alles, was diese Woche im homelab ausgeführt wurde“).
- Es gibt keinen Import-Schritt und keine Migrationen für Inhalte.

In der DB liegt nur, **was der Benutzer getan hat**. Die Verbindung läuft über stabile String-IDs
(`git.basics.commit-m`; in der Datei steht nur der kurze Teil `commit-m`).

```
content/shellcraft/
  modules.yaml                 # Reihenfolge, Titel, Icon, Beschreibung der Module
  shell/
    01-navigation.yaml         # eine Lektion = eine Datei
    02-files.yaml
  grep/
    01-basics.yaml
  git/
  docker/
  compose/
  make/
  wireguard/
```

> **Wichtig:** IDs von Lektionen und Aufgaben dürfen sich nach der Veröffentlichung nicht mehr ändern, sonst geht
> der Fortschritt verloren. Inhalt und Titel darf man jederzeit ändern. Aufgaben, die man nicht mehr braucht, werden
> entfernt. Ihr Fortschritt bleibt dann verwaist in der DB liegen und wird ignoriert.

Ein Konsolenbefehl `app:shellcraft:validate` prüft alle Dateien: Schema, doppelte IDs, Regex kompilierbar und
Beispiellösungen, die die eigene Prüfung bestehen. Er läuft in den Tests mit. Geladen werden die Inhalte über einen
`ContentRepository` mit Symfony-Cache; der Cache-Schlüssel ist ein Fingerabdruck der Dateien, eine geänderte Datei wird also sofort neu gelesen.

### Format einer Lektion (Beispiel)

```yaml
id: text.grep                      # <modul>.<dateiname ohne Nummer>
title: grep – Text finden
summary: Zeilen finden, die zu einem Muster passen.
levels:                            # genau 4: ohne Vorwissen, Einsteiger, Fortgeschritten, Experte (Markdown)
  - |
    Stell dir vor, du hast einen riesigen Stapel Briefe …
  - |
    …
  - |
    …
  - |
    …
steps:
  - type: explain
    body: |
      `grep -i` ignoriert Groß-/Kleinschreibung, `-r` sucht rekursiv in Ordnern,
      `-n` zeigt Zeilennummern.

  - type: choice                     # Typ 1
    id: flag-i
    question: Welcher Schalter macht grep unabhängig von Groß-/Kleinschreibung?
    options: ['-i', '-v', '-c', '-l']
    answer: '-i'
    explain: '`-v` kehrt die Suche um, `-c` zählt, `-l` zeigt nur Dateinamen.'

  - type: command                    # Typ 2
    id: recursive
    task: Suche rekursiv im Ordner `config/` nach „DATABASE_URL“ und zeige Zeilennummern.
    accept:                          # eine Regel reicht
      - tokens: ['grep', '-rn', 'DATABASE_URL', 'config/']
      - regex: '^grep\s+(-[rnRH]+\s+)+["'']?DATABASE_URL["'']?\s+config/?$'
    hint: Zwei Schalter – einer für rekursiv, einer für Zeilennummern.
    solution: grep -rn DATABASE_URL config/

  - type: terminal                   # Typ 3
    id: pipe
    task: Zeige nur die laufenden Container, deren Name „hub“ enthält.
    prompt: 'wolfgang@abyss:~$'
    scenario:                        # Eingabe → Ausgabe, alles andere: „command not found“ o. ä.
      'docker ps': |
        CONTAINER ID  IMAGE        NAMES
        3f2a…         hub-app      hub-app-1
        9c1d…         caddy        caddy
        7b44…         mariadb      hub-database-1
    goal:
      tokens: ['docker', 'ps', '|', 'grep', 'hub']
    goal_output: |
      3f2a…         hub-app      hub-app-1
      7b44…         mariadb      hub-database-1

  - type: fix                        # Typ 4
    id: fix-ports
    task: nginx soll auf dem Host unter Port 8080 erreichbar sein – ist es aber nicht. Korrigiere die Datei.
    language: yaml
    broken: |
      services:
        web:
          image: nginx
          ports:
            - "80:8080"
    accept:
      - contains: '8080:80'      # mit oder ohne Anführungszeichen
    explain: Bei `ports` steht links der Host-Port, rechts der Port im Container. nginx lauscht im Container auf 80.
```

**Nachtrag 05.12.2026:**

- **Bereich „Mathe“** (siehe eigener Abschnitt): KaTeX-Formeln, Aufgabentyp `number`, Funktionsgraphen, sechs
  Module mit Kachel-Szenen, neun Lektionen (Werkzeugkasten 1–3, Funktionen 1, Ableitungen 1–2, Integrale 1,
  Stochastik 1, Vektoren 1).
- **Wissen:** Sessions & Cookies (`identity/01-`), OpenID Connect & JWT (`identity/03-`), neues Modul
  **Linux-Systemaufbau** (`linux/01-filesystem`).
- **Übersicht:** Sprungmarken „Terminal · Wissen · Mathe“.
- **Entscheidungen vom 03.12. umgesetzt:** Tab-Vervollständigung (`shellcraft_complete_controller.js`, optionales
  Feld `files:`), nachsichtiges Übungsterminal (nur erkennbare Lösungsversuche zählen), sichtbarer Streak-Schutz
  (Schild neben der Flamme: bereit · verbraucht · „Schutz aktiv“), Gäste-Seite `/shellcraft/willkommen` mit
  „Mit Einladungscode mitmachen“ (Startseiten-Kachel jetzt auch für Gäste, nach dem Deploy `app:projects:seed`),
  **CodeMirror 6** im fix-Editor (Textfeld bleibt Rückfall; in Makefiles sind Tabs und Leerzeichen sichtbar).
- Antworttexte in Wissen und Mathe werden als Markdown dargestellt (Code in Backticks, Formeln).
- **Alle vier Terminal-Pakete** (Reihenfolge vom 03.12.): Git 2 + 3, Docker 2, Compose 2, SSH 1, systemd 1,
  WireGuard 1, Netzwerk 1, dazu das erste **Homelab-Modul** (`homelab`, Bereich Wissen, „Der Weg einer
  Anfrage“ – echter Aufbau, ohne Secrets, öffentliche IPs und Kunden-Domains). Zusammen jetzt 32 Lektionen mit
  239 Aufgaben. fix-Aufgaben können mit `file:` einen
  Dateinamen über dem Editor zeigen.

## Lektionen sind Lern-Strecken (entschieden 08.12.2026)

Eine Lektion erklärt erst ausführlich und fragt dann – nicht umgekehrt. Nach den vier Erklär-Stufen kommen
mehrere `explain`-Schritte mit Beispielen, Herleitungen und Animationen, dazwischen immer wieder Aufgabenblöcke.
Eine Aufgabe fragt nur ab, was vorher erklärt wurde.

**Keine Freitext-Eingaben in Wissens- und Sprachthemen:** Aufgaben, bei denen man selbst Sätze formuliert oder
ein Wort tippt, gibt es nicht mehr – sie prüfen schlecht und nerven. Stattdessen Auswahl, Zuordnen, Reihenfolge
und Lückentext mit vier Möglichkeiten. Getippt wird nur dort, wo das Tippen selbst das Lernziel ist: Befehle im
Terminal-Bereich, Dateien im fix-Editor und Ergebnisse im Bereich Mathe.

## Aufgabentypen

| Typ | Was der Lernende tut | Wie geprüft wird |
| --- | --- | --- |
| `explain` | liest eine kurze Erklärung | keine Prüfung, nur „Weiter“ |
| `choice` | wählt eine oder mehrere Antworten | Vergleich mit `answer` |
| `predict` | „Was gibt dieser Befehl aus?“ (Variante von `choice`) | wie `choice` |
| `command` | tippt einen Befehl | Regeln in `accept` (siehe unten) |
| `terminal` | tippt in ein simuliertes Terminal, auch mehrere Befehle nacheinander | `scenario` liefert Ausgaben, `goal` prüft den Befehl, der die Aufgabe löst |
| `fix` | korrigiert eine kaputte Datei im Editor (Compose, Makefile, wg0.conf, Dockerfile) | Regeln in `accept` auf den Dateiinhalt |

**Prüfregeln** (`accept`, von leicht nach streng):

- `exact`: gleicher Text, nachdem Leerzeichen zusammengefasst wurden
- `tokens`: die Eingabe wird wie in einer Shell zerlegt (Anführungszeichen beachtet) und mit einer Token-Liste
  verglichen. Zusammengefasste Kurzschalter werden aufgefaltet (`-rn` = `-r -n`), und die Reihenfolge der Schalter
  ist egal. Das sollte der Normalfall sein.
- `regex`: für Sonderfälle
- `contains` / `not_contains`: für `fix`-Aufgaben

Eine falsche Antwort ist nicht das Ende. Es gibt einen Hinweis (`hint`), danach kann man es erneut versuchen oder
die Lösung anzeigen lassen. Eine angezeigte Lösung zählt als „nicht gewusst“ und kommt bald zur Wiederholung.

**Das simulierte Terminal** ist absichtlich dumm. Es kennt nur die Befehle aus `scenario`, dazu `clear`, `help` und
den Verlauf mit Pfeiltasten. Ein falsches Dateisystem mit `cd`/`ls` kommt erst in Phase 3, falls es sich lohnt.

- **Unbekannte Befehle** (entschieden 03.12.2026) bekommen eine freundliche Ausgabe („Das geht hier nicht – probier
  …“) und zählen **nicht** als Fehlversuch. Ein Fehlversuch ist nur ein erkennbarer Lösungsversuch: derselbe Befehl
  wie in der Lösung (erstes Wort, bei `git`/`docker` usw. auch der Unterbefehl), aber die Prüfung schlägt fehl.
- **Tab-Vervollständigung wie in Bash** (entschieden 03.12.2026), in `command`- und `terminal`-Aufgaben:
  - Erstes Wort: Befehlsnamen aus einer festen Liste (`ls`, `cd`, `grep`, `find`, `docker`, `git`, `make` …).
  - Weitere Wörter: Datei- und Ordnernamen, die es in der Aufgabe „gibt“ – neues optionales Feld `files:` in der
    Lektion bzw. Aufgabe; ohne `files:` die Pfade, die in Aufgabentext und bisher angezeigten Ausgaben vorkommen.
    Ordner bekommen ein `/` angehängt.
  - Eindeutig → ergänzt (mit Leerzeichen bzw. `/`), mehrdeutig → bis zum gemeinsamen Anfang ergänzen, zweites Tab
    zeigt die Kandidaten als Ausgabezeile.
  - **Nie aus der Musterlösung oder `accept`/`goal`**, keine Schalter/Optionen und keine Unterbefehle – sonst verrät
    Tab die Antwort. Läuft im Browser (Stimulus), ohne Server-Anfrage.
  - Auf dem Handy bekommt die Sonderzeichen-Leiste wieder eine Taste „Tab“.

## Fortschritt, Motivation, Wiederholung

- **Fortschritt je Modul und Lektion:** Eine Lektion gilt als abgeschlossen, wenn alle Aufgaben einmal richtig
  waren. Die Modulübersicht zeigt das als Balken oder Ring.
- **XP:** 10 auf Anhieb, 5 nach Fehler oder Hinweis, 0 nach „Lösung zeigen“ – und nur für neue oder laut
  Wiederholungsplan fällige Aufgaben. Wer eine fertige Lektion nochmal spielt, übt ohne XP (bestätigt 03.12.2026,
  verhindert „Farmen“ für die Rangliste).
- **Level:** Level n ab 50·n·(n−1) XP (100, 300, 600, 1000 …), bestätigt 03.12.2026.
- **Streak:** Tage in Folge mit mindestens einer gelösten Aufgabe, nach Europe/Berlin.
- **Wiederholung (Leitner-Kästen):** Jede Aufgabe, die man schon einmal gesehen hat, liegt in Kasten 1–5. Richtig
  heißt einen Kasten höher, falsch heißt zurück in Kasten 1. Fällig wird sie wieder nach 1, 2, 4, 8 bzw. 16 Tagen.
  Auf der Startseite steht „Heute fällig: 7 Aufgaben“ und daneben ein Knopf „Wiederholen“. Das ist einfacher als
  SM-2 und reicht.
- **Abzeichen** (Phase 2): z. B. „Erstes Modul abgeschlossen“, „7-Tage-Streak“, „Alle Git-Aufgaben in Kasten 5“.
  Sie werden aus den Daten berechnet, eine eigene Tabelle ist nicht nötig.
- **Statistik:** Aufgaben pro Tag (Chart.js ist schon da), schwächste Module, Trefferquote.
- **Tagesziel:** Standard 10 Aufgaben pro Tag, in der Statistik änderbar (1–100), bestätigt 03.12.2026.
- **Rangliste:** nur unter Hub-Benutzern, zwei Ansichten: „Diese Woche“ (XP seit Montag, Europe/Berlin, aus
  `ShellcraftAttempt` summiert) und „Gesamt“ (XP aus `ShellcraftProfile`). Angezeigt werden nur Anzeigename, XP und
  Streak, nie die E-Mail-Adresse. Wer nicht auftauchen will, schaltet das im Profil ab (`showOnLeaderboard`,
  Standard: an).

## Gestaltung & Spielgefühl

Ziel: Shellcraft soll sich anfühlen wie ein gutes Spiel und nicht wie ein Formular mit Fragen. Jede Antwort bekommt
sofort eine spürbare Rückmeldung, der Fortschritt ist immer sichtbar, und eine Sitzung lohnt sich schon nach fünf
Minuten.

### Eigene Welt: schlicht, ruhig, dunkel

Eigenes Stylesheet (`assets/styles/_shellcraft.scss`, Präfix `sc-`, `body.sc-page`), nur Dunkelmodus. Nach der
ersten Durchsicht (03.12.2026) gilt: **sehr schlicht, „Apple-artig“** – neutrale Grautöne, viel Ruhe, keine
Neonfarben, **kein Orange**. Der Lektions-Player hat gefallen und bleibt in seiner Art; Übersicht, Modulseite,
Rangliste und Statistik folgen derselben ruhigen Linie.

- **Farben:** neutrales Fast-Schwarz (`#0c0d0f`), Flächen `#16171a`, Linien als zartes Weiß mit wenig Deckkraft.
  Einziger Akzent ist das **Terminal-Grün** `#3fb950` (Prompt, Cursor, Fortschritt, „richtig“). Rot nur für „falsch“,
  ein ruhiges Blau für Hinweise. Hauptknöpfe sind hell (fast weiß) mit dunkler Schrift. XP, Streak, Level in Weiß
  bzw. Grau, nicht farbig.
- **Modulfarben** sind gedeckt (pastellig, wenig Sättigung) und tauchen nur sparsam auf: im Lektions-Player und als
  leichter Schimmer beim Überfahren einer Kachel. Abzeichen, Avatare, Kästen und Statistik-Kacheln sind einfarbig.
- **Schrift:** Fließtext und Überschriften der Übersichtsseiten in **Inter** (OFL, selbst gehostet, nah an SF Pro).
  **JetBrains Mono** für Befehle, Terminal, Code, Marke und die kleinen Prompt-Zeilen (`$ ls module/`). Der Player
  behält seine Monospace-Überschriften.
- **Navigation:** schlichte Segment-Schaltfläche (wie in macOS): aktiver Punkt mit hellerer Fläche, keine Unterstreichung.
- **Kleine Details:** blinkender Block-Cursor hinter `~/shellcraft` (grün) bleibt das Markenzeichen. Keine
  Scanlines, keine Farbverläufe im Hintergrund. Tastenkürzel als „Keycaps“.
- **Jede Modul-Kachel hat oben eine kleine Szene** (HTML/CSS, kein echtes Terminal), die zeigt, was das Werkzeug
  kann – mit Augenzwinkern: Shell = die Dampflok aus `sl` fährt durch, grep = Logzeilen werden durchsucht und die
  Treffer leuchten auf, Git = Branch wächst und wird gemergt, Docker = Container landen und starten, Compose = Pakete
  laufen zwischen proxy/app/db, Make = build → test → deploy laufen nacheinander durch, SSH = Schlüssel wandert zum
  Server und das Schloss geht auf, WireGuard = Pakete durch einen Tunnel, systemd = Dienst läuft mit Herzschlag,
  Netzwerk = ping-Antworten mit Sonar. Im Ruhezustand steht ein aussagekräftiges Standbild; die Szene spielt einmal,
  wenn die Kachel ins Bild kommt, und läuft, solange die Maus darauf liegt. Das Lucide-Icon steht klein vor dem
  Modulnamen und groß im Kopf der Modulseite.
- **Weitere Animationen:** gestaffeltes Einblenden beim Laden, ein weiches Licht, das beim Überfahren der
  Maus folgt, Fortschrittsringe laufen beim Laden voll,
  die empfohlene Kachel hat einen langsam umlaufenden, hellen Lichtrand (kein Pulsieren, kein Neon). Alles mit
  `prefers-reduced-motion` abgeschaltet.
- **Icons:** Lucide über `ux_icon` wie im Rest des Hubs, je Modul ein Icon.

### Die Seiten

**Übersicht (`/shellcraft`)**

- Oben eine **Statusleiste** wie ein Shell-Prompt: Anzeigename, Level, XP-Balken bis zum nächsten Level,
  Streak-Flamme mit Zahl und ein **Tagesziel-Ring** (z. B. 10 Aufgaben pro Tag, füllt sich im Lauf des Tages).
- Darunter groß: **„Weiter, wo du warst“** (letzte offene Lektion) und **„Heute fällig: 7“** (Wiederholung), als die
  zwei Hauptknöpfe. Wer neu ist, sieht stattdessen „Los geht's: Shell-Grundlagen“.
- **Module als Kacheln** in einem Raster, in der empfohlenen Reihenfolge. Jede Kachel zeigt Icon, Name, Fortschrittsring, „3/5 Lektionen“ und einen kleinen Stern pro Lektion, die komplett in Kasten 5 liegt.
  Die empfohlene nächste Kachel ist hervorgehoben (umlaufender Lichtrand, Label „Empfohlen“). Nichts ist gesperrt.
- Rechts bzw. unten auf dem Handy: ein Kasten **Rangliste** (Top 5 der Woche, eigene Position) und zuletzt
  verdiente **Abzeichen**.

**Modul (`/shellcraft/{module}`)**

- Schlichter Kopf (Icon in gedeckter Modulfarbe) mit kurzer Beschreibung („Wozu brauche ich das im Homelab?“).
- Die Lektionen als **Pfad** von oben nach unten (Punkte, verbunden durch eine Linie): erledigt = gefüllt mit Häkchen,
  angefangen = halb, offen = leer. Neben jeder Lektion Dauer („~5 Min.“) und Anzahl der Aufgaben.

**Lektion (`/shellcraft/{module}/{lesson}`)** – das Herzstück

- **Vollbild-Fokus:** Die normale Kopfzeile verschwindet, oben nur eine schmale Leiste mit „✕ Beenden“, einem
  **segmentierten Fortschrittsbalken** (ein Segment je Schritt, grün/rot gefärbt nach Ergebnis) und den XP dieser
  Lektion.
- **Ein Schritt pro Bildschirm**, mittig, maximal ~720 px breit. Wechsel zwischen Schritten mit kurzer
  Slide-Animation.
- **`explain`:** Text wie ein kleiner Artikel, Code-Beispiele als Terminal-Kästen mit Prompt und Ausgabe, Knopf
  „Weiter“.
- **`choice`:** große, anklickbare Antwortkarten in Monospace, mit Tastenkürzeln **1–4**. Nach dem Antworten färbt sich
  die richtige Karte grün und die falsche rot, darunter die Erklärung (`explain`).
- **`command`:** eine einzelne **Prompt-Zeile** (`wolfgang@abyss:~$ ▌`), Eingabe mit Enter. Richtig: Zeile wird grün,
  kurze Ausgabe „✓“. Falsch: die Zeile **wackelt kurz**, Hinweis-Knopf leuchtet auf.
- **`terminal`:** ein richtiges kleines Terminalfenster mit Fenster-Punkten oben, Verlauf und Pfeiltasten. Die
  Ausgabe erscheint Zeile für Zeile mit minimaler Verzögerung, damit es „lebt“.
- **`fix`:** **CodeMirror 6** (entschieden 03.12.2026) über die Importmap, nur auf Lektionsseiten geladen: Syntaxfarben
  passend zur `language` der Aufgabe (YAML, Makefile, INI/wg0.conf, Dockerfile, Shell), Zeilennummern, Klammerpaare,
  Einrückung; in Makefiles fügt Tab einen echten Tab ein, Strg+Enter prüft. Farben schlicht im Shellcraft-Stil. Das
  Textfeld bleibt als Rückfall ohne JS und hält den Wert für die Live Component. Die
  geänderten Zeilen werden markiert. Nach dem Prüfen eine Diff-Ansicht „deine Lösung vs. Musterlösung“.
- **Feedback-Leiste unten** (wie bei Lern-Apps üblich): Nach jeder Antwort fährt sie von unten herein, grün mit „Richtig!
  +10 XP“ oder rot mit „Noch nicht ganz“ + Hinweis/„Lösung zeigen“. Enter geht immer zum nächsten Schritt.
- **Combo:** Mehrere richtige Antworten hintereinander zeigen einen kleinen Zähler „🔥 3 in Folge“.

**Lektionsende**

- Eigene Abschlussseite: großer Haken mit Animation, **XP zählen hoch**, Genauigkeit („8/9 beim ersten Versuch“),
  Streak (+1, mit Flammen-Animation, wenn heute der erste Abschluss war), neu verdiente Abzeichen fliegen ein.
  Einmal **dezentes Konfetti** bei einer perfekten Lektion.
- Zwei Knöpfe: „Nächste Lektion“ (empfohlen) und „Zur Übersicht“.

**Wiederholung (`/shellcraft/review`)**

- Gleicher Player wie die Lektion, gemischte Aufgaben aus allen Modulen, jede mit kleinem Modul-Label.
- Die **Leitner-Kästen sichtbar machen**: fünf Fächer nebeneinander mit Anzahl Karten. Nach jeder Antwort rutscht die
  Karte animiert ein Fach weiter bzw. zurück in Fach 1. Das macht das Prinzip ohne Erklärung verständlich.

**Rangliste (`/shellcraft/leaderboard`)**

- Umschalter „Diese Woche / Gesamt“. **Podest** für die Plätze 1–3 (Avatar = Initialen, einfarbig), darunter
  die Liste. Die eigene Zeile ist immer hervorgehoben, auch wenn man nicht in den Top 10 ist.

**Statistik (`/shellcraft/stats`)**

- **Aktivitäts-Heatmap** wie bei GitHub (letzte 6 Monate, Aufgaben pro Tag), Trefferquote je Modul als Balken,
  „schwächste Befehle“ (die am häufigsten falsch beantworteten Aufgaben) mit Link „jetzt üben“. Chart.js ist schon da,
  die Heatmap ist einfaches CSS-Grid.

### Motivation ohne Nerv

- **Level:** aus den XP berechnet (Kurve siehe oben), mit Titeln, die zum Thema passen:
  „Newbie“ → „Pipe-Lehrling“ → „Grep-Geselle“ → „Container-Kapitän“ → „Root“ (Endstufe).
- **Abzeichen** mit eigenem kleinen Icon und Text, z. B. „Erste Pipe“, „Rebase überlebt“, „7 Tage am Stück“,
  „Nachteule“ (Aufgabe nach Mitternacht), „Ohne Hinweis“ (Lektion ohne einen einzigen Hinweis).
- **Streak-Schutz:** Ein verpasster Tag pro Woche wird verziehen („Streak-Freeze“), damit ein Ausfall nicht alles
  kaputtmacht. **Sichtbar, aber dezent** (entschieden 03.12.2026): kleines Schild neben der Flamme in der Statusleiste,
  hell = diese Woche noch verfügbar, grau = verbraucht, Tooltip erklärt es. Springt er ein, steht einmal auf der
  Übersicht „Der Streak-Schutz hat deinen Streak gerettet“.
- Keine Push-Mitteilungen, keine Mails. Die Motivation entsteht beim Lernen selbst. **Einzige Ausnahme**
  (gewünscht 07.12.2026): das Popup „Fremdwort des Tages“, höchstens einmal am Tag und abschaltbar (siehe
  Bereich „Sprache“).

### Bedienung & Qualität

- **Komplett mit Tastatur bedienbar:** Enter = prüfen/weiter, 1–4 = Antwort, `h` = Hinweis, Esc = Lektion
  verlassen. Eine kleine Hilfe mit `?`.
- **Handy:** Alles funktioniert einhändig. Antwortkarten untereinander, Feedback-Leiste unten in Daumenhöhe. Im
  Terminal auf dem Handy eine Leiste mit Sonderzeichen über der Tastatur (`|`, `-`, `~`, `/`, `>`, `&`, Tab).
- **Animationen kurz** (150–300 ms) und mit `prefers-reduced-motion` abgeschaltet. Kein Ton.
- **Barrierefreiheit:** Richtig/falsch nie nur über Farbe (immer zusätzlich ✓/✗ und Text), Kontrast nach WCAG AA,
  Feedback über `aria-live` für Screenreader.
- **Schnell:** Ein Schrittwechsel braucht keinen Seiten-Neuaufbau (Live Component). Die Prüfung läuft auf dem
  Server, die Antwort kommt also in unter 100 ms zurück.

### Vorgehen

Bevor Phase 1 gebaut wird, entsteht ein **statischer Entwurf** der drei wichtigsten Ansichten (Übersicht,
Lektion mit `command`-Aufgabe und Feedback-Leiste, Lektionsende) als HTML-Seite zum Durchklicken. Erst wenn der
gefällt, wird er in Twig und SCSS umgesetzt.

## Datenmodell

Alles hängt an `App\Entity\User`. Inhalte haben keine Entities, nur String-IDs.

| Entity | Felder | Zweck |
| --- | --- | --- |
| `ShellcraftAttempt` | user, exerciseId, lessonId, answer (text), correct, usedHint, revealed, createdAt | Protokoll jeder Antwort; Quelle für Statistik und spätere Auswertungen |
| `ShellcraftCard` | user, exerciseId, box (1–5), dueAt, timesCorrect, timesWrong, lastAnsweredAt | Wiederholungsstand je Aufgabe; unique (user, exerciseId) |
| `ShellcraftLessonProgress` | user, lessonId, currentStep, completedAt, bestScore, perfect | Weitermachen an der letzten Stelle, schnelle Übersicht ohne Aggregation über Attempts |
| `ShellcraftProfile` | user (1:1), xp, streak, longestStreak, lastActiveDate, freezeUsedWeek, explainLevel, showOnLeaderboard, dailyGoal | Zähler für Kopfzeile, Startseite und Rangliste; gewählte Erklär-Stufe |

Für die Wochen-Rangliste bekommt `ShellcraftAttempt` zusätzlich `xp` (die für diese Antwort vergebenen Punkte), damit
sich die Woche per `SUM(xp) … WHERE createdAt >= Montag` berechnen lässt.

`ShellcraftAttempt` wächst mit der Zeit, bleibt bei ein paar Benutzern aber klein. Es gibt kein Aufräumen, es landet im
normalen DB-Backup.

## Aufbau im Hub

Wie die anderen Tools:

```
src/Tool/Shellcraft/
  Controller/ShellcraftController.php  # Übersicht, Modul, Lektion, Wiederholung, Rangliste, Statistik, Einstellungen
  Component/ShellcraftPlayer.php       # Live Component: spielt Lektionen und Wiederholung (alle Aufgabentypen)
  Content/                             # ContentRepository, LessonParser, Modelle (Module, Lesson, Step), Markdown, Validator
  Checker/                             # AnswerChecker + je Regel eine Klasse (Exact, Tokens, Regex, Contains)
  Service/                             # ProgressService (XP, Streak, Leitner), StatsService, BadgeService, LeaderboardService, Leveling
  Entity/ Repository/
  Command/ValidateContentCommand.php   # app:shellcraft:validate
templates/tool/shellcraft/
content/shellcraft/                         # die Inhalte (siehe oben)
tests/Tool/Shellcraft/                      # v. a. Checker und Leitner-Logik; dazu alle Beispiellösungen
```

- **Routen:** `/shellcraft` (Übersicht), `/shellcraft/{module}`, `/shellcraft/{module}/{lesson}`, `/shellcraft/review`, `/shellcraft/stats`
- **Zugriff:** `access_control` bekommt `^/shellcraft` mit `ROLE_USER`.
- **Startseite:** ein Eintrag in `SeedProjectsCommand` mit `requiresLogin: true` und z. B. Icon `lucide:terminal`.
- **Admin:** in EasyAdmin eine reine Übersicht, wer wie weit ist. Inhalte werden dort nicht bearbeitet, die liegen
  im Repo.
- **Frontend:** Die Lektion läuft als Live Component Schritt für Schritt ohne Neuladen. Das Terminal ist ein kleiner
  Stimulus-Controller (Eingabe, Verlauf, Ausgabe) und spricht mit der Component. Ein großes JS-Terminal wie xterm.js
  braucht es nicht.
- **Betrieb:** Es kommt nichts Neues dazu, also kein Worker, kein Container, kein Caddy-Eintrag. Es gibt nur neue
  Migrationen, und das Backup sichert alles schon mit.

## Benutzer & Registrierung

Shellcraft braucht normale Benutzerkonten. Bisher gab es nur Admins (`app:admin:create-user`), deshalb kommt vorab:

- **`/register`** mit Anzeigename, E-Mail, Passwort (mind. 10 Zeichen) und **Einladungscode**. Der Code ist ein
  gemeinsamer Wert aus der Umgebung (`REGISTRATION_CODE`, in Prod Komodo-Secret `HUB_REGISTRATION_CODE`). Ist er
  leer, ist die Registrierung geschlossen. Keine Bestätigungsmail, der Hub verschickt keine Mails.
- **Anzeigename** (`User.displayName`, eindeutig): öffentlicher Name, z. B. in der Rangliste und oben in der
  Kopfzeile. Ältere Konten ohne Namen zeigen den Teil der E-Mail vor dem @.
- Nach dem Login landen normale Benutzer auf der Startseite statt im Admin (vorher: 403).
- In EasyAdmin lassen sich Benutzer weiter anlegen und bearbeiten; das Passwort wird dabei gehasht.
- **Gäste-Kachel** (entschieden 03.12.2026): Gäste sehen auf der Hub-Startseite eine Shellcraft-Kachel „Mit
  Einladungscode mitmachen“, die zu Anmelden/Registrieren führt (bei geschlossener Registrierung nur zum Login).
  Angemeldete sehen weiter die normale Kachel.

## Module (erste Liste)

Jede Lektion hat 5–10 Aufgaben, Fokus auf das, was im homelab wirklich vorkommt. In Klammern die Modul-ID.

1. **Shell-Grundlagen** (`shell`): Navigation, Dateien, Rechte, Pipes & Umleitungen, Variablen, `&&`/`||`, Globbing
2. **Text durchsuchen & bearbeiten** (`text`): grep, find, sed, awk, cut/sort/uniq, xargs, jq
3. **Git** (`git`): Status/Log/Diff, Branches, Rebase vs. Merge, Stash, Konflikte, Reset & Reflog („Rettung“)
4. **Docker** (`docker`): Images/Container, `ps`/`logs`/`exec`, Volumes, Netze, Aufräumen
5. **Docker Compose** (`compose`): Aufbau einer `compose.yaml`, Ports/Volumes/Netze, `depends_on`/Healthchecks,
   Overrides, `.env`; viele `fix`-Aufgaben
6. **Makefiles** (`make`): Targets, Abhängigkeiten, `.PHONY`, Variablen, Tabs vs. Leerzeichen
7. **SSH** (`ssh`): Schlüssel, `~/.ssh/config` und Aliase, Tunnel, `scp`/`rsync`
8. **WireGuard** (`wireguard`): `wg0.conf` lesen und schreiben, `AllowedIPs`, `wg show`, typische Fehler
9. **systemd & Logs** (`systemd`): `systemctl`, `journalctl`, Timer
10. **Netzwerk-Diagnose** (`network`): `ip`, `ss`, `curl`, `dig`, `ping`/`traceroute`

## Bereich „Wissen“ (entschieden 03.12.2026)

Neben den Terminal-Modulen gibt es einen **eigenen Bereich „Wissen“**: Lektionen, in denen man nichts ausführt,
sondern ein Konzept versteht – „wie funktioniert das eigentlich?“. Gleiche Mechanik wie überall (vier
Erklär-Stufen, XP, Streak, Leitner-Wiederholung, Rangliste), aber eigene Aufgabentypen für Abläufe und Begriffe.

**Auf der Übersicht** eine zweite Reihe „Wissen“ unter den Terminal-Modulen, mit eigener Überschrift im Prompt-Stil
(z. B. `$ man wissen`) und eigenen Kachel-Szenen (OAuth: ein Schlüssel wandert vom Login-Server zur App). In
`modules.yaml` bekommt jedes Modul ein Feld `area: terminal | wissen` (Standard `terminal`). Wiederholung und
Statistik mischen beide Bereiche; die empfohlene Reihenfolge gilt je Bereich.

**Neue Aufgabentypen** (zusätzlich zu `choice`/`predict`, die hier die meiste Arbeit machen):

| Typ | Was der Lernende tut | Wie geprüft wird |
| --- | --- | --- |
| `flow` | klickt sich durch einen animierten Ablauf (Akteure als Spalten, Nachrichten als Pfeile); optional hält der Ablauf an einer Stelle an und fragt „Was kommt als Nächstes?“ | ohne Frage wie `explain`; mit Frage wie `choice` |
| `order` | bringt Schritte in die richtige Reihenfolge (Ziehen oder Tastatur: auswählen + ↑/↓) | Reihenfolge exakt; Teilpunkte nicht, aber die Rückmeldung zeigt, ab wo es falsch war |
| `match` | ordnet Begriffe einander zu (Rolle ↔ Beispiel, Begriff ↔ Erklärung) | alle Paare richtig |
| `spot` | klickt in einer Konfiguration, einem Log oder einem Ablauf die Stelle an, die falsch oder gefährlich ist | richtige Zeile bzw. richtiger Schritt |

Alle vier sind komplett mit Tastatur bedienbar und funktionieren auf dem Handy (Antippen statt Ziehen).

**Pilot: Paket „Wer bist du, was darfst du?“** (Modul `identity`), aufeinander aufbauend:

1. **Sessions & Cookies** – wie sich ein Server merkt, dass du angemeldet bist; Cookie-Flags (`HttpOnly`, `Secure`,
   `SameSite`), CSRF und warum der Hub stateless CSRF nutzt.
2. **OAuth 2** – Erlaubnis statt Passwort weitergeben. Stufe 1: der Parkservice-Schlüssel (startet das Auto, öffnet
   aber nicht den Kofferraum). Stufe 2: die vier Rollen und der Ablauf mit Code und Token, Scopes. Stufe 3: warum
   erst ein Code (Front- vs. Back-Channel), Refresh-Token, **OAuth ist Erlaubnis, keine Anmeldung**. Stufe 4: PKCE,
   `state`, warum der Implicit Flow tot ist (OAuth 2.1), exakte `redirect_uri`. Aufgaben: `flow` durch den Ablauf mit
   „Was kommt als Nächstes?“, `order` der Schritte, `match` der Rollen am Beispiel „Mit Google anmelden“, `spot` einer
   `redirect_uri` mit Wildcard.
3. **OpenID Connect & JWT** – „Wer bist du?“ mit ID-Token; Aufbau eines JWT, was man prüfen muss (Signatur über
   JWKS, `iss`, `aud`, `exp`), `predict`: „Läuft dieser Token noch?“.

**Weitere Wissens-Module** (Themen gesammelt, Reihenfolge später):

- **Linux-Systemaufbau** (`linux`): wofür welcher Ordner da ist (`/etc`, `/var`, `/var/log`, `/home`, `/usr`, `/opt`,
  `/srv`, `/tmp`, `/proc`, `/dev`, `/boot`), „alles ist eine Datei“, Benutzer, Gruppen und Rechte, Prozesse und
  Signale, der Bootvorgang bis systemd, Pakete. Passt auch für gemischte Aufgaben („Wo liegt die Caddy-Konfiguration?“).
- **Kryptografie ohne Mathe**: Verschlüsseln vs. Hashen vs. Signieren, Public-Key-Prinzip (SSH, WireGuard),
  Passwort-Hashing (bcrypt/argon2, Salt), 2FA, TOTP, Passkeys.
- **TLS & Zertifikate**: Vertrauenskette, Let's Encrypt/ACME, was Caddy automatisch macht.
- **Netzwerk-Konzepte**: DNS (Records, TTL, Auflösung), IP, Subnetze, CIDR (für `AllowedIPs`), NAT und
  Portweiterleitung, HTTP (Methoden, Statuscodes, Header, Caching), Reverse Proxy, CORS.
- **Betrieb**: Container vs. VM (Namespaces, cgroups), Backups nach 3-2-1, Secrets-Verwaltung, Logs und Monitoring.
- **Software**: Symfony-Request-Lebenszyklus, ORM und Migrationen, Datenbank-Indizes und Transaktionen, Caching,
  Queues/Messenger, Git-Interna (Objekte, warum ein Commit ein Schnappschuss ist).
- **Muster in der Software-Entwicklung** (`patterns`, Wunsch vom 08.12.2026): Entwurfsmuster, SOLID,
  Architekturmuster und Anti-Muster in PHP – eigener Abschnitt weiter unten.

## Bereich „Mathe“ (Wunsch vom 05.12.2026)

Wunsch: ein Modul für **Oberstufen-Mathe, um wieder fit zu werden**. Claude hat dazu selbst entschieden (Rückfragen
nur zum Niveau, siehe `rueckfragen.md`):

- **Eigener dritter Bereich** `area: mathe` mit eigener Reihe auf der Übersicht (`$ bc -l`, der Rechner der Shell),
  gleiche Mechanik wie überall: vier Erklär-Stufen, XP, Streak, Wiederholung, Rangliste. Die Übersicht bekommt
  oben Sprungmarken „Terminal · Wissen · Mathe“, damit niemand an zehn Terminal-Kacheln vorbeiscrollen muss.
- **Formeln in LaTeX** wie bei Pandoc: `$x^2$` im Text, `$$…$$` als Block. Gezeichnet im Browser mit **KaTeX**
  (selbst gehostet unter `assets/lib/katex/`, MIT, wird nur geladen, wenn eine Seite Formeln hat). `$HOME` und
  „5 $“ bleiben Text, `\$` ist immer ein Dollarzeichen.
- **Neuer Aufgabentyp `number`:** Ergebnis eintippen statt ankreuzen – das ist beim Rechnen das Eigentliche.
  Die Eingabe darf rechnen (`3/4`, `sqrt(2)`, `2pi`, `1,5`), mehrere Lösungen mit `;` (`x = 2; x = -3`,
  Reihenfolge egal). Enthält die Musterlösung `x`, wird ein **Term** verlangt und an mehreren Stellen verglichen –
  `3x^2 - 2` und `-2 + 3x²` sind beide richtig. Unlesbares („2, 3“) zählt nicht als Fehlversuch, sondern bekommt
  einen Hinweis. Optional `tolerance` (für Gerundetes) und `unit`.
- **Funktionsgraphen** (`graph:` an `explain`, `choice` und `number`): auf dem Server als SVG gezeichnet, mit
  Raster, Achsen, bis zu drei Kurven mit Namen, Punkten und einer markierten Fläche (Integral).
- **Antworttexte mit Formeln:** Im Bereich Mathe dürfen Optionen, `order`- und `match`-Einträge Formeln enthalten.
- **Ohne Taschenrechner:** Zahlen in Aufgaben sind so gewählt, dass man sie im Kopf oder auf Papier schafft – so wie
  im hilfsmittelfreien Teil des Abiturs.

**Module** (Abitur-Stoff, in dieser Reihenfolge; Grundkurs-Niveau, Leistungskurs-Themen in Stufe „Experte“):

1. **Werkzeugkasten** (`algebra`): Bruchrechnen, Potenzen und Wurzeln, Gleichungen (pq/abc-Formel), Logarithmus,
   Rechentricks (Kürzen, binomische Formeln rückwärts, Wurzeln vereinfachen, Potenzschreibweise)
2. **Funktionen** (`functions`): linear, quadratisch, Potenz-, Exponential- und Sinusfunktionen, Verschieben und
   Strecken, Nullstellen
3. **Ableitungen** (`derivative`): Änderungsrate und Tangente, Ableitungsregeln, Kurvendiskussion, Extremwerte
4. **Integrale** (`integral`): Fläche als Summe, Stammfunktionen, Hauptsatz, Flächen zwischen Kurven
5. **Vektoren & Geometrie** (`vectors`): Vektoren, Skalarprodukt, Geraden und Ebenen, Lagebeziehungen, Abstände
6. **Stochastik** (`stochastics`): Baumdiagramme, bedingte Wahrscheinlichkeit, Binomialverteilung, Erwartungswert

Erste Lektionen: Werkzeugkasten 1–4 (Potenzen & Wurzeln, Gleichungen, Logarithmus, Rechentricks), Ableitungen 1–2
(Steigung, Regeln). Weitere folgen auf Zuruf.

**Termaufgaben und Umformen:** Der Typ `number` vergleicht Terme nur nach ihrem Wert. Bei „vereinfache …“ würde
deshalb auch die unveränderte Aufgabe als richtig gelten. Umform-Aufgaben fragen darum nach etwas, das erst nach dem
Umformen sichtbar wird (Kürzungszahl, fehlendes Glied, Wert an einer Lücke), oder nutzen choice/match/spot.

**Stufen-Untertitel je Bereich:** Die kurzen Texte unter den vier Stufen (`Lesson::LEVEL_HINTS`) gibt es je
Bereich – Mathe und Wissen sprechen nicht mehr vom Terminal.

## Bereich „Sprache“: Fremdwörter (Wunsch vom 07.12.2026)

Wunsch: den eigenen Wortschatz mit **nützlichen Fremdwörtern** erweitern (Auslöser: „diffamieren“ fiel wieder ein).
Das soll ein normales Modul sein, das man jederzeit üben kann, aber auch **immer wieder von selbst auftauchen**.
Claude hat dazu entschieden:

- **Vierter Bereich** `area: sprache` mit eigener Reihe auf der Übersicht (`$ dict fremdwörter`) und dem Modul
  **Fremdwörter** (`words`). Gleiche Mechanik wie überall: vier Erklär-Stufen, XP, Streak, Leitner-Wiederholung,
  Rangliste. Die Lektionen sind **Themenpakete mit je acht Wörtern** (Streiten & Reden, Auftreten & Charakter,
  Denken & Argumentieren, Arbeit & Alltag, Gefühle & Reaktionen, Stilmittel). **Weitere Wörter wählt Claude selbst**
  (entschieden 07.12.2026) nach dem Muster „diffamieren“: gehobene Wörter, die man schon oft gehört hat, deren
  Bedeutung einem aber immer wieder entfällt – keine exotischen Raritäten. Eigene Wünsche kommen dazu.
- **Erklär-Stufen** im Bereich Sprache: 1 = die Wörter in Alltagssprache, 2 = Bedeutung mit Beispielsatz,
  3 = Herkunft, Wortfamilie und Verwechslungsgefahr, 4 = Ton, Feinheiten und wann man es besser lässt.
- **Zwei neue Aufgabentypen:**

| Typ | Was der Lernende tut | Wie geprüft wird |
| --- | --- | --- |
| `cloze` | Lückentext: wählt aus vier Möglichkeiten das Wort, das in die Lücke passt (`___` markiert die Lücke) | wie `choice` |

  **Nichts wird getippt** (entschieden 08.12.2026): Freitext-Aufgaben („formuliere selbst einen Satz“) gibt es
  nicht, auch der Lückentext ist eine Auswahl. Bedeutung und Gebrauch prüfen `choice` („Was heißt …?“, „Welcher
  Satz benutzt es richtig?“), `match` (Wort ↔ Bedeutung) und `cloze` (Wort in den Satz einsetzen).
- **Popup „Fremdwort des Tages“** – die Ausnahme von „keine Pop-ups“:
  - **Höchstens einmal am Tag** (Kalendertag Europe/Berlin, wie Streak und Tagesziel): beim ersten Aufruf einer
    Shellcraft-Seite mit Statusleiste (Übersicht, Modul, Statistik, Rangliste), nie mitten in einer Lektion.
    **Nur in Shellcraft**, nicht auf der Hub-Startseite; einmal am Tag bleibt (beides bestätigt 07.12.2026).
    Einmal am Tag passt zum Rhythmus von Streak und Wiederholung; öfter würde nerven.
  - Entfällt, wenn man heute schon eine Fremdwort-Aufgabe beantwortet hat, und lässt sich in der Statistik
    (Einstellungen) abschalten. Gemerkt wird es im Profil (`wordPopup`, `wordPopupOn`), also auf allen Geräten.
  - **Die Aufgabe wird direkt im Popup gelöst** (derselbe Player, kompakt). Danach: „Mehr Fremdwörter“ oder
    schließen.
  - **Auswahl:** zuerst eine fällige Fremdwort-Karte (Leitner), sonst ein neues Wort – dabei zuerst
    Bedeutungsfragen (`choice`, `match`), damit man ein Wort kennenlernt, bevor man es einsetzen muss –, sonst eine
    zufällige Übung des Tages (ohne XP, weil nicht fällig).
- **Seite „Fremdwörter üben“** (`/shellcraft/wort`): fünf Aufgaben nach derselben Auswahl, im normalen Player.
  Erreichbar aus dem Popup und von der Modulseite.

## Bereich „Natur“: Naturwissenschaft als Allgemeinbildung (Wunsch vom 07.12.2026)

Wunsch: Allgemeinbildung in den Naturwissenschaften – von „Wie funktioniert ein Akku?“ und Säure-Base-Reaktionen
bis zur Relativitätstheorie, den Elementarteilchen und den vier Grundkräften. Immer mit einem **guten Beispiel aus
dem Alltag** und gern mit **Animationen**. Hintergrund: Biologie-Studium, Interesse an allen Naturwissenschaften.
Claude hat dazu entschieden:

- **Fünfter Bereich** `area: natur` mit eigener Reihe auf der Übersicht (`$ whatis universum`). Gleiche Mechanik
  wie überall (vier Erklär-Stufen, XP, Wiederholung). Erste Module: **Physik** (`physics`) und **Chemie**
  (`chemistry`); Biologie folgt, wenn das Niveau geklärt ist (siehe `rueckfragen.md`, N1).
- **Erste Lektionen:** Physik 1 *Die vier Grundkräfte*, Physik 2 *Elementarteilchen*, Physik 3
  *Relativitätstheorie*, Chemie 1 *Säuren und Basen*, Chemie 2 *Wie ein Akku funktioniert*.
- **Jede Erklärung hängt an einem Alltagsbeispiel** (der Stuhl, durch den man nicht fällt; GPS, das ohne
  Relativitätstheorie täglich kilometerweit danebenläge; Natron gegen Sodbrennen; der Handy-Akku beim Laden).
- **Animationen:** neues optionales Feld `anim:` an `explain` und `choice`. Es nennt eine fertige Szene aus
  `templates/tool/shellcraft/anims/` (HTML/CSS wie die Kachel-Szenen, kein JS, läuft in Schleife, mit
  `prefers-reduced-motion` angehalten). Erste Szenen: `forces` (vier Kräfte nebeneinander), `standard-model`
  (Teilchen-Tabelle baut sich auf), `light-clock` (Lichtuhr: ruhend vs. bewegt → Zeitdilatation), `proton-hop`
  (ein Proton springt von der Säure zum Wasser), `ph-scale` (pH-Skala mit Alltagsbeispielen), `battery`
  (Lithium-Ionen und Elektronen beim Entladen). `validate` kennt die Liste und meldet Tippfehler.
- **Aufgaben:** vor allem `choice`, `match`, `order` (z. B. Kräfte nach Stärke), `cloze` (Fachbegriffe) und
  `number` für kleine Rechnungen im Kopf (pH-Wert, Zeitdilatation, Wattstunden). Formeln wie im Bereich Mathe.
- **Weiter nach Claudes Plan** (entschieden 07.12.2026, „mach weiter, wie du meinst“): Physik 4
  *Quantenmechanik*, Physik 5 *Thermodynamik und Entropie*, Physik 6 *Halbleiter und Transistor*, dann
  **Biologie auf Studiumsniveau** mit dem, was seit dem Studium dazugekommen ist: Biologie 1 *CRISPR und
  Genom-Editierung*, Biologie 2 *mRNA-Impfstoffe und das Immunsystem*. Stufe 1–2 bleiben verständlich für alle,
  Stufe 3–4 gehen in Mechanismen und Forschungsstand. Neue Szenen: `double-slit`, `entropy`, `transistor`,
  `crispr`, `mrna`.
- **Strom und Elektromagnetismus** (Wunsch vom 08.12.2026: „Ich wüsste auch gerne wie Strom funktioniert. Wie
  Elektromagnetismus. Oder Induktion“): zwei neue Lektionen, Physik 7 *Strom – Spannung, Widerstand, Leistung*
  und Physik 8 *Magnetismus und Induktion*. Physik 7 geht vom Wassermodell über das Ohmsche Gesetz und
  `P = U · I` zu Reihe/parallel, Wechselstrom und Hochspannung und endet bei Sicherung, FI und dem Vogel auf der
  Leitung – also beim praktischen Nutzen im Haus. Physik 8 führt von Feldlinien über Ørsted und die Lorentzkraft
  zur Induktion, zu Generator und Transformator und schließt mit Maxwell: Licht ist dieselbe Welle wie das
  WLAN. Rechnen als `number` (I = U/R, kWh, Windungsverhältnis), sonst `choice`, `match`, `order`, `cloze`.
  Neue Szenen: `current-flow`, `water-circuit`, `ohm-triangle`, `power-bars`, `series-parallel`, `ac-grid`,
  `rcd`, `mag-field`, `oersted`, `motor`, `induction`, `transformer`, `em-wave`.
- **Bilder in allen Physik-Lektionen** (Wunsch vom 08.12.2026: „Grade sitze ich an Physik. Da ist auch sehr wenig
  erklärt und auch nichts mit Bildern“): Jeder Erklärschritt der sechs bestehenden Physik-Lektionen hat jetzt ein
  Bild (34 neue Szenen), und wo eine Aufgabe etwas abfragte, das vorher nirgends erklärt war (Beta-Zerfall,
  Antimaterie, Confinement, E = mc², Gravitationswellen, Zwillingsparadoxon, Unschärfe, Tunneln, Verschränkung,
  Carnot, Dotieren, LED/Solarzelle, NAND), steht jetzt ein eigener Erklärschritt davor.

## Naturwissenschaft als Führung, Fragen als Bonus (entschieden 09.12.2026)

Wunsch: „Es soll bei diesen ganzen Naturwissenschaften (bis auf Mathe) vielmehr erklärt als gefragt werden. Da
sollen die Fragen quasi nur nen Bonus sein. Ich möchte stattdessen dort den Fokus auf ne spannende Führung durch
das Thema haben.“ Das ändert die Form der Lektion in allen Natur-Bereichen:

- **Eine Lektion ist eine Führung.** Erst die ganze Führung (nur Erklärschritte, jeder mit Bild), dann – gesammelt
  am Ende – die Aufgaben als **Bonusfragen**. Nichts unterbricht die Erzählung mehr.
- **Die Lektion ist abgeschlossen, wenn die Führung durch ist.** Ab der ersten Bonusfrage steht in der
  Rückmeldeleiste „Lektion abschließen“; XP, Streak, Abzeichen und die Lektion selbst gelten als erledigt. Wer
  Fragen beantwortet, bekommt die XP und die Leitner-Karten wie immer dazu – wer sie liegen lässt, verliert
  nichts außer dem Abzeichen „perfekt“ und findet sie beim nächsten Öffnen wieder.
- **Technisch** hängt das am Bereich, nicht an der Lektion: `Module::TOUR_AREAS` (heute `natur`, später `technik`
  und `menschen`). Der Player kennt dazu `bonusStart` (ab welchem Schritt die Fragen beginnen), zeigt im
  Krümelpfad „Führung 4/9“ bzw. „Bonus 2/7“, dimmt die Bonus-Segmente im Fortschrittsbalken und blendet beim
  Übergang einen Hinweis ein. Auf der Modulseite steht „~6 Min. Führung · 9 Bonusfragen“.
  `app:shellcraft:validate` erzwingt die Form: In einem Führungs-Bereich darf kein Erklärschritt hinter einer
  Aufgabe stehen.
- **Mathe bleibt wie es ist** (ausdrücklich ausgenommen): Dort ist das Rechnen der Zweck, nicht die Erzählung.
  Terminal, Wissen und Sprache behalten ihre Lern-Strecke mit eingestreuten Aufgaben – beim Terminal ist das
  Mittippen der Sinn, bei Sprache das Einsetzen des Wortes.
- **Was eine gute Führung ausmacht** (Maßstab für alle neuen Natur-Lektionen):
  1. **Ein Einstieg, der etwas verspricht** – eine Frage, auf die man die Antwort wirklich wissen will.
  2. **Jeder Schritt ein Bild** und ein Gedanke, nicht drei. Lieber ein Schritt mehr als ein Absatz länger.
  3. **Zahlen, die man sich merkt** (10³⁶-mal schwächer, 0,1 mm/s, 38 Mikrosekunden am Tag) statt Formeln ohne
     Anschauung.
  4. **Geschichten, wo es sie gibt** – wer hat das gemessen, und was ging dabei schief? Das verbindet den Bereich
     später mit „Menschen“.
  5. **Ein Schluss, der Türen offen lässt:** was die Forschung heute nicht weiß.
  6. **Die Bonusfragen fragen nur, was die Führung erzählt hat** – sie sind Erinnerungsstützen, keine Prüfung.

## Bereich „Menschen“: große Namen, endlich mit Inhalt (Wunsch vom 08.12.2026)

Wunsch: „Bei vielen Leuten kennt man den Namen, weiß aber weder wofür sie wirklich berühmt sind, noch wofür sie
den Nobelpreis erhalten haben“ – und ausdrücklich **über die MINT-Fächer hinaus**: „auch große Autoren, Politiker
und so weiter. Halt Leute, die die Welt verändert haben.“ Claude hat dazu entschieden (noch nicht umgesetzt):

- **Sechster Bereich** `area: menschen` mit eigener Reihe auf der Übersicht (`$ whois einstein`, Untertitel
  „Namen, die jeder kennt – und endlich auch, wofür“). Nobelpreisträger und die übrigen großen Namen kommen in
  **einen** Bereich statt in zwei: Es ist dieselbe Frage („wer war das, und was hat es verändert?“), und sieben
  Reihen auf der Übersicht sind genug.
- **Module** (in dieser Reihenfolge):
  1. **Nobelpreise** (`nobel`) – das Kernmodul, acht Pakete: *Der Preis selbst* (Nobels Testament, warum ein
     Dynamit-Erfinder einen Friedenspreis stiftet, die sechs Preise, höchstens drei Personen, nie posthum, kein
     Preis für Mathematik → Fields-Medaille), *Physik*, *Chemie*, *Medizin*, *Literatur*, *Frieden*,
     *Wirtschaft – der Preis, der keiner ist* (Sveriges Riksbank, 1968), *Die Übergangenen*.
  2. **Literatur** (`writers`) – Autoren jenseits des Nobelpreises und was ihre Bücher ausgelöst haben
     (Shakespeare, Goethe, Dostojewski, Orwell, Kafka, Austen, Cervantes, Christie).
  3. **Politik und Macht** (`power`) – Lincoln, Bismarck, Gandhi, Mandela, Rosa Parks, Gorbatschow, Brandt und
     die Gegenseite; nüchtern, mit Folgen statt Anekdoten.
  4. **Denker** (`thinkers`) – Philosophie, Ökonomie, Psychologie: Sokrates bis Kant, Marx, Adam Smith, Keynes,
     Freud, Darwin, Hannah Arendt, Simone de Beauvoir.
  Später denkbar: *Musik und Kunst*, *Erfinder und Unternehmer*, *Entdeckerinnen und Ärzte*.
- **Ein Paket = fünf Namen** (wie die Acht-Wort-Pakete bei den Fremdwörtern): ein Einstiegsschritt, fünf
  Erklärschritte mit je einem Steckbrief-Bild, danach 8–10 Aufgaben. So bleibt eine Lektion unter zehn Minuten.
- **Das Kernmuster „bekannt für ≠ Preis für“.** Jeder Steckbrief hat vier Zeilen: *Name und Jahre* · *Wofür man
  den Namen kennt* · *Wofür es den Preis gab* · *Was danach anders war*. Die Signatur-Aufgabe ist ein `choice`
  „Wofür bekam X den Nobelpreis?“, bei dem die **falschen** Antworten genau das Berühmte sind. Vorrat an Fällen,
  die wirklich überraschen: Einstein 1921 für den **Photoeffekt**, nicht für die Relativitätstheorie · Marie
  Curie als einzige in zwei Naturwissenschaften (Physik 1903, Chemie 1911) · Röntgen als Erster 1901, der auf
  jedes Patent verzichtete · Feynman für die QED, nicht für seine Bücher · Fritz Haber für Ammoniak – „Brot aus
  Luft“, und im selben Leben das Giftgas · Linus Pauling mit zwei Preisen (Chemie, Frieden) · Barry Marshall,
  der die Bakterien selbst trank · Katalin Karikó 2023 für die mRNA-Technik, nach Jahren der Ablehnung ·
  Bob Dylan 2016 und der Streit, ob Lieder Literatur sind.
- **Die Übergangenen** sind ein eigenes Paket, nicht eine Fußnote: Rosalind Franklin (DNA-Struktur, starb vor der
  Vergabe), Lise Meitner (Kernspaltung, der Preis ging an Hahn), Jocelyn Bell Burnell (Pulsare, der Preis ging
  an den Doktorvater), Mendelejew (Periodensystem), Gandhi (fünfmal nominiert, nie ausgezeichnet), Stephen
  Hawking (der bekannteste Physiker ohne Nobelpreis – und warum: der Preis braucht Messungen).
- **Keine Porträts.** Keine Fotos (Rechte) und keine gezeichneten Gesichter – die Bilder zeigen die **Leistung**:
  die Steckbrief-Karte, ein Zeitstrahl und das Diagramm der Entdeckung. Viele davon gibt es schon im
  Natur-Baukasten (`double-slit`, `emc2`, `gps-clock`, `band-gap`, `crispr`, `mrna`), sie werden
  wiederverwendet.
- **Zwei neue Grundelemente im Diagramm-Baukasten**, gemeinsam mit dem Bereich Technik genutzt: `.sc-dia__card`
  (die Steckbrief-Karte mit Kopfzeile und zwei gegenübergestellten Zeilen) und `.sc-dia__time` (Zeitstrahl mit
  Marken). **Keine neuen Aufgabentypen** – `choice`, `match`, `order` und `cloze` reichen, der Player bleibt
  unangetastet.
- **Jahreszahlen werden nie abgetippt.** Chronologie prüft `order` auf dem Zeitstrahl („sortiere nach Jahr“),
  alles andere `choice` (wofür der Preis kam, was vorher galt), `match` (Person ↔ Entdeckung, Person ↔ Fach)
  und `cloze` (Begriffe im Satz).
- **Haltung:** keine Heldenverehrung und keine Trivia-Fragen („wo geboren?“). Zu jedem Namen steht, **was vorher
  galt und was danach anders war**. Bei strittigen Personen (Haber, Shockley, Lenard, Kissinger) stehen die
  Folgen daneben; Stufe 4 heißt dort „was der Preis nicht entschuldigt“. Lebende Privatpersonen werden nicht
  bewertet, Zeitgeschichte nur mit Abstand (Faustregel: die Wirkung muss zwanzig Jahre belegbar sein).
- **Erklär-Stufen** im Bereich Menschen: 1 = wer das war, in einem Satz, ohne Fachbegriffe; 2 = Leben, Werk und
  wofür der Preis kam; 3 = der Kontext – was vorher galt, was danach anders war; 4 = Streitfälle, Mitarbeitende
  im Schatten und was der Preis verschweigt.

## Bereich „Technik“: Geräte von innen (Wunsch vom 08.12.2026)

Wunsch: „Außerdem hätte ich gerne was zu so Sachen wie Anwendungen in der realen Welt: z. B. nen MRT und so.
Dafür brauchen wir auch ne Kategorie.“ Claude hat dazu entschieden (noch nicht umgesetzt):

- **Siebter Bereich** `area: technik` mit eigener Reihe (`$ whatis mrt`, Untertitel „Geräte, die jeder benutzt –
  von innen erklärt“). Eigener Bereich und kein Teil von „Natur“, weil die Richtung umgekehrt ist: Natur geht
  vom Prinzip zum Beispiel, Technik vom Gerät zum Prinzip.
- **Module** (in dieser Reihenfolge):
  1. **Medizintechnik** (`medtech`): **MRT** (der ausdrückliche Wunsch, also die erste Lektion), Röntgen und CT,
     Ultraschall, Pulsoximeter und EKG, PCR-Test, Defibrillator.
  2. **Geräte im Haus** (`home`): Mikrowelle, Induktionskochfeld, Kühlschrank und Wärmepumpe,
     Noise-Cancelling-Kopfhörer, Touchscreen und OLED, LED-Lampe.
  3. **Funk und Daten** (`signals`): WLAN und Mobilfunk, GPS, Glasfaser, Kamerasensor, SSD, warum ein Foto
     3 MB statt 70 MB groß ist.
  4. **Unterwegs** (`mobility`): Verbrennungsmotor, E-Auto und Akku, ABS und ESP, die Tragfläche, die Rakete.
  5. **Energie** (`energy`): Kraftwerk und die 50 Hz im Netz, Solaranlage, Windrad, Stromnetz und Blackout.
- **Feste Dramaturgie jeder Lektion**, damit sie nicht zur Gerätebeschreibung wird: *Das Problem* → *Der Trick* →
  *Der Aufbau im Bild* → *Was man davon im Alltag merkt* → *Grenzen und Mythen*. Beim MRT also: Weichteile sind
  im Röntgenbild unsichtbar → Wasserstoffkerne kreiseln im Magnetfeld und antworten auf einen Radiopuls → Magnet,
  Gradientenspulen, Empfangsspule → warum es so laut ist, warum nichts Metallisches mit hineindarf, warum eine
  Untersuchung zwanzig Minuten dauert → was ein MRT **nicht** kann (keine Knochen wie im CT, keine Strahlung, aber
  Tätowierungen können warm werden).
- **Mythen gehören dazu**, weil sie der häufigste Grund sind, warum Leute etwas falsch erinnern: die Mikrowelle
  macht Essen nicht radioaktiv, das MRT „strahlt“ nicht, „5G-Strahlung“ hat die falsche Energie zum Ionisieren,
  die Wärmepumpe erzeugt keine Wärme, sondern verschiebt sie.
- **Querverweise statt Wiederholung:** Jede Technik-Lektion nennt die Natur-Lektion, die dahintersteht (MRT →
  Physik 4 *Quantenmechanik* und Physik 8 *Magnetismus*, Wärmepumpe → Physik 5, LED und Solarzelle → Physik 6,
  GPS → Physik 3), erklärt das Nötige aber **trotzdem selbst**: Die Lern-Strecke gilt, es wird nichts
  vorausgesetzt.
- **Bilder überall**, gleicher Baukasten wie in Physik (`.sc-dia`, `.sc-sci__*`): für das MRT zum Beispiel Spins
  ungeordnet → im Feld ausgerichtet → Radiopuls kippt sie → Relaxation sendet das Signal → der Gradient macht
  daraus ein Schichtbild.
- **Rechnen** als `number` mit Alltagszahlen (1,5 Tesla gegen 50 Mikrotesla Erdfeld, 12 cm Wellenlänge in der
  Mikrowelle, Jahresverbrauch in kWh, Lichtlaufzeit zum Satelliten), sonst `choice`, `match`, `order`, `spot`
  („welches Teil darf nicht in den MRT-Raum?“), `cloze`.
- **Erklär-Stufen** im Bereich Technik: 1 = was das Gerät tut, mit einem Bild aus dem Alltag; 2 = der Trick, auf
  dem es beruht; 3 = Zahlen, Grenzen und typische Missverständnisse; 4 = die technischen Feinheiten und was
  daran heute noch Forschung ist.

## Muster in der Software-Entwicklung (auf der Liste, 08.12.2026)

Wunsch: „Setzt außerdem noch auf die Liste, dass ich was für Pattern in der Software-Entwicklung haben möchte.“
Steht bewusst **hinter** den beiden neuen Bereichen auf der Liste; geplant, noch nicht angefangen.

- **Kein eigener Bereich**, sondern ein Modul **`patterns`** im Bereich **„Wissen“**: Entwurfsmuster sind Wissen
  über Code, man führt nichts aus. Die Typen dafür gibt es längst – `spot` („welche Zeile verletzt das Muster?“),
  `fix` (Code umbauen), `match` (Muster ↔ Problem), `order` (Reihenfolge eines Refactorings).
- **Beispiele in PHP 8.4**, nicht in Pseudocode – in der Sprache, in der du sie wiedererkennst; die
  Architektur-Lektion zeigt echte Stellen aus diesem Repo (`ContentRepository`, der Player als Live-Komponente,
  die Services unter `src/Tool/Shellcraft/Service`).
- **Lektionen (Entwurf):** 1 *Warum Muster überhaupt* (Kopplung, Kohäsion, Muster als gemeinsame Sprache – und
  wann ein Muster schlimmer ist als das Problem) · 2 *Erzeugen* (Factory, Builder, Singleton und warum man es
  meidet) · 3 *Struktur* (Adapter, Decorator, Facade, Proxy) · 4 *Verhalten* (Strategy, Observer, Command, State,
  Template Method) · 5 *SOLID an echtem Code* · 6 *Architektur* (Repository, Service Layer, Ports & Adapters,
  CQRS, Event Sourcing – und wann das zu groß ist) · 7 *Muster, die Symfony dir schon schenkt* (DI-Container,
  Events, Doctrine-Repository, Messenger) · 8 *Anti-Muster* (God-Service, anämisches Modell, Service Locator,
  Flag-Parameter).
- Das alte Sammel-Thema „Software“ in der Liste der Wissens-Module geht darin auf.

## Phasen

**Vorab:** Registrierung mit Einladungscode und Anzeigename (siehe „Benutzer & Registrierung“).

**Phase 1 (MVP)** – erledigt

- Statischer Entwurf der Optik (siehe „Gestaltung & Spielgefühl → Vorgehen“), danach `_shellcraft.scss`, Schrift
  JetBrains Mono, Lektions-Player mit Feedback-Leiste, Lektionsende mit XP-Animation
- `ContentLoader` und `validate`, die Aufgabentypen `explain`, `choice`, `command` und die Prüfregeln `exact`,
  `tokens` und `regex`
- Lektionen abspielen, `ShellcraftAttempt`, `ShellcraftLessonProgress`, `ShellcraftProfile` mit XP und Streak und Level
- Übersicht mit Fortschritt je Modul und „Empfohlen als Nächstes“
- **Erste Lektionen schreiben**, parallel zum Bau oder direkt danach, damit es sofort etwas zum Ausprobieren gibt:
  Module 1 (Shell-Grundlagen) und 2 (Text durchsuchen & bearbeiten) mit je 2–3 Lektionen in `content/shellcraft/`.
  Sie dienen zugleich als Testdaten für `app:shellcraft:validate` und die Prüfregeln.

**Phase 2** – erledigt

- `terminal` (Szenario-Terminal) und `fix` (Editor)
- Leitner-Wiederholung mit `ShellcraftCard` und der Seite „Heute fällig“
- Statistikseite mit Heatmap, Abzeichen, Streak-Freeze, Tagesziel
- Rangliste (Woche und gesamt)
- Inhalt: Git, Docker, Compose

**Phase 3** – läuft (dazu: Lektionen für SSH, WireGuard, systemd, Netzwerk und weitere für Git/Docker/Compose/Make)

- ✅ Tab-Vervollständigung, nachsichtigeres Übungsterminal, sichtbarer Streak-Schutz, Gäste-Kachel, CodeMirror
  (05.12.2026)
- ✅ Bereich „Wissen“ mit Pilotpaket und Linux-Systemaufbau 1, Bereich „Mathe“ (05.12.2026)
- **Bereich „Wissen“ zuerst** (entschieden 03.12.2026, hat Vorrang vor den Terminal-Inhalten): `area` in
  `modules.yaml`, zweite Reihe auf der Übersicht, Aufgabentypen `flow`, `order`, `match`, `spot`, dann das
  Pilotpaket „Wer bist du, was darfst du?“ (Sessions & Cookies → OAuth 2 → OpenID Connect & JWT), danach
  Linux-Systemaufbau.
- ✅ (05.12.2026) **Danach neue Terminal-Lektionen in dieser Reihenfolge** (entschieden 03.12.2026): Git 2 (Branches, Merge vs. Rebase) und Git 3
  (Rettung: reset, reflog, stash) → Docker 2 (Volumes, Netze, Aufräumen) und Compose 2 (Healthchecks, Overrides,
  `.env`) → SSH 1 und systemd 1 → WireGuard 1 und Netzwerk 1. Claude schreibt, du liest gegen.
- Weitere Module (SSH, WireGuard, systemd, Netzwerk); jedes neue Modul bekommt eine eigene Szene in der Kachel
- **Homelab-Lektionen** (entschieden 03.12.2026): Lektionen aus dem, was im homelab wirklich läuft. Quelle ist das
  homelab-Repo (Inventar, compose-Dateien, Caddyfile, Komodo-Stacks, Makefiles) – nur lesen, nichts ausführen, keine
  Secrets in die Lektionen. Echte Namen, Ports und Pfade machen die Aufgaben greifbar.
- **Gegenlesen neuer Lektionen:** Claude legt die YAML-Dateien lokal an und liefert dazu eine kurze Liste „was neu ist,
  worauf achten“; du liest im Browser oder im Diff und committest selbst.
- Nicht geplant (03.12.2026): Inhalts-Auswertung für Admins, falsches Dateisystem fürs Terminal, echte Sandbox.
  Erst wieder aufgreifen, wenn die Szenario-Terminals an Grenzen stoßen.

**Phase 4 (Allgemeinbildung, entschieden 08.12.2026)** – geplant, noch nichts davon gebaut

In dieser Reihenfolge, weil es der Reihenfolge der Wünsche entspricht:

1. **Bereich „Menschen“**, zuerst das Modul Nobelpreise: *Der Preis selbst* → *Physik* → *Die Übergangenen*.
   Danach Chemie, Medizin, Literatur, Frieden, Wirtschaft; anschließend die Module Literatur, Politik und Macht,
   Denker.
2. **Bereich „Technik“**, zuerst **MRT** (der ausdrückliche Wunsch), dann Mikrowelle und GPS – eine Lektion je
   Modul, damit alle fünf Reihen sofort etwas zeigen.
3. **Modul „Muster in der Software-Entwicklung“** im Bereich Wissen.

**Was ein neuer Bereich im Code kostet** (einmal pro Bereich, alles klein): die Konstante in `Module::AREAS`, die
vier Stufen-Untertitel in `Lesson::LEVEL_HINTS`, ein Eintrag in der `areas`-Map in `index.html.twig` (Label,
Icon, Prompt-Zeile), die Module in `modules.yaml` – und je Modul eine Kachel-Szene in `_module_anim.html.twig`
(ohne Szene erscheint das große Icon, das ist der Rückfall). Übersicht, Statistik, Wiederholung, Rangliste und
die empfohlene Reihenfolge funktionieren ohne Änderung, weil sie über `Module::AREAS` laufen. Neue Aufgabentypen
braucht keiner der drei Pläne.

## Offene Fragen

Keine. Entschieden am 02.12.2026: Name Shellcraft, Registrierung mit Einladungscode, Rangliste ja, Reihenfolge frei
mit Empfehlung, Inhalte schreibt Claude auf Zuruf und du prüfst sie.

Entschieden am 03.12.2026 (aus `rueckfragen.md`): Tab-Vervollständigung wie Bash, unbekannte Terminal-Befehle kein
Fehlversuch, Rangliste bleibt Opt-out, Streak-Schutz dezent sichtbar, XP-Regeln und Level-Kurve bleiben, Gäste sehen
eine Shellcraft-Kachel mit „Mit Einladungscode mitmachen“, alle vier vorgeschlagenen Inhaltspakete kommen,
Tagesziel 10 bleibt, CodeMirror 6 kommt jetzt, eigener Markdown-Renderer bleibt, Homelab-Lektionen aus dem
homelab-Repo, neue Lektionen lokal mit Liste zum Gegenlesen, das schlichte Design mit Modul-Szenen passt.
Außerdem: eigener Bereich „Wissen“ mit den Typen `flow`/`order`/`match`/`spot`, Pilot „Wer bist du, was darfst
du?“ (Sessions → OAuth → OIDC/JWT), danach Linux-Systemaufbau; Wissen kommt vor den neuen Terminal-Lektionen.
