<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations: whether a focus item dropped in the calendar fills the free time after
     * it, instead of getting the new time box length, and the default for new users.
     */
    public function up(): void
    {
        Schema::table('user_settings', function (Blueprint $table) {
            $table->boolean('use_available_time')->default(false)->after('new_item_minutes');
        });

        Schema::table('application_settings', function (Blueprint $table) {
            $table->boolean('default_use_available_time')->default(false)->after('default_new_item_minutes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_settings', function (Blueprint $table) {
            $table->dropColumn('use_available_time');
        });

        Schema::table('application_settings', function (Blueprint $table) {
            $table->dropColumn('default_use_available_time');
        });
    }
};
