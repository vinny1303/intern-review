## Praktikanten Bewertung

Diese Anwendung ermöglich es einem Praktikanten anzulegen, aktiv zu beurteilen und ihnen eine Endeinteilung zu geben.

## Einrichten und starten

### Voraussetzungen
- PHP 8.4 oder neuer (mit SQLite)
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
Einmal die Anwendung einrichten (Pakete installieren, `.env` und Datenbank anlegen, Oberfläche bauen):

```bash
composer run setup
```

Danach die Datenbank mit Testdaten befüllen:

```bash
php artisan db:seed
```

### Starten
Frontend und Backend der Anwendung starten:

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

## Documentation

Es gibt keine Dokumentationswebsite für diese Anwendung. Statt dessen befindet sich die gesamte Dokumentation im Dokument konzept.md.

## Technik

| Kategorie | verwendete Technologie | Begründung |
| --- | --- | --- |
| Programmiersprache | PHP 8.5 | vorgegeben (aktuellste Version) |
| Framework | Laravel 13 | vorgegeben (aktuellste Version) |
| Datenbank | SQLite | 
| Oberfläche | Blade mit Tailwind CSS 4 | Formulare und Tabellen, die der Server erzeugt, vermeidet unnötiges JavaScript |
| Build | Vite 8 | baut CSS |
| Tests | Pest 4 | minimal klein für Tests |
| Formatierung | Laravel Pint | einfache Formatierung, funktioniert automatisch |
| KI Unterstützung | Claude Code Opus 5.5 | schnellere, saubere und einfachere Bearbeitung und Erstellung der Anwendung |



## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
