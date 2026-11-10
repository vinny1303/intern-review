<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Etappen aus dem Kurzbogen (08, S. 6 f.: S1 HTML-Tutorial bis S7 Kür begonnen), als Stammdaten je Zielgruppe
     * wie die Kriterien (F8). Welche Etappe ein Praktikant wann erreicht hat, steht in evaluation_milestone (O41).
     */
    public function up(): void
    {
        Schema::create('milestones', function (Blueprint $table) {
            $table->id();
            // Etappen gelten je Zielgruppe. Eine Zielgruppe mit Etappen lässt sich nicht löschen
            $table->foreignId('internship_type_id')->constrained()->restrictOnDelete();
            // Kürzel wie im Kurzbogen, z. B. S1
            $table->string('code');
            $table->string('name');
            $table->unsignedTinyInteger('sort_order');
            $table->timestamps();

            // je Zielgruppe jedes Kürzel nur einmal
            $table->unique(['internship_type_id', 'code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('milestones');
    }
};
