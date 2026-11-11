<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Wochenkarte der Belegkarte (09, S. 3): eine Zeile je Woche ab Woche 3 bis zur letzten Woche des Praktikums (O38).
     * In Woche 1 und 2 gelten die Tageskarten. Summen und Beobachtungstage werden berechnet, nicht gespeichert.
     */
    public function up(): void
    {
        Schema::create('weekly_cards', function (Blueprint $table) {
            $table->id();
            // gehört zum Bogen, wie die Tageskarten; mit dem Bogen gelöscht
            $table->foreignId('evaluation_id')->constrained()->cascadeOnDelete();
            // die Woche des Praktikums: 3 heißt W3
            $table->unsignedTinyInteger('week');

            // je Kürzel: an wie vielen Tagen der Woche, 0 bis 5. Gleiche Spalten wie bei der Tageskarte,
            // damit sich die Summen über beide Karten bilden lassen
            $table->unsignedTinyInteger('asked_unprompted_count')->default(0);          // NF
            $table->unsignedTinyInteger('self_tested_count')->default(0);               // TE
            $table->unsignedTinyInteger('needed_push_count')->default(0);               // AN
            $table->unsignedTinyInteger('talked_to_colleagues_count')->default(0);      // KO
            $table->unsignedTinyInteger('found_own_errors_count')->default(0);          // SF
            $table->unsignedTinyInteger('extra_initiative_count')->default(0);          // EI

            // „Was aufgefallen ist“, ein bis zwei Sätze
            $table->text('note')->nullable();

            // nur beim Praxissemester (internship_types.has_review_findings): aus dem Projekt statt aus der Beobachtung
            $table->unsignedSmallInteger('closed_tickets_count')->nullable();
            // Reviewbefunde F, T, A, D, S, W (W: wiederholt). Was D und S bedeuten, ist offen (O17)
            $table->unsignedSmallInteger('review_f_count')->nullable();
            $table->unsignedSmallInteger('review_t_count')->nullable();
            $table->unsignedSmallInteger('review_a_count')->nullable();
            $table->unsignedSmallInteger('review_d_count')->nullable();
            $table->unsignedSmallInteger('review_s_count')->nullable();
            $table->unsignedSmallInteger('review_w_count')->nullable();
            $table->timestamps();

            // jede Woche höchstens einmal je Bogen
            $table->unique(['evaluation_id', 'week']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('weekly_cards');
    }
};
