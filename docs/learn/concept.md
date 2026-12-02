# Konzept: Lernplattform für Terminal & Homelab-Werkzeuge

Stand: 02.12.2026 · Status: Konzept abgestimmt, Umsetzung noch nicht begonnen (Voraussetzung Registrierung: siehe
„Benutzer & Registrierung“)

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

## Inhalte: Dateien im Repo, Fortschritt in der DB

Module, Lektionen und Aufgaben liegen als **YAML-Dateien im Repo**, nicht in der DB. Dafür gibt es drei Gründe:

- Sie sind versioniert und lassen sich im Editor schreiben oder überarbeiten, und reviewen kann man sie auch.
- Claude kann neue Module direkt als Datei liefern (z. B. „alles, was diese Woche im homelab ausgeführt wurde“).
- Es gibt keinen Import-Schritt und keine Migrationen für Inhalte.

In der DB liegt nur, **was der Benutzer getan hat**. Die Verbindung läuft über stabile String-IDs
(`git.branching.rebase-01`).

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
`ContentLoader` mit Symfony-Cache, der im Prod-Modus beim Deploy neu aufgebaut wird.

### Format einer Lektion (Beispiel)

```yaml
id: grep.basics
title: grep – Text finden
intro: |
  `grep` durchsucht Text zeilenweise nach einem Muster und gibt die passenden Zeilen aus.
# Kurze Erklärseiten zwischen den Aufgaben (Markdown)
steps:
  - type: explain
    body: |
      `grep -i` ignoriert Groß-/Kleinschreibung, `-r` sucht rekursiv in Ordnern,
      `-n` zeigt Zeilennummern.

  - type: choice                     # Typ 1
    id: grep.basics.flag-i
    question: Welcher Schalter macht grep unabhängig von Groß-/Kleinschreibung?
    options: ['-i', '-v', '-c', '-l']
    answer: '-i'
    explain: '`-v` kehrt die Suche um, `-c` zählt, `-l` zeigt nur Dateinamen.'

  - type: command                    # Typ 2
    id: grep.basics.recursive
    task: Suche rekursiv im Ordner `config/` nach „DATABASE_URL“ und zeige Zeilennummern.
    accept:                          # eine Regel reicht
      - tokens: ['grep', '-rn', 'DATABASE_URL', 'config/']
      - regex: '^grep\s+(-[rnRH]+\s+)+["'']?DATABASE_URL["'']?\s+config/?$'
    hint: Zwei Schalter – einer für rekursiv, einer für Zeilennummern.
    solution: grep -rn DATABASE_URL config/

  - type: terminal                   # Typ 3
    id: grep.basics.pipe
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
    id: compose.basics.fix-ports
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
den Verlauf mit Pfeiltasten. Ein unbekannter Befehl liefert eine freundliche Meldung statt eines Fehlers. Ein
falsches Dateisystem mit `cd`/`ls` kommt erst in Phase 3, falls es sich lohnt.

## Fortschritt, Motivation, Wiederholung

- **Fortschritt je Modul und Lektion:** Eine Lektion gilt als abgeschlossen, wenn alle Aufgaben einmal richtig
  waren. Die Modulübersicht zeigt das als Balken oder Ring.
- **XP:** Punkte je richtiger Aufgabe. Beim ersten Versuch gibt es mehr Punkte, mit Hinweis weniger, nach
  „Lösung zeigen“ keine.
- **Streak:** Tage in Folge mit mindestens einer gelösten Aufgabe, nach Europe/Berlin.
- **Wiederholung (Leitner-Kästen):** Jede Aufgabe, die man schon einmal gesehen hat, liegt in Kasten 1–5. Richtig
  heißt einen Kasten höher, falsch heißt zurück in Kasten 1. Fällig wird sie wieder nach 1, 2, 4, 8 bzw. 16 Tagen.
  Auf der Startseite steht „Heute fällig: 7 Aufgaben“ und daneben ein Knopf „Wiederholen“. Das ist einfacher als
  SM-2 und reicht.
- **Abzeichen** (Phase 2): z. B. „Erstes Modul abgeschlossen“, „7-Tage-Streak“, „Alle Git-Aufgaben in Kasten 5“.
  Sie werden aus den Daten berechnet, eine eigene Tabelle ist nicht nötig.
- **Statistik:** Aufgaben pro Tag (Chart.js ist schon da), schwächste Module, Trefferquote.
- **Rangliste:** nur unter Hub-Benutzern, zwei Ansichten: „Diese Woche“ (XP seit Montag, Europe/Berlin, aus
  `ShellcraftAttempt` summiert) und „Gesamt“ (XP aus `ShellcraftProfile`). Angezeigt werden nur Anzeigename, XP und
  Streak, nie die E-Mail-Adresse. Wer nicht auftauchen will, schaltet das im Profil ab (`showOnLeaderboard`,
  Standard: an).

## Datenmodell

Alles hängt an `App\Entity\User`. Inhalte haben keine Entities, nur String-IDs.

| Entity | Felder | Zweck |
| --- | --- | --- |
| `ShellcraftAttempt` | user, exerciseId, lessonId, answer (text), correct, usedHint, revealed, createdAt | Protokoll jeder Antwort; Quelle für Statistik und spätere Auswertungen |
| `ShellcraftCard` | user, exerciseId, box (1–5), dueAt, timesCorrect, timesWrong, lastAnsweredAt | Wiederholungsstand je Aufgabe; unique (user, exerciseId) |
| `ShellcraftLessonProgress` | user, lessonId, completedAt, bestScore | Schnelle Übersicht ohne Aggregation über Attempts |
| `ShellcraftProfile` | user (1:1), xp, streak, longestStreak, lastActiveDate, showOnLeaderboard | Zähler für Kopfzeile, Startseite und Rangliste |

Für die Wochen-Rangliste bekommt `ShellcraftAttempt` zusätzlich `xp` (die für diese Antwort vergebenen Punkte), damit
sich die Woche per `SUM(xp) … WHERE createdAt >= Montag` berechnen lässt.

`ShellcraftAttempt` wächst mit der Zeit, bleibt bei ein paar Benutzern aber klein. Es gibt kein Aufräumen, es landet im
normalen DB-Backup.

## Aufbau im Hub

Wie die anderen Tools:

```
src/Tool/Shellcraft/
  Controller/ShellcraftController.php       # Übersicht, Modul, Lektion, Wiederholung, Statistik
  Component/                           # Live Components: LessonPlayer, Terminal, FixEditor
  Content/                             # ContentLoader, Modelle (Module, Lesson, Exercise), Schema
  Checker/                             # AnswerChecker + je Regel eine Klasse (Exact, Tokens, Regex, Contains)
  Service/                             # ProgressService (XP, Streak, Leitner), StatsService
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

## Phasen

**Vorab:** Registrierung mit Einladungscode und Anzeigename (siehe „Benutzer & Registrierung“).

**Phase 1 (MVP)**

- `ContentLoader` und `validate`, die Aufgabentypen `explain`, `choice`, `command` und die Prüfregeln `exact`,
  `tokens` und `regex`
- Lektionen abspielen, `ShellcraftAttempt`, `ShellcraftLessonProgress`, `ShellcraftProfile` mit XP und Streak
- Übersicht mit Fortschritt je Modul und „Empfohlen als Nächstes“
- **Erste Lektionen schreiben**, parallel zum Bau oder direkt danach, damit es sofort etwas zum Ausprobieren gibt:
  Module 1 (Shell-Grundlagen) und 2 (Text durchsuchen & bearbeiten) mit je 2–3 Lektionen in `content/shellcraft/`.
  Sie dienen zugleich als Testdaten für `app:shellcraft:validate` und die Prüfregeln.

**Phase 2**

- `terminal` (Szenario-Terminal) und `fix` (Editor)
- Leitner-Wiederholung mit `ShellcraftCard` und der Seite „Heute fällig“
- Statistikseite, Abzeichen
- Rangliste (Woche und gesamt)
- Inhalt: Git, Docker, Compose

**Phase 3**

- Weitere Module (Make, SSH, WireGuard, systemd, Netzwerk)
- Falsches Dateisystem fürs Terminal, falls `scenario` nicht reicht
- Optional die echte Sandbox als eigener Dienst (eigenes Konzept)

## Offene Fragen

Keine. Entschieden am 02.12.2026: Name Shellcraft, Registrierung mit Einladungscode, Rangliste ja, Reihenfolge frei
mit Empfehlung, Inhalte schreibt Claude auf Zuruf und du prüfst sie.
