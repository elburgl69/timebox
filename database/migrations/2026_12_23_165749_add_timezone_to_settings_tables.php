<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations: the time zone a user's Outlook appointments are shown in, and the default for new users.
     */
    public function up(): void
    {
        Schema::table('user_settings', function (Blueprint $table) {
            $table->string('timezone', 64)->default('Europe/Amsterdam')->after('workdays');
        });

        Schema::table('application_settings', function (Blueprint $table) {
            $table->string('default_timezone', 64)->default('Europe/Amsterdam')->after('default_workdays');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_settings', function (Blueprint $table) {
            $table->dropColumn('timezone');
        });

        Schema::table('application_settings', function (Blueprint $table) {
            $table->dropColumn('default_timezone');
        });
    }
};
