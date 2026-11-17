# Praktikantenbewertung

Diese Anwendung ermöglicht es, Praktikanten anzulegen, sie während des Praktikums zu beurteilen und ihnen eine abschließende Bewertung zu geben.
Sie löst die Excel-Datei „Bewertungsmatrix Praktika“ ab. Der Abteilungsleiter legt Praktikanten an und gibt die Bewertung am Ende frei. Der Betreuer führt den Bewertungsbogen (Eichteil, Belegkarte, Einzelnoten, Entscheidung). Die Anwendung rechnet daraus Schnitte, Schwelle und einen Vorschlag aus.

## Technik

| Kategorie | verwendete Technologie | Begründung |
| --- | --- | --- |
| Programmiersprache | PHP 8.5 | vorgegeben (aktuellste Version für Integration mit Zielsystem) |
| Framework | Laravel 13 | vorgegeben (aktuellste Version für Integration mit Zielsystem) |
| Datenbank | MySQL 26.10 | aktuellste Version für Integration mit Zielsystem |
| Oberfläche | Blade mit Tailwind CSS 4 | Formulare und Tabellen, die der Server erzeugt. Das vermeidet unnötiges JavaScript |
| Build | Vite 8 | baut das CSS |
| Tests | Pest 4 | minimal klein für Tests |
| Formatierung | Laravel Pint | einfache Formatierung, funktioniert automatisch |
| KI-Unterstützung | Claude Code mit Opus 5.5 | schnellere, sauberere und einfachere Bearbeitung und Erstellung der Anwendung |

## Einrichten und starten

### Voraussetzungen
- Git (zum Klonen)
- PHP 8.4 oder neuer (mit den Erweiterungen `pdo_mysql` und, für die Tests, `pdo_sqlite`)
- MySQL 26.10 (läuft auch mit MySQL 8.0). Der Server muss installiert sein und laufen, der Benutzer aus der `.env` braucht das Recht, eine Datenbank anzulegen (z. B. `root`)
- Composer
- Node.js 22
- Internetverbindung (beim Einrichten werden Pakete heruntergeladen)

### Projekt klonen
Da dieses Repository privat ist, braucht man expliziten Zugriff, um es zu klonen.
Mit dem richtigen Zugriff kann man

```bash
git clone https://github.com/vinny1303/intern-review.git
cd intern-review
```

ausführen. Damit hat man das Projekt lokal auf dem Rechner, und die Konsole befindet sich im richtigen Ordner.

### Einrichten
Zuerst die Einstellungen anlegen (unter Windows `copy` statt `cp`):

```bash
cp .env.example .env
```

In der `.env` die Zugangsdaten zu MySQL eintragen (`DB_USERNAME`, `DB_PASSWORD`). Die Datenbank `intern_review` muss es noch nicht geben, die legt der nächste Schritt selbst an.

Den MySQL-Server starten (siehe [Starten](#starten)), denn der nächste Schritt legt die Tabellen an.

Dann einmal die Anwendung einrichten (Pakete installieren, Datenbank und Tabellen anlegen, Oberfläche bauen):

```bash
composer run setup
```

Danach die Datenbank mit Testdaten befüllen:

```bash
php artisan db:seed
```

### Starten
**1. MySQL-Server starten.** Läuft MySQL als Windows-Dienst, ist er schon gestartet. Bei einer Installation aus dem ZIP-Archiv in einem eigenen Terminal, mit den Pfaden der eigenen Installation:

```bash
<MySQL-Ordner>/bin/mysqld --defaults-file=<MySQL-Ordner>/my.ini --console
```

Der Server ist bereit, wenn „ready for connections“ erscheint. Das Terminal bleibt offen, solange man arbeitet. Beenden mit `<MySQL-Ordner>/bin/mysqladmin -u root shutdown`.

**2. Anwendung starten.** In einem zweiten Terminal im Projektordner Frontend und Backend starten:

```bash
composer run dev
```

Die Anwendung ist danach unter http://localhost:8000 erreichbar.

### Anmelden
Es gibt zwei Abteilungen mit fünf Benutzern. Das Passwort ist bei allen `password`.

| Rolle | E-Mail-Adresse |
|---|---|
| Abteilungsleiter Entwicklung (kann auch Betreuer sein) | leiter@example.com |
| Betreuer Entwicklung | betreuer@example.com |
| Betreuer Entwicklung | betreuer2@example.com |
| Abteilungsleiter Vertrieb | leiter.vertrieb@example.com |
| Betreuer Vertrieb | betreuer.vertrieb@example.com |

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
