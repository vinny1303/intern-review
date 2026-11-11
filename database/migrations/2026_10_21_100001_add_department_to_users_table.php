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
        Schema::table('users', function (Blueprint $table) {
            // nullable, obwohl jeder Nutzer zu einer Abteilung gehört: Eine Abteilung braucht beim Anlegen
            // schon ihren Leiter (head_id), der Leiter bekommt seine Abteilung also erst danach
            $table->foreignId('department_id')->nullable()->after('email')->constrained()->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
        });
    }
};
