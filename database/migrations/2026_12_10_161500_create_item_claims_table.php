<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('claimant_id')->constrained('users')->restrictOnDelete();
            $table->text('message');
            $table->string('status', 20)->default('pending');
            $table->timestamps();
            $table->unique(['item_report_id', 'claimant_id']);
            $table->index(['item_report_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_claims');
    }
};
