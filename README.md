# Praktikantenbewertung

Diese Anwendung ermöglicht es, Praktikanten anzulegen, sie während des Praktikums zu beurteilen und ihnen eine abschließende Bewertung zu geben.
Sie löst die Excel-Datei „Bewertungsmatrix Praktika“ ab. Der Abteilungsleiter legt Praktikanten an und gibt die Bewertung am Ende frei. Der Betreuer führt den Bewertungsbogen (Eichteil, Belegkarte, Einzelnoten, Entscheidung). Die Anwendung rechnet daraus Schnitte, Schwelle und einen Vorschlag aus.

## Ablauf

1. Der Abteilungsleiter legt den Praktikanten an.
2. Der Betreuer füllt während des Praktikums den Bewertungsbogen aus.
3. Die Anwendung rechnet darauf laufend Schnitte, Schwelle und Vorschlag aus.
4. Der Betreuer wählt seine Empfehlung, begründet sie und schließt die Bewertung ab. Danach kann er sie nicht mehr ändern. (Status "zur Prüfung")
5. Der Abteilungsleiter gibt die Bewertung frei (Endabnahme). Danach ist sie für alle gesperrt (Status "freigegeben)

## Fachbegriffe
Die Rechenregeln im Detail stehen in `docs\konzept.md`, Kapitel 5


- **Zielgruppe:** Art des Praktikums: Schülerpraktikum, Orientierung, Azubi-Anwärter, Festanstellung / Dual-Studium oder Praxissemester. Davon hängt ab, ob benotet wird und welche Regeln gelten.
- **Bereich:** Die Kriterien sind in drei Bereiche gegliedert: fachlich, sachlich und persönlich.
- **Eichteil:** Der Praktikant soll in einer vorgegebenen Datei drei eingebaute Fehler finden (offensichtlich, Sonderfall, unsinnige Logik). Daraus ergibt sich der Prüfblick: gefundene Fehler + 1, also Note 1 bis 4. Den Eichteil gibt es nur bei Zielgruppen mit Noten.
- **Belegkarte:** Der Betreuer hält fest, was er beobachtet: in Woche 1 und 2 eine Tageskarte je Tag, ab Woche 3 eine Wochenkarte je Woche. Angekreuzt werden Kürzel wie NF (von selbst nachgefragt), TE (selbst getestet) oder AN (musste angeschoben werden). Bei weniger als 4 Beobachtungstagen (Praxissemester: 4 Wochenkarten) ist die Auszählung nicht belastbar. Dann zählen die Noten, die aus der Belegkarte kommen, als n.b.
- **Einzelnoten:** Am Ende bewertet der Betreuer jedes Kriterium mit 1 (nicht erfüllt) bis 4 (deutlich über Erwartung) oder n.b. (nicht beobachtet, zählt nicht in den Schnitt).
- **Etappen:** Beim Schülerpraktikum und bei der Orientierung gibt es keine Noten. Stattdessen trägt der Betreuer ein, wann der Praktikant welche Etappe (S1 bis S7) erreicht hat.
- **Belastbar?:** prüft, ob genug beobachtet wurde. Gibt es in einem Bereich mehr n.b. als erlaubt (Praxissemester 1, sonst 2), ist die Bewertung „nicht belastbar“.
- **Schwelle:** Mindestanforderung je Zielgruppe, erfüllt oder nicht erfüllt. Azubi-Anwärter: Schnitt fachlich mindestens 3 und keine 1 im Sachlichen. Festanstellung und Praxissemester: Schnitt fachlich mindestens 3,5, mindestens eine 4 im Fachlichen, nirgends eine 1 und Schnitt persönlich mindestens 3.
- **Vorschlag:** ergibt sich aus der Schwelle. Erfüllt: „weiterverfolgen“. Nicht erfüllt, aber Schnitt fachlich mindestens 2,5: „offen“. Sonst: „nicht weiterverfolgen“.
- **Entscheidung:** Der Betreuer wählt seine Empfehlung („weiterverfolgen“ oder „nicht weiterverfolgen“) und begründet sie. Weicht sie vom Vorschlag ab, wird sie als „abweichend“ markiert. Bei Zielgruppen ohne Noten schreibt er stattdessen eine Beobachtung in drei Sätzen.

## Technik

| Kategorie | verwendete Technologie | Begründung |
| --- | --- | --- |
| Programmiersprache | PHP 8.5 | vorgegeben (aktuellste Version für Integration mit Zielsystem) |
| Framework | Laravel 13 | vorgegeben (aktuellste Version für Integration mit Zielsystem) |
| Datenbank | MySQL 26.10 | aktuellste Version für Integration mit Zielsystem |
| Oberfläche | Blade mit Tailwind CSS 4 | Formulare und Tabellen, die der Server erzeugt. Das vermeidet unnötiges JavaScript |
| Build | Vite 8 | baut das CSS |
| Tests | Pest 4 | von der Aufgabe verlangt. Tests sind einfach lesbar, kurz und übersichtlich |
| Formatierung | Laravel Pint | einfache Formatierung, funktioniert automatisch |
| KI-Unterstützung | Claude Code mit Opus 5.5 | Unterstützung beim Schreiben von Code und Tests, Ergebnisse selbst geprüft |

## Einrichten und starten

### Voraussetzungen

- Git (zum Klonen)
- PHP 8.4 oder neuer (entwickelt mit 8.5), mit den Erweiterungen `pdo_mysql` und, für die Tests, `pdo_sqlite`
- MySQL 26.10 (läuft auch mit MySQL 8.0). Der Server muss installiert sein, der Benutzer aus der `.env` braucht das Recht, eine Datenbank anzulegen (z. B. `root`)
- Composer
- Node.js 22.12 oder neuer (npm ist dabei)
- Internetverbindung (beim Einrichten werden Pakete heruntergeladen)

### Projekt klonen

Da dieses Repository privat ist, braucht man expliziten Zugriff, um es zu klonen. Mit dem richtigen Zugriff:

```bash
git clone https://github.com/vinny1303/intern-review.git
cd intern-review
```

Damit hat man das Projekt lokal auf dem Rechner, und die Konsole befindet sich im richtigen Ordner.

### MySQL-Server starten

Das ist vor dem Einrichten und vor jedem Start der Anwendung nötig.

Läuft MySQL als Windows-Dienst, ist er schon gestartet. Bei einer Installation aus dem ZIP-Archiv in einem eigenen Terminal, mit den Pfaden der eigenen Installation:

```bash
<MySQL-Ordner>/bin/mysqld --defaults-file=<MySQL-Ordner>/my.ini --console
```

Der Server ist bereit, wenn „ready for connections“ erscheint. Das Terminal bleibt offen, solange man arbeitet. Beenden mit `<MySQL-Ordner>/bin/mysqladmin -u root shutdown`.

### Einrichten (einmalig)

**1. Einstellungen anlegen** (unter Windows `copy` statt `cp`):

```bash
cp .env.example .env
```

**2. Zugangsdaten eintragen.** In der `.env` die Zugangsdaten zu MySQL eintragen (`DB_USERNAME`, `DB_PASSWORD`). Die Datenbank `intern_review` muss es noch nicht geben, die legt der nächste Schritt selbst an.

**3. Anwendung einrichten.** Installiert die Pakete, legt Datenbank und Tabellen an und baut die Oberfläche:

```bash
composer run setup
```

**4. Testdaten einspielen:**

```bash
php artisan db:seed
```

### Anwendung starten

MySQL muss laufen (siehe oben). Dann in einem weiteren Terminal im Projektordner Frontend und Backend starten:

```bash
composer run dev
```

Die Anwendung ist danach unter http://localhost:8000 erreichbar.

### Anmelden

Es gibt zwei Abteilungen mit fünf Benutzern. Das Passwort ist bei allen `password`. Diese Testbenutzer sind nur für die lokale Entwicklung gedacht, im Zielsystem darf der Seeder nicht laufen.

| Rolle | E-Mail-Adresse |
|---|---|
| Abteilungsleiter Entwicklung (kann auch Betreuer sein) | leiter@example.com |
| Betreuer Entwicklung | betreuer@example.com |
| Betreuer Entwicklung | betreuer2@example.com |
| Abteilungsleiter Vertrieb | leiter.vertrieb@example.com |
| Betreuer Vertrieb | betreuer.vertrieb@example.com |

### Häufige Fehler

| Meldung | Lösung |
| --- | --- |
| `could not find driver` | `pdo_mysql` bzw. `pdo_sqlite` in der `php.ini` aktivieren |
| `Access denied for user` | Zugangsdaten in der `.env` prüfen |
| `Vite manifest not found` | `npm run build` ausführen oder mit `composer run dev` starten |
| Port 8000 belegt | anderen Port nehmen: `php artisan serve --port=8001` |

## Nützliche Befehle

| Befehl | Nutzen |
| --- | --- |
| `php artisan test` | alle Tests ausführen (laufen mit SQLite im Arbeitsspeicher, ohne MySQL-Server) |
| `php artisan migrate:fresh --seed` | Datenbank neu aufsetzen, mit Testdaten |
| `vendor/bin/pint` | Code formatieren |
| `composer audit` | installierte Pakete auf bekannte Sicherheitslücken prüfen |
| `composer update` | Pakete aktualisieren, um bekannte Sicherheitslücken zu schließen. Danach alle Tests laufen lassen |

## Aufbau

| Ort | Inhalt |
| --- | --- |
| `app/Services/EvaluationResult.php` | alle Rechenregeln an einer Stelle: Schnitte, Belastbar?, Schwelle, Vorschlag |
| `app/Policies/` | Rechte: wer welche Bewertung sehen und bearbeiten darf |
| `app/Http/Requests/` | Prüfung der Formulare, mit Fehlermeldungen |
| `app/Models/` | Tabellen als Models mit ihren Beziehungen |
| `database/migrations/`, `database/seeders/` | Migrationen und Testdaten |
| `resources/views/` | Seiten und Komponenten (Blade) |
| `tests/Feature/` | Tests (Pest) |

## Dokumentation

Es gibt keine Dokumentationswebsite für diese Anwendung. Stattdessen liegt die Dokumentation im Ordner `docs/`:

- `docs/konzept.md`: Anforderungen, Rechenregeln, offene Punkte
- `docs/datenmodell.drawio`: Datenmodell, mit draw.io öffnen
- `docs/arbeitsjournal.md`: was an welchem Tag gemacht und entschieden wurde