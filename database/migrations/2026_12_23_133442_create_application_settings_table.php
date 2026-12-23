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
        Schema::create('application_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('require_two_factor')->default(false);
            $table->boolean('registration_open')->default(true);
            $table->unsignedSmallInteger('default_new_item_minutes')->default(30);
            $table->unsignedSmallInteger('default_calendar_interval_minutes')->default(15);
            $table->unsignedTinyInteger('default_calendar_days')->default(5);
            $table->time('default_work_day_starts_at')->default('08:00:00');
            $table->time('default_work_day_ends_at')->default('17:00:00');
            $table->json('default_workdays')->default('[1,2,3,4,5]');
            $table->boolean('default_show_weekends')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('application_settings');
    }
};
