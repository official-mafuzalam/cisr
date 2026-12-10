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
            $table->string('role', 20)->default('requester')->index();
            $table->string('requester_type', 20)->nullable();
            $table->string('university_id', 30)->nullable()->unique();
            $table->string('phone', 20)->nullable();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
            $table->dropUnique(['university_id']);
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'requester_type', 'university_id', 'phone', 'is_active']);
        });
    }
};
