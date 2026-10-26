<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Stammdaten wie die Zielgruppen: die Dauern aus dem Blatt "Listen" der Excel
     */
    public function up(): void
    {
        Schema::create('internship_durations', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('weeks')->unique();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('internship_durations');
    }
};
