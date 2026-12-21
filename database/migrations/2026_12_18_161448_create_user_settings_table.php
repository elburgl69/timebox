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
        Schema::create('user_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('new_item_minutes')->default(30);
            $table->unsignedSmallInteger('calendar_interval_minutes')->default(15);
            $table->unsignedTinyInteger('calendar_days')->default(5);
            $table->time('work_day_starts_at')->default('08:00:00');
            $table->time('work_day_ends_at')->default('17:00:00');
            $table->json('workdays')->default('[1,2,3,4,5]');
            $table->boolean('show_weekends')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_settings');
    }
};
