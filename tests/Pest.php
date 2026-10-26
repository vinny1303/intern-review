<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Pest-Einstellungen
|--------------------------------------------------------------------------
|
| Pest-Tests in tests/Feature laufen mit derselben TestCase-Klasse wie die
| PHPUnit-Tests und bekommen für jeden Test eine frische Datenbank.
| Die bestehenden PHPUnit-Testklassen sind davon nicht betroffen, sie laufen weiter wie bisher.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Gemeinsame Hilfsfunktionen
|--------------------------------------------------------------------------
|
| Funktionen, die mehrere Pest-Dateien brauchen. Sie stehen hier, damit jede
| Testdatei auch allein läuft.
|
*/

/**
 * Die drei Felder des Eichteils: gefunden (true), nicht gefunden (false) oder noch offen (null).
 *
 * @return array{found_error_obvious: ?bool, found_error_edge_case: ?bool, found_error_illogical: ?bool}
 */
function calibrationAnswers(?bool $obvious, ?bool $edgeCase, ?bool $illogical): array
{
    return [
        'found_error_obvious' => $obvious,
        'found_error_edge_case' => $edgeCase,
        'found_error_illogical' => $illogical,
    ];
}
