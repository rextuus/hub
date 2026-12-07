# Shellcraft – Rückfragen

## Offen (05.12.2026)

Nur Fragen, die ich nicht selbst entscheiden kann. Zu jeder steht, wie ich es bis zu deiner Antwort gebaut habe –
ein „passt“ reicht. Was neu ist und gegengelesen werden sollte: [neu-zum-gegenlesen.md](neu-zum-gegenlesen.md).

M1. **Mathe – wofür willst du fit werden?** Das bestimmt Tiefe und Auswahl der Lektionen.
    - (a) allgemein wieder fit, Abitur-Stoff auffrischen – **so gebaut**: Grundkurs-Niveau, Leistungskurs-Themen in
      der Stufe „Experte“, ohne Taschenrechner
    - (b) für ein Studium (z. B. Informatik/Technik) – dann mehr Beweise, Folgen/Reihen, Lineare Algebra mit
      Matrizen, Logik
    - (c) Abitur nachholen bzw. Prüfung – dann bitte Bundesland nennen (die Lehrpläne unterscheiden sich, z. B. bei
      Matrizen und Normalverteilung)

M2. **Homelab-Lektionen – wer darf sie sehen?** Shellcraft sehen alle, die einen Einladungscode haben. Die erste
    Homelab-Lektion (`homelab/01-request-path`) zeigt den echten Aufbau: Hostname abyss, VPS als Eingang,
    Tunnel-Adressen `10.0.0.1/2`, Projekt-Ports `8190–8200`, Komodo auf `127.0.0.1:9120`, die Schutzregeln.
    **Nicht** enthalten sind die öffentliche IP des VPS, Kunden-Domains, Schlüssel und alles Private.
    - (a) **so lassen** – für alle sichtbar; nichts davon ist geheim, und von außen ist nichts davon erreichbar
      (**so gebaut**)
    - (b) Homelab-Module nur für Admins sichtbar machen (kleine Änderung: `visible: admin` in `modules.yaml`)
    - (c) gar keine echten Interna, nur Platzhalter wie in den anderen Lektionen

---

## Offen (07.12.2026) – Naturwissenschaft

Was neu ist: [neu-zum-gegenlesen.md](neu-zum-gegenlesen.md) → „Naturwissenschaft“.

N1. **Biologie – auf welchem Niveau?** Du hast Bio studiert, Grundlagen wären also eher langweilig. Das Modul
    `biology` steht schon als „bald“ auf der Übersicht.
    - (a) **Auffrischen auf Studiumsniveau**: Zellbiologie, Genetik und Epigenetik, Immunsystem, Neurobiologie,
      Evolution – mit dem Stand der Forschung in Stufe 4 (**mein Vorschlag**)
    - (b) „Was ist seit deinem Studium neu?“: CRISPR, mRNA-Impfstoffe, AlphaFold, Mikrobiom, Gen-Drives
    - (c) Allgemeinbildung wie bei Physik und Chemie – eher für andere Nutzer gedacht

N2. **Welche Themen als Nächstes?** Ideen: Physik – Quantenmechanik (Doppelspalt, Verschränkung),
    Thermodynamik (Entropie, warum der Kühlschrank warm hinten ist), Halbleiter und Transistor (passt zum
    Homelab), Kernspaltung und -fusion. Chemie – Redox im Alltag (Rost, Verbrennung), Katalysatoren, Kunststoffe.
    Neue Bereiche wie Astronomie (Sterne, Schwarze Löcher, Urknall) oder Geowissenschaften (Klima, Plattentektonik).
    Sag einfach, was dich reizt – sonst mache ich in dieser Reihenfolge weiter: Quantenmechanik → Thermodynamik →
    Halbleiter.

## Geklärt (07.12.2026) – Fremdwörter

✅ S1 Popup nur in Shellcraft · ✅ S2 einmal am Tag · ✅ S3 weitere Wörter wählt Claude nach dem Muster
„diffamieren“ (gehobene Wörter, deren Bedeutung man immer wieder vergisst) – erstes Ergebnis: Paket
„Stilmittel“. Entscheidungen stehen in `concept.md`.

---

# Frühere Runde (03.12.2026)

Stand: 03.12.2026. ✅ = am 03.12. geklärt (Entscheidung steht in `concept.md`).
Ursprünglich: 02.12.2026, abends. Shellcraft ist umgesetzt (Phase 1 und 2, siehe `concept.md` → „Stand der Umsetzung“).
Hier steht, was ich entschieden habe und was du dir anschauen solltest. Zu jedem Punkt steht meine Empfehlung –
ein „passt“ reicht.

## Vor dem nächsten Deploy (kein Klärungsbedarf, nur nicht vergessen)

1. **Komodo-Secret `HUB_REGISTRATION_CODE` anlegen** (z. B. `openssl rand -hex 8`). `deploy/komodo/hub.toml` erwartet
   es, sonst schlägt das Deploy fehl. Den Code gibst du an alle weiter, die ein Konto bekommen sollen.
2. **Startseiten-Kachel:** Nach dem Deploy einmal `sudo docker exec hub-app-1 php bin/console app:projects:seed`
   (wie in `docs/deployment.md`), damit „Shellcraft“ (nur für Angemeldete) auf der Startseite erscheint.
3. Zwei neue Migrationen (Registrierung, Shellcraft-Tabellen) laufen wie gewohnt beim Deploy.

## Lokal angelegt – bitte entscheiden, ob es bleiben soll

4. ✅ Für Screenshots habe ich in deiner **Dev-Datenbank** drei Demo-Benutzer mit Fortschritt angelegt:
   `demo@shellcraft.local` (Passwort `shellcraft-demo`), `inge@…`, `toni@…` (gleiches Passwort). Damit kannst du
   Shellcraft sofort mit Daten ausprobieren: <http://localhost:8197/login>. Wegräumen:
   `make console CMD="dbal:run-sql \"DELETE FROM user WHERE email LIKE '%@shellcraft.local'\""` (Fortschritt
   wird per Cascade mitgelöscht). **Empfehlung:** zum Ausprobieren behalten, danach löschen.
5. `make seed` bzw. `app:projects:seed` habe ich lokal **nicht** ausgeführt – die Kachel auf der lokalen Startseite
   fehlt also, bis du es tust. Direkt: <http://localhost:8197/shellcraft>.

## Spielregeln – so habe ich es gebaut

6. ✅ **XP nur für Neues oder Fälliges.** Wer eine abgeschlossene Lektion noch einmal spielt, übt, bekommt aber 0 XP,
   bis die Aufgabe laut Leitner wieder fällig ist. Sonst könnte man die Rangliste durch Wiederholen „farmen“.
   Falsch beantwortet geht die Karte trotzdem zurück in Kasten 1. **Empfehlung:** so lassen.
7. ✅ **Punkte:** auf Anhieb 10 XP, nach einem Fehler oder mit Hinweis 5, „Lösung zeigen“ 0. Der Hinweis erscheint nach
   dem **zweiten** Fehlversuch automatisch in der roten Leiste. **Empfehlung:** so lassen.
8. ✅ **Level:** Level n ab 50·n·(n−1) XP (100, 300, 600, 1000 …), Titel Newbie → Prompt-Tipper → Pipe-Lehrling →
   Grep-Geselle → Skript-Schmied → Container-Kapitän → Netzwerk-Navigator → Root (ab 2800 XP). Mit den aktuellen
   55 Aufgaben erreicht man durch Erstdurchlauf ~Level 3, mit Wiederholungen mehr. Passt die Kurve?
9. ✅ **Streak** zählt nur Tage mit mindestens einer **richtig gelösten** Aufgabe (Lesen allein reicht nicht). Ein
   verpasster Tag pro Woche wird automatisch verziehen. In der Oberfläche wird der Streak-Schutz nicht extra
   angezeigt. **Frage:** Soll man sehen „Streak-Schutz diese Woche noch verfügbar“?
10. ✅ **Tagesziel** 10 Aufgaben (in der Statistik änderbar, 1–100). Passt der Standard?
11. ✅ **Übungsterminal:** Ein Befehl, der weder im Szenario steht noch die Aufgabe löst, zählt als Fehlversuch.
    `help`, `clear` und Szenario-Befehle zählen nie. **Frage:** Zu streng? Alternative: unbekannte Befehle nur
    anzeigen, nicht als Fehler zählen.
12. ✅ **Rangliste:** Standardmäßig ist jeder sichtbar (Opt-out per Schalter). Gezeigt werden nur Anzeigename, Level,
    XP, Streak. In „Diese Woche“ tauchen nur Leute mit Punkten in dieser Woche auf (du selbst immer).
    **Frage:** Opt-out ok, oder lieber Opt-in?

## Oberfläche

13. ✅ **Editor für fix-Aufgaben** ist ein Textfeld mit Zeilennummern (Tab rückt ein, in Makefiles mit echtem Tab;
    Strg+Enter prüft) – ohne Syntaxfarben. Für Farben bräuchte es CodeMirror 6 über die Importmap (ca. 150 KB,
    nur auf Lektionsseiten geladen). **Empfehlung:** erst einmal so lassen, später nachrüsten.
14. **Sonderzeichen-Leiste fürs Handy** (`| - ~ / > " ' $ &` unter der Eingabe) erscheint nur auf Touch-Geräten.
    Statt „Tab“ aus dem Entwurf gibt es `&`, weil das Übungsterminal keine Vervollständigung kennt. Ungetestet auf
    einem echten Handy – bitte einmal ausprobieren.
15. ✅ **Markdown** in Lektionen rendert ein kleiner eigener Renderer (`Content/Markdown.php`, getestet, escaped alles),
    statt `league/commonmark` als Abhängigkeit aufzunehmen. **Empfehlung:** so lassen, solange er reicht.
16. ✅ **Registrierung bewerben?** Shellcraft ist auf der Startseite nur für Angemeldete sichtbar. Gäste sehen es also
    nicht und kommen nur über `/login` → „Mit Einladungscode registrieren“. **Frage:** Soll es für Gäste eine
    Kachel mit „Mit Einladungscode mitmachen“ geben?
17. Der Name in Statusleiste und Rangliste ist der **Anzeigename**; Konten ohne Anzeigenamen (z. B. dein Admin)
    zeigen den Teil der E-Mail vor dem @. → Für dein Konto in EasyAdmin einen Anzeigenamen setzen.

23. ✅ **Neues schlichtes Design (03.12.):** Übersicht, Modulseite, Rangliste und Statistik sind jetzt neutral grau mit
    Inter-Schrift, Grün als einzigem Akzent, kein Orange, Segment-Navigation statt Unterstrich. Der Player ist bis auf
    die Farben (hell statt orange, XP weiß) unverändert. Jede **Modul-Kachel hat oben eine kleine Szene** (sl-Zug, grep, Git-Merge, Container, Compose-Pakete,
    make, SSH-Schlüssel, WireGuard-Tunnel, Herzschlag, ping). Sie spielt einmal beim Hereinscrollen und läuft, solange die
    Maus darauf liegt; sonst steht ein Standbild. Bitte im Browser anschauen. **Frage:** Gefällt dir das, oder soll es noch ruhiger bzw. verspielter sein?

## Inhalte

18. **Bitte die 10 Lektionen gegenlesen** – vor allem die **Experten-Stufen** (fachlich am anspruchsvollsten) und
    ob die Stufe „Ganz ohne Vorwissen“ für deine Nicht-IT-Freunde wirklich funktioniert. Am schnellsten im Browser
    mit dem Demo-Konto oder direkt in `content/shellcraft/`.
19. ✅ **Was als Nächstes?** Mein Vorschlag in dieser Reihenfolge: Git 2 (Branches, Merge vs. Rebase), Git 3
    (Rettung: reset, reflog, stash), Docker 2 (Volumes, Netze, Aufräumen), Compose 2 (Healthchecks, Overrides,
    `.env`), SSH 1, systemd 1, WireGuard 1, Netzwerk 1. Andere Wünsche – z. B. „alles, was diese Woche im homelab
    ausgeführt wurde“?
20. ✅ **Inhalte schreibt Claude, du prüfst**: Anleitung für das Format steht in `inhalte.md`. Soll ich neue Lektionen
    künftig gleich als eigenen Branch/PR vorbereiten, damit du sie im Diff gegenlesen kannst?

## Ideen für später (nicht umgesetzt)

21. ✅ **Inhalts-Auswertung für dich:** welche Aufgaben bei allen am häufigsten danebengehen (Hinweis auf unklare
    Aufgaben). Wäre eine kleine Admin-Seite.
22. ✅ **Echte Sandbox** (Phase 3) und ein falsches Dateisystem fürs Übungsterminal (`cd`/`ls` mit Zustand) – lohnt erst,
    wenn die Szenario-Terminals an Grenzen stoßen.

## Geklärt am 03.12.2026

- **6/7/8** XP-Regeln und Level-Kurve bleiben.
- **9** Streak-Schutz wird dezent sichtbar (Schild neben der Flamme, Hinweis, wenn er einspringt).
- **11** Unbekannte Befehle im Übungsterminal zählen nicht mehr als Fehlversuch, nur erkennbare Lösungsversuche.
- **12** Rangliste bleibt Opt-out.
- **16** Gäste bekommen eine Shellcraft-Kachel „Mit Einladungscode mitmachen“.
- **19** Alle vier Inhaltspakete, in dieser Reihenfolge: Git 2+3, Docker 2 + Compose 2, SSH 1 + systemd 1,
  WireGuard 1 + Netzwerk 1.
- **Neu:** Tab-Vervollständigung wie in Bash (Befehlsnamen und Pfade aus `files:` bzw. sichtbaren Ausgaben, nie aus
  der Lösung), auch als Taste in der Handy-Leiste.

- **4** Demo-Benutzer bleiben lokal.
- **10** Tagesziel 10 bleibt.
- **13** CodeMirror 6 wird jetzt eingebaut.
- **15** Eigener Markdown-Renderer bleibt.
- **20** Neue Lektionen lokal, dazu eine kurze Liste „was neu ist, worauf achten“.
- **21/22** Nicht geplant. Neu im Konzept: Homelab-Lektionen aus dem homelab-Repo (nur lesen, keine Secrets).
- **23** Design mit Modul-Szenen passt; neue Module bekommen eigene Szenen.

Nur noch für dich zu tun (keine Frage): 1–3 vor dem Deploy, 5 lokal `make seed`, 14 Handy-Leiste testen,
17 Anzeigenamen für dein Konto setzen, 18 Lektionen gegenlesen.
