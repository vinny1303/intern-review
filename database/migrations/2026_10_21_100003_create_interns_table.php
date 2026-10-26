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
            $table->date('start_date');
            // immer gespeichert: eingetragen (Praxissemester) oder aus von + Dauer berechnet
            $table->date('end_date');
            $table->foreignId('internship_duration_id')->constrained()->restrictOnDelete();
            $table->text('tasks')->nullable();
            $table->string('tool')->nullable();
            $table->foreignId('internship_type_id')->constrained()->restrictOnDelete();
            // die Abteilung von Betreuer und Praktikant ist dasselbe, wird nicht hier gespeichert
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
