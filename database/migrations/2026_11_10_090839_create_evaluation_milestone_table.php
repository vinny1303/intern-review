<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Erreichte Etappen: eine Zeile je Bewertung und Etappe, mit dem Tag, an dem sie erreicht wurde.
     * Gibt es keine Zeile, ist die Etappe noch nicht erreicht. Ein eigenes Feld „erreicht ja/nein“ braucht es deshalb nicht.
     */
    public function up(): void
    {
        Schema::create('evaluation_milestone', function (Blueprint $table) {
            // gehört zum Bogen wie die Tageskarten; mit dem Bogen gelöscht
            $table->foreignId('evaluation_id')->constrained()->cascadeOnDelete();
            // eine Etappe, die schon erreicht wurde, lässt sich nicht löschen
            $table->foreignId('milestone_id')->constrained()->restrictOnDelete();
            $table->date('reached_on');
            $table->timestamps();

            // je Bewertung jede Etappe nur einmal
            $table->primary(['evaluation_id', 'milestone_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evaluation_milestone');
    }
};
