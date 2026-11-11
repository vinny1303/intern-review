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
        Schema::create('interns', function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('last_name');
            // von und bis werden bei allen Zielgruppen eingetragen, die Dauer in Wochen wird daraus berechnet (O38)
            $table->date('start_date');
            $table->date('end_date');
            $table->text('tasks')->nullable();
            $table->string('tool')->nullable();
            $table->foreignId('internship_type_id')->constrained()->restrictOnDelete();
            // die Abteilung des Praktikanten ist die seines Betreuers, deshalb keine eigene Spalte
            $table->foreignId('mentor_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('interns');
    }
};
