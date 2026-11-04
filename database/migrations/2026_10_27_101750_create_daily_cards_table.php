<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Tageskarte der Belegkarte: eine Zeile je Beobachtungstag (T1 bis T10).
     * Die Summen der Belegkarte werden daraus berechnet, nicht gespeichert.
     */
    public function up(): void
    {
        Schema::create('daily_cards', function (Blueprint $table) {
            $table->id();
            // gehört zum Bogen, wie die Einzelnoten; mit dem Bogen gelöscht
            $table->foreignId('evaluation_id')->constrained()->cascadeOnDelete();
            // Die Nummer T1, T2, … wird nicht gespeichert, sie ergibt sich aus dem Datum (O31)
            $table->date('observed_on');

            // Anzahl Striche je Kürzel an diesem Tag, Mehrfachnennung erlaubt
            $table->unsignedTinyInteger('asked_unprompted_count')->default(0);          // NF
            $table->unsignedTinyInteger('self_tested_count')->default(0);               // TE
            $table->unsignedTinyInteger('needed_push_count')->default(0);               // AN
            $table->unsignedTinyInteger('talked_to_colleagues_count')->default(0);      // KO
            $table->unsignedTinyInteger('found_own_errors_count')->default(0);          // SF
            $table->unsignedTinyInteger('extra_initiative_count')->default(0);          // EI

            // "Was ist heute aufgefallen?", ein Satz
            $table->text('note')->nullable();
            $table->timestamps();

            // jedes Datum höchstens einmal je Bogen
            $table->unique(['evaluation_id', 'observed_on']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_cards');
    }
};
