<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Derived values (averages, threshold, suggestion, ...) are calculated, not stored.
     * Everything except the intern is nullable because the evaluation is filled in step by step.
     */
    public function up(): void
    {
        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            // Unique: an intern has at most one evaluation (1:1).
            $table->foreignId('intern_id')->unique()->constrained()->cascadeOnDelete();

            // Belegkarte (counted on the last day)
            $table->unsignedTinyInteger('observation_days')->nullable();
            $table->unsignedTinyInteger('asked_unprompted_count')->nullable();          // NF
            $table->unsignedTinyInteger('self_tested_count')->nullable();               // TE
            $table->unsignedTinyInteger('needed_push_count')->nullable();               // AN
            $table->unsignedTinyInteger('talked_to_colleagues_count')->nullable();      // KO
            $table->unsignedTinyInteger('found_own_errors_count')->nullable();          // SF
            $table->unsignedTinyInteger('extra_initiative_count')->nullable();          // EI

            // Eichteil: was the planted error found?
            $table->boolean('found_error_obvious')->nullable();
            $table->boolean('found_error_edge_case')->nullable();
            $table->boolean('found_error_illogical')->nullable();

            // Entscheidung
            $table->enum('recommendation', ['weiterverfolgen', 'offen', 'nicht_weiterverfolgen'])->nullable();
            $table->text('justification')->nullable();
            $table->date('final_review_date')->nullable();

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
