<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('internship_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            // falsch bei Schülerpraktikum und Orientierung: keine Noten, deshalb entfallen Schwelle und „Belastbar?“
            $table->boolean('is_graded')->default(true);
            // welche Schwellenregel gilt: Azubi-Regel oder Festanstellungs-Regel; leer, wenn nicht benotet wird
            $table->enum('threshold_rule', ['apprentice', 'employment'])->nullable();
            // so viele n.b. darf ein Bereich höchstens haben, mehr heißt: Bewertung nicht belastbar („Belastbar?“)
            $table->unsignedTinyInteger('max_not_observed_per_area')->default(2);
            // wahr bei allen Zielgruppen mit Noten (O28): es gibt einen Eichteil, daraus der Prüfblick
            $table->boolean('has_calibration')->default(false);
            // wahr für Praxissemester: Wochenkarten mit abgeschlossenen Tickets und Reviewbefunden (09, S. 3)
            $table->boolean('has_review_findings')->default(false);
            // Praxissemester: ab so vielen Wochenkarten ist die Auszählung belastbar (09, S. 3, O20). Leer: es zählen die Beobachtungstage
            $table->unsignedTinyInteger('min_weekly_cards')->nullable();
            // so viele Wochen dauert ein Praktikum dieser Zielgruppe mindestens, Praxissemester 9 (10, S. 7; O38). Leer: keine Mindestdauer
            $table->unsignedTinyInteger('min_weeks')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('internship_types');
    }
};
