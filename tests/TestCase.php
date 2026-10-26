<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Die Tests brauchen kein gebautes CSS. Ohne withoutVite() bräuchte jede Seite
     * das Vite-Manifest aus "npm run build", sonst bricht @vite im Layout ab.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }
}
