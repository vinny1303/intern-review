<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Praktikanten Bewertung

Diese Anwendung ermöglich es einem Praktikanten anzulegen, aktiv zu beurteilen und ihnen eine Endeinteilung zu geben.

## Setup and use
Da dieses Repository privat ist, braucht man expliziten Zugriff um es zu klonen.
Mit dem richtigen Zugriff kann man

```bash
git clone https://github.com/vinny1303/intern-review.git
```

ausführen. Damit hat man das Projekt lokal auf dem Rechner.

Danach einmal
```bash
cd intern-review
```

und die Konsole befindet sich im richtigen Ordner

welcher port genau
Anmelde daten

Technische Voraussetzungen:
- PHP 8.4 oder neuer (mit SQLite)
- Comoposer
- Node.js 22

Um die Anwendung zu starten und zu benutzen muss man folgende Befehle ausführen:

```bash
composer run setup
```

Für Setup der Anwendung.

```bash
php artisan db:seed
```
Um die Datenbank zu befüllen.

```bash
composer run dev
```

Um das Frontend und Backend der Anwendung zu starten. 
Und danach auf den lokalen Port zugreifen.

## Documentation

Es gibt keine Dokumentationswebsite für diese Anwendung. Statt dessen befindet sich die gesamte Dokumentation im Dokument konzept.md.


Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
