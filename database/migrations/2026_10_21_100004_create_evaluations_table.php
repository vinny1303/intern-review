<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * abgeleitete Werte (Durchschnitt, Schwelle, Empfehlung) werden berechnet, nicht hinterlegt
     * die Belegkarte steht in den Tageskarten (daily_cards), ihre Summen werden ebenfalls berechnet
     * Eichteil und Entscheidung sind nullable, weil leer dort "noch offen" bedeutet
     * und die Evaluation Stück für Stück ausgefüllt wird
     */
    public function up(): void
    {
        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            // Unique: ein Praktikant hat maximal eine Evaluation (1:1)
            $table->foreignId('intern_id')->unique()->constrained()->cascadeOnDelete();

            // Eichteil: wurde der eingebaute Fehler gefunden?
            $table->boolean('found_error_obvious')->nullable();
            $table->boolean('found_error_edge_case')->nullable();
            $table->boolean('found_error_illogical')->nullable();

            // Entscheidung. „offen“ heißt noch nicht entschieden, dann bleibt recommendation leer (O32)
            $table->enum('recommendation', ['pursue', 'do_not_pursue'])->nullable();
            $table->text('justification')->nullable();

            // Kurzbogen bei Zielgruppen ohne Noten (08, S. 6 f.; O42). justification ist dort die Beobachtung (O39)
            $table->enum('self_typing', ['throughout', 'mostly', 'rarely'])->nullable();
            $table->enum('asked_when_stuck', ['yes', 'only_when_prompted', 'no'])->nullable();
            $table->boolean('tried_beyond_task')->nullable();
            $table->boolean('ai_use_detected')->nullable();
            // nur bei KI-Nutzung: „dann im Einzelfall umgeschwenkt auf: …“
            $table->string('ai_switched_to')->nullable();

            $table->date('final_review_date')->nullable();

            // Ablauf (O26): in Arbeit → zur Prüfung (Betreuer hat abgeschlossen) → freigegeben (Leiter, Endabnahme)
            $table->enum('status', ['in_progress', 'submitted', 'approved'])->default('in_progress');
            // wann der Betreuer abgeschlossen hat (Bewertungsvorschlag); das Datum der Endabnahme ist final_review_date
            $table->date('submitted_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evaluations');
    }
};
