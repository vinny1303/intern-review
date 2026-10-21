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
            // Jeder Nutzer gehört zu genau einer Abteilung
            // ist nullable, weil Abteilung einen Nutzer braucht,
            // der sie leitet -> ein Nutzer muss einer Abteilung angehören
            // es würde sich widersprechen 
            $table->foreignId('department_id')->nullable()->after('email')->constrained()->restrictOnDelete();
            $table->boolean('active')->default(true)->after('department_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
            $table->dropColumn('active');
        });
    }
};
