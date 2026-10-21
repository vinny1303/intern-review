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
            // Every user belongs to exactly one department. The column is nullable only
            // because users and departments reference each other (head_id): a department
            // needs an existing user as its head. The application enforces the rule.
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
