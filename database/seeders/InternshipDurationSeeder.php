<?php

namespace Database\Seeders;

use App\Models\InternshipDuration;
use Illuminate\Database\Seeder;

class InternshipDurationSeeder extends Seeder
{
    /**
     * Die Dauern aus dem Blatt "Listen" der Excel, eine Liste für alle Zielgruppen.
     *
     * 9 Wochen ist laut Anleitung der Grundtakt des Praxissemesters.
     */
    public function run(): void
    {
        foreach ([1, 2, 3, 9] as $weeks) {
            InternshipDuration::firstOrCreate(['weeks' => $weeks]);
        }
    }
}
