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
