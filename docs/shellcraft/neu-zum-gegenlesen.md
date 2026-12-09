# Shellcraft – neu zum Gegenlesen (05.12.2026)

Was seit dem OAuth-Piloten dazugekommen ist und worauf du beim Durchklicken achten solltest. Nichts ist committet.
Offene Fragen stehen getrennt in [rueckfragen.md](rueckfragen.md).

Lokal ausprobieren: <http://localhost:8197/shellcraft> (`demo@shellcraft.local` / `shellcraft-demo`). Oben auf der
Übersicht springst du mit „Terminal · Wissen · Mathe“ direkt zu den Bereichen.

## Neue Lektionen

| Bereich | Lektion | Aufgaben | Worauf achten |
| --- | --- | --- | --- |
| Wissen | `identity/01-sessions` – Sessions und Cookies | 7 | Stufe 4 beschreibt die zustandslose CSRF-Prüfung des Hubs – stimmt das so, wie du es kennst? |
| Wissen | `identity/03-oidc-jwt` – OpenID Connect und JWT | 8 | `predict` mit Unix-Zeit (Rechnen im Kopf ok?) |
| Wissen | `linux/01-filesystem` – Wofür welcher Ordner da ist | 8 | Homelab-Bezug (`/opt`, `/srv`, `/var/lib/docker`) |
| Mathe | `algebra/01-powers` – Potenzen und Wurzeln | 10 | |
| Mathe | `algebra/02-equations` – Gleichungen lösen | 10 | pq-Formel; Substitution ist schon Stufe-3-Stoff |
| Mathe | `algebra/03-logarithms` – Logarithmus | 10 | eine Aufgabe mit Rundung (Toleranz 0,006) |
| Mathe | `functions/01-lines-parabolas` – Geraden und Parabeln | 8 | Graphen ablesen |
| Mathe | `derivative/01-slope` – Steigung und Ableitung | 8 | Graph mit Tangente, „Welche Kurve ist f'?“ |
| Mathe | `derivative/02-rules` – Ableitungsregeln | 10 | Term-Eingabe: probier ruhig andere Schreibweisen aus |
| Mathe | `integral/01-area` – Fläche und Stammfunktion | 8 | markierte Flächen im Graphen |
| Mathe | `stochastics/01-probability` – Wahrscheinlichkeit | 8 | Klassiker „falsch-positiver Test“ am Ende |
| Mathe | `vectors/01-basics` – Vektoren | 8 | Vektoren als Spalten in den Antwortkarten |
| Terminal | `git/02-branches` – Branches, Merge und Rebase | 9 | Konflikt im Editor lösen; Übungsterminal mit Fast-forward |
| Terminal | `git/03-rescue` – stash, reset, revert, reflog | 8 | Reflog-Rettung im Übungsterminal |
| Terminal | `docker/02-volumes-networks` – Volumes, Netze, Aufräumen | 8 | `prune`-Warnungen; Port nur auf 127.0.0.1 |
| Terminal | `compose/02-healthchecks-env` – Healthchecks, .env, Overrides | 8 | zwei fix-Aufgaben in der compose.yaml |
| Terminal | `ssh/01-keys-config` – Schlüssel, config, Tunnel | 8 | nutzt deinen Host-Alias `abyss` aus den bisherigen Lektionen |
| Terminal | `systemd/01-services-logs` – Dienste und Logs | 8 | Timer-Datei im Editor |
| Terminal | `wireguard/01-config` – wg0.conf und AllowedIPs | 8 | Beispiel-Adressen 10.8.0.0/24 und 192.168.1.0/24 – nicht dein echtes Netz |
| Terminal | `network/01-diagnosis` – Warum ist das nicht erreichbar? | 8 | 502 hinter Caddy im Übungsterminal |
| Wissen | `homelab/01-request-path` – Der Weg einer Anfrage | 7 | **echter Aufbau aus dem homelab-Repo** – bitte fachlich prüfen, und Rückfrage M2 |
- **Mathe, Werkzeugkasten 4 – Rechentricks: Kürzen und Umschreiben** (`content/shellcraft/algebra/04-tricks.yaml`,
  nachträglich am 06.12.): nur Faktoren kürzen, Teilen durch Brüche, binomische Formeln rückwärts und als
  Kopfrechentrick (98 · 102, 41²), Faktorisieren, Kürzen mit Variablen bis zum Grenzwert, Wurzeln vereinfachen und
  aus dem Nenner holen, Potenzschreibweise, quadratische Ergänzung, Prozent-Tausch. 14 Aufgaben.

## Neu in der Bedienung

- **Mathe-Eingabe (`number`):** Ergebnisse eintippen, auch als Rechnung (`3/4`, `sqrt(2)`, `2pi`, `1,5`). Mehrere
  Lösungen mit `;`. Terme (`3x^2 - 2`) werden an mehreren Stellen verglichen, Umformungen sind egal. Tippfehler wie
  `2, 3` zählen nicht als Fehlversuch, du bekommst einen Hinweis.
- **Tab-Vervollständigung** in Befehls- und Terminal-Aufgaben: erstes Wort = Befehle, danach Namen aus Aufgabe und
  Ausgaben. Zweimal Tab zeigt die Kandidaten. Auf dem Handy gibt es eine ⇥-Taste in der Zeichenleiste.
- **Übungsterminal nachsichtiger:** Fremde Befehle (`ls`, `rm …`) bekommen einen Hinweis und kosten keinen
  Versuch. Nur ein erkennbarer Lösungsversuch (gleicher Befehl bzw. Unterbefehl wie die Lösung) zählt.
- **Dateiname über dem Editor:** fix-Aufgaben können jetzt `file:` angeben (z. B. `.env`, `~/.ssh/config`).
- **CodeMirror** im Datei-Editor mit Syntaxfarben. **In Makefiles sind Tabs und Leerzeichen sichtbar** (Punkte =
  Leerzeichen). Das hilft beim Lernen, verrät aber in `make/01-basics` die Lösung schneller als vorher. Wenn dir
  das zu leicht ist, nehme ich die Markierung wieder heraus.
- **Streak-Schutz** als kleines Schild neben der Flamme: bereit, diese Woche verbraucht, oder gelb mit
  „Schutz aktiv“, wenn er gerade einen verpassten Tag überbrückt.
- **Gäste:** <http://localhost:8197/shellcraft/willkommen> (in einem privaten Fenster öffnen). Die
  Startseiten-Kachel zeigt jetzt für alle dorthin; Angemeldete werden direkt zur Übersicht weitergeleitet.

## Technik, kurz

- KaTeX liegt selbst gehostet in `assets/lib/katex/` (MIT-Lizenz) und wird nur geladen, wenn eine Seite Formeln hat.
- CodeMirror kam per `importmap:require` dazu. Dabei hat Symfony `importmap.php` in die kompakte Einzeilen-Form
  umgeschrieben, inhaltlich hat sich sonst nichts geändert.
- Neue Klassen: `src/Tool/Shellcraft/Math/` (`Expression`, `NumberAnswer`, `Graph`) und
  `Controller/ShellcraftWelcomeController.php`. Neue Tests: `tests/Tool/Shellcraft/MathTest.php` sowie Ergänzungen
  in den bestehenden Tests.
- Die Untertitel unter den vier Erklär-Stufen hängen jetzt vom Bereich ab (vorher sprachen auch Mathe-Lektionen
  von „nie ein Terminal gesehen“).
- `security.yaml`: eine zusätzliche Zeile, die `/shellcraft/willkommen` für Gäste öffnet.

## Vor dem nächsten Deploy

- `app:projects:seed` ausführen, damit die Shellcraft-Kachel auf die Willkommensseite zeigt und für Gäste sichtbar
  wird (bisher nur für Angemeldete).

## Fremdwörter (07.12.2026)

Neuer Bereich **„Sprache“** mit dem Modul **Fremdwörter** – Konzept: `concept.md` → „Bereich ‚Sprache‘“, Fragen:
`rueckfragen.md` → S1–S3. Lokal: <http://localhost:8197/shellcraft/words> (die Datenbank ist schon migriert).

| Paket | Wörter | Aufgaben |
| --- | --- | --- |
| `words/01-streit` – Streiten und Reden | diffamieren, polemisch, insinuieren, relativieren, süffisant, lapidar, eloquent, Euphemismus | 12 |
| `words/02-auftreten` – Auftreten und Charakter | ostentativ, prätentiös, affektiert, jovial, phlegmatisch, opportunistisch, integer, larmoyant | 12 |
| `words/03-denken` – Denken und Argumentieren | ambivalent, implizit, redundant, plausibel, Prämisse, Dilemma, kohärent, Paradoxon | 12 |
| `words/04-alltag` – Arbeit und Alltag | obsolet, pragmatisch, prekär, opportun, kolportieren, sukzessive, Usus, adäquat | 12 |
| `words/05-gefuehle` – Gefühle und Reaktionen | konsterniert, echauffieren, frappierend, lethargisch, indigniert, desillusioniert, empathisch, nonchalant | 12 |
| `words/06-stilmittel` – Stilmittel | Oxymoron, Hyperbel, Pleonasmus, Tautologie, Metapher, Anapher, Alliteration, Litotes | 12 |

Worauf achten:

- **Popup „Fremdwort des Tages“:** kommt beim ersten Aufruf einer Shellcraft-Seite am Tag (nicht in Lektionen),
  die Aufgabe löst du direkt darin. Zum erneuten Ausprobieren am selben Tag:
  `make console CMD="dbal:run-sql \"UPDATE shellcraft_profile SET word_popup_on = NULL\""`.
  Abschalten: Statistik → Einstellungen.
- **Stilmittel** (nachgereicht): das Paket mit „zum Sterben schön“ (Oxymoron). Pleonasmus vs. Tautologie wird
  auch in Lehrbüchern unterschiedlich abgegrenzt – Stufe 3 sagt das offen.
- **Lückentext (`cloze`):** Die Lücke ist so breit wie die Lösung – das ist ein kleiner Hinweis auf die Länge.
  Synonyme gelten teils auch (z. B. *schrittweise* statt *sukzessive*). Zu nachsichtig?
- **Eigener Satz (`write`):** prüft nur, ob das Wort vorkommt und ob es mindestens fünf Wörter sind; danach
  siehst du eine Musterantwort. Ob dein Satz gut ist, entscheidest du selbst. Dein Beispiel mit den kleinen Eiern
  ist die letzte Aufgabe in „Streiten und Reden“.
- **Inhalt fachlich:** Herkunftsangaben in Stufe 3 bitte mit einem kritischen Auge lesen – sie stimmen nach
  bestem Wissen, sind aber nicht aus einem Wörterbuch abgeschrieben.
- Neue Kachel-Szene: ein Wörterbuch-Eintrag zu *diffamieren* baut sich auf.

## Naturwissenschaft (07.12.2026)

Neuer Bereich **„Natur“** – Konzept: `concept.md` → „Bereich ‚Natur‘“, Fragen: `rueckfragen.md` → N1–N2.
Lokal: <http://localhost:8197/shellcraft/physics> und `/shellcraft/chemistry`.

| Lektion | Aufgaben | Animation | Worauf achten |
| --- | --- | --- | --- |
| `physics/01-forces` – Die vier Grundkräfte | 9 | `forces` | Stärke-Angaben sind Größenordnungen; die schwache Kraft wird je nach Quelle mit 10⁻⁶ bis 10⁻¹³ angegeben |
| `physics/02-particles` – Elementarteilchen | 9 | `standard-model` | Massen gerundet; „Higgs gibt nur ~1 % der Protonmasse“ |
| `physics/03-relativity` – Relativitätstheorie | 9 | `light-clock` | GPS-Zahlen (−7/+45/+38 µs), Myonen, zwei Rechenaufgaben mit γ |
| `chemistry/01-acids-bases` – Säuren und Basen | 9 | `proton-hop`, `ph-scale` | pH-Werte der Alltagsbeispiele sind typische Werte, keine Konstanten |
| `chemistry/02-battery` – Wie ein Akku funktioniert | 9 | `battery` | Anode/Kathode beim Laden (Stufe 4), Pflege-Tipp 20–80 % |

Die Animationen laufen in Schleife und stehen bei „Bewegung reduzieren“ still. Die Modul-Kacheln bekommen eigene
Szenen (Atom mit kreisenden Elektronen, Becherglas mit Bläschen). Biologie steht als „bald“ da – siehe N1.

## Umbau nach deinem Feedback (08.12.2026)

- **Kein Tippen mehr bei Wörtern und Wissen.** Der Lückentext ist jetzt eine Auswahl aus vier Möglichkeiten
  (Tasten 1–4), die Aufgaben „formuliere selbst einen Satz“ sind weg. An ihre Stelle sind Auswahlfragen mit
  ganzen Sätzen getreten – die Aufgabe mit den kleinen Eiern gibt es weiter, jetzt als „Welche Antwort benutzt
  *diffamieren* richtig?“. Getippt wird nur noch, wo es das Lernziel ist: Befehle, Dateien, Mathe-Ergebnisse.
- **Erst erklären, dann fragen.** Alle 14 Lektionen der Bereiche Sprache und Natur haben jetzt eine
  Lern-Strecke: zwei bis vier Erklärschritte vor der ersten Aufgabe und weitere zwischen den Aufgabenblöcken
  (Herkunft der Wörter, Alltagsbeispiele, Formeln, Animationen). Nichts wird mehr gefragt, was nicht vorher
  erklärt wurde.
- **Markdown-Korrektur:** *Kursiv* und **fett** über einen Zeilenumbruch hinweg funktionierten in Listen nicht
  (`Content/Markdown.php`). Das betraf auch ältere Lektionen.

## Lern-Strecke für die alten Bereiche (08.12.2026, nachgezogen)

Terminal, Wissen und Mathe sind nachgezogen: **33 Lektionen, 128 neue Erklärschritte.** Aufgaben, Lösungen und IDs
sind unverändert – der Fortschritt bleibt also erhalten, und es ist nur Erklärung dazugekommen. Jede Lektion hat
jetzt zwei bis sechs `explain`-Schritte, die erste Aufgabe kommt nach mindestens zwei davon, und zwischen den
Aufgabenblöcken steht wieder eine Erklärung.

Worauf du beim Durchklicken achten könntest – das sind die Stellen, an denen ich etwas erklärt habe, das vorher
nur in den vier Stufen stand oder gar nicht:

| Bereich | Neu erklärt |
| --- | --- |
| Shell | Pfade absolut/relativ mit `~ . .. -`, `ls`-Schalter, „kein Papierkorb“ (`-i -v -f`, `rm -rf "$DIR/"`), Exit-Codes hinter `&&`/`\|\|` |
| Text | g/re/p als Herkunft, die sechs grep-Schalter, `find` als Satz (Ort–Bedingung–Aktion), `+`/`-` als Vorzeichen, Top-N-Pipeline Station für Station |
| Linux | ein Baum statt Laufwerke, `/etc` gegen `/var` (Konfiguration gegen Daten), „alles ist eine Datei“, Container haben ihr eigenes `/etc` |
| Git | die drei Orte, warum `git diff` nach `add` leer ist, Branch als Zeiger, Fast-forward gegen Merge-Commit, Konfliktmarkierungen lesen, goldene Rebase-Regel, `reset` in drei Stärken, Reflog und seine Grenze |
| Docker | Image gegen Container und die beschreibbare Schicht, die vier Diagnose-Befehle, warum `-it` nötig ist, Volume gegen Bind-Mount, Servicename statt `localhost`, `prune` von harmlos bis heikel |
| Compose | YAML-Einrückung als Fehlerquelle, Ports links/rechts, `depends_on` ist Start und nicht Bereitschaft, Healthcheck-Felder, `.env` gegen `environment:`, Listen werden zusammengeführt |
| Make | Target und Rezept, die Tab-Regel, Voraussetzungen, `?=`, `.PHONY` |
| systemd | Unit-Dateien und Sorten, `Loaded`/`Active` lesen, `enabled` ≠ `active`, Journal-Filter, `reload` gegen `daemon-reload`, Timer mit `Persistent=true`, `After=` ist keine Abhängigkeit |
| Netzwerk | die fünf Stufen von unten nach oben, ein Werkzeug pro Stufe, „refused heißt angekommen“, ping ist ICMP |
| SSH | Schloss und Schlüssel, Rechte 600/700, `~/.ssh/config`, Tunnel von links nach rechts gelesen, `rsync`-Schrägstrich, zweite Sitzung offen lassen |
| WireGuard | Schlüsselpaare statt Konten, `[Interface]` gegen `[Peer]`, `AllowedIPs` als Route **und** Filter, `wg show` lesen, NAT und Keepalive |
| Homelab | warum ein VPS davorsteht, die drei Adressräume, Docker veröffentlicht vor der Firewall, Startreihenfolge nach dem Reboot (drop-in für `docker.service`) |
| Identity | HTTP hat kein Gedächtnis (Garderobenmarke), die vier Cookie-Attribute, Session Fixation, was ein Token besser kann als ein Passwort, exakte `redirect_uri`/`state`/PKCE, JWT in drei Teilen, Base64 ist keine Verschlüsselung, Prüfreihenfolge und `alg: none` |
| Mathe | Potenzen als Faktorenzählen, warum $a^0=1$, Wurzel aus einer Summe, Waage-Modell, Satz vom Nullprodukt, pq-Vorzeichenfalle, Diskriminante, Substitution, Logarithmus im Alltag (pH, dB, Richter, Bits), Basiswechsel, Verdopplungszeit, Scheitelpunktform und Verschiebungen, Sekante gegen Tangente, h-Methode, was $f'$ über $f$ sagt, Kettenregel-Falle, Integral als Streifensumme, Hauptsatz, Integral ≠ Fläche, Gesetz der großen Zahlen, Baumdiagramm, Grundraten-Täuschung, Vektorrechnung und Skalarprodukt als Winkelmaß |

Zwei Dinge habe ich dabei bewusst **nicht** angefasst: die vier Erklär-Stufen (die bleiben die Zusammenfassung des
Themas) und die Aufgaben selbst.


## Bilder und Animationen in den Erklärschritten (08.12.2026)

Die Erklärschritte waren reiner Text – ein Schulbuch macht das besser. Jetzt haben **40 Erklärschritte ein
eigenes Bild**: gezeichnet als SVG und HTML, ohne JavaScript, mit einer kurzen Bildunterschrift, die einen
Gedanken bringt, der nicht schon im Text steht. Die elf Natur-Animationen von vorher bleiben, wie sie waren.

Damit das nicht nach vierzig verschiedenen Baukästen aussieht, liegt allem derselbe Satz Bausteine zugrunde
(`.sc-dia` in `_shellcraft.scss`, dokumentiert in [inhalte.md](inhalte.md)): Kisten mit Titel und Satz, Pfeile mit
Beschriftung, Stapel, Bäume, kleine Tabellen. Vier Dinge gelten überall: gedeckte Farben mit fester Bedeutung
(grün = so ist es richtig, rot = das geht schief, amber = Vorsicht, blau = Hintergrund), Ketten leuchten langsam
der Reihe nach durch statt zu blinken, alles bricht auf dem Telefon um, und bei
`prefers-reduced-motion` steht jede Bewegung still.

| Bereich | Was jetzt zu sehen ist |
| --- | --- |
| Shell | Verzeichnisbaum mit „du bist hier“ (absolut gegen relativ) · `ls -l` Spalte für Spalte mit den rwx-Gruppen · Name → Inode → Datenblöcke (warum `rm` nichts zurückholt) · Pipeline, bei der die Datenmenge von Glied zu Glied schrumpft · die drei Kanäle mit `>`, `2>`, `2>&1` |
| Text | grep läuft als Suchbalken über eine Logdatei, Treffer bleiben markiert · `find` als Satz, darunter der Baum, den es abläuft · die Rangliste nach jeder Station der Pipeline |
| Linux | der Baum mit Kommentaren, daneben „welche Frage beantwortet welches Zimmer“ |
| Git | die drei Orte mit `add`/`commit` auf den Pfeilen und `diff`/`restore` darunter · drei Commit-Graphen: abzweigen, vorspulen, Merge-Commit · `reset` als Matrix (was `--soft/--mixed/--hard` je zurücksetzt) |
| Docker | Image-Schichten, von zwei Containern geteilt · die drei Wege für Daten mit ihrer Lebensdauer · das Container-Netz mit Servicenamen und dem einen veröffentlichten Port |
| Compose | `compose.yaml` links, die fünf entstehenden Dinge rechts · Portangabe in ihre vier Teile zerlegt · Healthcheck als Zustandskette `running → starting → healthy` |
| Make | Zeitstempel-Vergleich: welches Ziel neu gebaut wird und warum `.PHONY` nötig ist |
| systemd | Zustände `inactive → activating → active → failed` mit dem Restart-Kreis · die Verben als Tabelle (jetzt / beim Booten / beides) |
| Netzwerk | die fünf Stufen als Leiter mit Werkzeug und typischer Meldung · dieselben Meldungen rückwärts gelesen: Stufe, wie weit das Paket kam, was du als Nächstes tust |
| SSH | privat/öffentlich und die Zufallszahl, die unterschrieben wird · `-L` in seine vier Teile zerlegt, mit dem `localhost`, das den Server meint |
| WireGuard | das Verpacken: außen UDP zwischen zwei öffentlichen Adressen, innen das vollständige Paket · `AllowedIPs` als Route **und** Türsteher, mit drei Beispielzielen |
| Homelab | der Weg einer Anfrage über fünf Stationen, darunter die drei Adressräume |
| Identity | die Sitzung in zwei Anfragen (Marke hin, Marke zurück, Abmelden beim Server) · vorderer gegen hinteren Kanal beim Code-Tausch · das JWT in seinen drei Teilen mit entschlüsseltem Inhalt |
| Mathe | Potenzleiter von 2³ hinunter zu 2⁻² · Zehnerleiter für Logarithmen · das Quadrat zur ersten binomischen Formel · drei Sekanten, die in die Tangente kippen · Unter- und Obersumme bei 3, 6 und 12 Streifen · Vektoren als geschlossenes Dreieck, dazu dehnen und umdrehen · Skalarprodukt in drei Winkeln · Baumdiagramm der Urne · Grundrate als Balken und Hundertfeld |

Zum Gegenlesen am besten einmal durch eine Lektion je Bereich klicken, etwa
<http://localhost:8197/shellcraft/git/basics>, <http://localhost:8197/shellcraft/network/diagnosis> und
<http://localhost:8197/shellcraft/stochastics/probability>. Wenn ein Bild dir eher im Weg steht als hilft, sag es –
`anim:` ist eine Zeile und jederzeit wieder draußen.


## Physik: Bilder überall und zwei neue Lektionen (08.12.2026)

Zwei Rückmeldungen beim Durcharbeiten der Physik: zu wenig Erklärung, keine Bilder – und der Wunsch nach Strom,
Elektromagnetismus und Induktion. Beides ist jetzt da.

**Bilder in allen sechs bestehenden Lektionen.** Jeder Erklärschritt hat eins, insgesamt **34 neue Szenen**.
Dieselben Regeln wie überall: kein JavaScript, gedeckte Farben mit fester Bedeutung, Bewegung langsam und bei
`prefers-reduced-motion` ganz aus, und die Bildunterschrift bringt einen Gedanken, der nicht schon im Text steht.

| Lektion | Was jetzt zu sehen ist |
| --- | --- |
| Grundkräfte | Leiter der Größenordnungen (welche Kraft wo das Sagen hat) · zwei Atome, deren Hüllen sich abstoßen – „anfassen“ endet 0,2 nm vorher · Kern mit Kleber zum Nachbarn gegen Abstoßung durch den ganzen Kern, dazu der Neutronenanteil von Helium bis Uran · Beta-Zerfall Quark für Quark · der Vereinigungsbaum mit dem, was gemessen, und dem, was nur Theorie ist |
| Elementarteilchen | Zoomleiter Stuhl → Quark mit den Größen · Ladungen zusammengezählt, daneben das Quark, das es einzeln nie gibt · die drei Generationen mit Massensprüngen · das Higgs-Feld mit drei verschieden „zähen“ Teilchen, dazu 1 % Quarkmasse gegen 99 % Bindungsenergie · Zerstrahlung von Elektron und Positron · das Gummiband, das beim Reißen ein neues Paar erzeugt |
| Relativität | Ball im Zug addiert sich, Licht nicht · die γ-Kurve, lange flach, am Ende senkrecht · Weltlinien des Zwillingspaars mit dem Knick · das eingedellte Gitter mit abgelenktem Licht · die GPS-Uhrenbilanz (−7 µs, +45 µs, +38 µs, 11 km) · Massendefekt bei der Fusion · zwei verschmelzende Schwarze Löcher und der Detektorarm |
| Quantenmechanik | Rampe gegen Treppe (Energiestufen im Atom) · Fotoeffekt: viel Rot bringt nichts, ein UV-Photon schon · der Spalt-Handel zwischen Ort und Richtung · die Welle, die in der Barriere abfällt, bei doppelter Dicke praktisch nichts mehr · verschränktes Paar mit zwei Detektoren und der durchgestrichenen Direktnachricht |
| Thermodynamik | heiß und kalt mit Isolierung dazwischen · die drei Hauptsätze mit dem, was jeder verbietet · Kelvin-Skala mit Alltagsmarken · dieselbe Maschine als Motor, Kühlschrank und Wärmepumpe · die Carnot-Grenze für vier Temperaturpaare |
| Halbleiter | Bändermodell Kupfer/Silizium/Glas · Siliziumgitter mit Phosphor und Bor · pn-Übergang in Durchlass- und Sperrrichtung · LED und Solarzelle als dasselbe Bauteil in zwei Richtungen · NAND aus vier Transistoren mit Wahrheitstabelle · der Weg vom Sand zum Chip mit der Schleife in der Mitte |

**Mehr Erklärung.** An dreizehn Stellen fragte eine Aufgabe etwas ab, das vorher in keinem Erklärschritt stand –
Beta-Zerfall, Antimaterie, Confinement, E = mc², Gravitationswellen, Zwillingsparadoxon, Unschärfe, Tunneln,
Verschränkung, Carnot, Dotieren, LED/Solarzelle, Logikgatter. Dafür gibt es jetzt je einen eigenen Schritt davor,
und die Reihenfolge der Aufgaben ist entsprechend sortiert. Die Aufgaben selbst und ihre IDs sind unverändert,
der Fortschritt bleibt also erhalten.

**Zwei neue Lektionen.**

- **Physik 7 – Strom: Spannung, Widerstand, Leistung.** Was im Draht wirklich passiert (die Elektronen kriechen
  mit 0,1 mm/s, der Anstoß rast), Spannung/Strom/Widerstand am Wassermodell, das Ohmsche Gesetz mit Kennlinie,
  Leistung und Kilowattstunden mit echten Jahreswerten, Reihe gegen parallel (und warum die Sicherung fliegt),
  Wechselstrom mit 325 V Spitze und warum Überlandleitungen 380 000 V führen, zum Schluss Sicherung, FI und der
  Vogel auf der Leitung.
- **Physik 8 – Magnetismus und Induktion.** Feldlinien und der fehlende Monopol, Ørsted und die Spule mit
  Eisenkern, die Lorentzkraft als Motor, Faradays Induktion mit der Lenzschen Regel (warum der Dynamo schwerer
  tritt), Generator und Transformator – und am Ende Maxwell: Licht und WLAN sind dieselbe Welle.

Zum Gegenlesen: <http://localhost:8197/shellcraft/physics/electricity>,
<http://localhost:8197/shellcraft/physics/electromagnetism> und einmal quer durch
<http://localhost:8197/shellcraft/physics/forces> bis <http://localhost:8197/shellcraft/physics/semiconductors>.

## Planung: zwei neue Bereiche und die Muster-Liste (08.12.2026, nur Papier)

Hier ist **noch kein Code und kein Inhalt** entstanden – nur die Planung in
[concept.md](concept.md), wie gewünscht („Leg dafür erstmal du die Planungen an und setze dir noch nicht wirklich
um“). Zum Gegenlesen, bevor ich anfange:

| Abschnitt in `concept.md` | Was darin entschieden ist |
| --- | --- |
| *Bereich „Menschen“* | Nobelpreisträger **und** Autoren, Politiker, Denker in einem Bereich (`$ whois einstein`); vier Module, Pakete mit je fünf Namen; der Steckbrief „bekannt für ≠ Preis für“ als Kernmuster; eigenes Paket „Die Übergangenen“; keine Porträts, sondern Diagramme der Leistung; Jahreszahlen nie abtippen |
| *Bereich „Technik“* | Geräte von innen (`$ whatis mrt`); fünf Module von Medizintechnik bis Energie; feste Dramaturgie Problem → Trick → Aufbau → was man merkt → Mythen; erste Lektion ist das MRT |
| *Muster in der Software-Entwicklung* | Modul `patterns` im Bereich Wissen, acht Lektionen von „warum Muster“ bis Anti-Muster, Beispiele in PHP 8.4 und aus diesem Repo |
| *Phasen → Phase 4* | Reihenfolge (Menschen → Technik → Muster) und was ein neuer Bereich im Code kostet |

Wenn dir an der Aufteilung etwas nicht passt, ist jetzt der günstigste Moment: Die Bereichs-IDs (`menschen`,
`technik`) und die Modul-IDs (`nobel`, `writers`, `power`, `thinkers`, `medtech`, `home`, `signals`, `mobility`,
`energy`, `patterns`) sind später nicht mehr änderbar, weil der Fortschritt daran hängt.

## Naturwissenschaft ist jetzt eine Führung (09.12.2026)

Dein Wunsch: „Es soll bei diesen ganzen Naturwissenschaften (bis auf Mathe) vielmehr erklärt als gefragt werden.
Da sollen die Fragen quasi nur nen Bonus sein.“ Umgesetzt für den ganzen Bereich **Natur** – Mathe, Terminal,
Wissen und Sprache bleiben unverändert.

**Neu im Player:** Erst die ganze Führung, dann die Aufgaben. Der Krümelpfad zählt „Führung 4/9“ bzw. „Bonus 2/9“,
die Bonus-Segmente im Fortschrittsbalken sind gedimmt, beim Übergang steht ein Hinweis, und ab da bietet die
Rückmeldeleiste **„Lektion abschließen“** an. Wer so abschließt, hat die Lektion erledigt (XP, Streak, Abzeichen
wie immer); die offenen Fragen bleiben für später. Auf der Modulseite steht jetzt „~7 Min. Führung ·
9 Bonusfragen“.

**31 neue Erklärschritte mit eigenem Bild** (31 neue Szenen, insgesamt 129). Worauf du achten könntest:

| Lektion | neu in der Führung |
| --- | --- |
| Physik 1 Grundkräfte | Kraft als Teilchenwurf (Reichweite hängt an der Masse des Botenteilchens) · warum die Sonne nicht explodiert (die schwache Kraft als Flaschenhals, 9 Mrd. Jahre pro Proton) · was wäre, wenn man an den Kräften dreht |
| Physik 2 Elementarteilchen | woher man das alles weiß (Spuren im Magnetfeld, Positron 1932, „Wer hat das bestellt?“) · was das Standardmodell **nicht** erklärt (5 % des Universums) |
| Physik 3 Relativität | „gleichzeitig“ hört auf zu bedeuten · Einsteins glücklichster Gedanke (Äquivalenzprinzip, Eddington 1919) · Schwarze Löcher |
| Physik 4 Quanten | warum Atome Farben haben (Spektrallinien, Helium im Sonnenlicht) · was heißt hier „messen“ (Deutungen, Dekohärenz, Bell-Test) · Qubits |
| Physik 5 Wärme | wie unwahrscheinlich „von allein heiß“ ist (Boltzmann) · die drei Wege der Wärme (und warum ein Pullover nicht wärmt) · der Pfeil der Zeit |
| Physik 6 Halbleiter | warum ausgerechnet Silizium (das Oxid!) · wie aus Transistoren Erinnerung wird (SRAM/DRAM/Flash) |
| Physik 7 Strom | vom Kraftwerk in die Steckdose (Spannungsebenen, 50 Hz als Waage) · wie viel Strom gefährlich ist (mA statt Volt) |
| Physik 8 Magnetismus | warum Eisen und nicht Kupfer (Weiss-Bezirke, Curie) · der größte Magnet in deiner Nähe (Erdfeld) · wo du Induktion täglich benutzt |
| Chemie 1 Säuren | stark heißt nicht viel · warum dein Blut nicht umkippt (Puffer, Hyperventilieren, Ozeane) · dazu Bilder für drei Schritte, die bisher keins hatten |
| Chemie 2 Akku | warum ausgerechnet Lithium (Wh/kg gegen Benzin) · was nach dem Lithium-Ionen-Akku kommt |

Keine Aufgabe wurde geändert oder entfernt – alle IDs und Lösungen sind unverändert, dein Fortschritt bleibt.

Zum Durchklicken: <http://localhost:8197/shellcraft/physics/forces> (und die anderen neun). Für die Stile einmal
`make sass`.
