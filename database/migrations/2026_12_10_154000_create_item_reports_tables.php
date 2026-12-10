<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_reports', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10);
            $table->string('title', 120);
            $table->text('description');
            $table->string('category', 30);
            $table->date('occurred_on');
            $table->string('location', 150);
            $table->foreignId('reporter_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('open');
            $table->string('photo_path')->nullable();
            $table->timestamps();
            $table->index(['type', 'status']);
            $table->index(['category', 'status']);
            $table->index(['reporter_id', 'status']);
            $table->index(['occurred_on', 'type']);
        });

        Schema::create('item_report_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 30);
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['item_report_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_report_activities');
        Schema::dropIfExists('item_reports');
    }
};
