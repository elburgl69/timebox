<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('focus_items', function (Blueprint $table) {
            $table->unsignedInteger('display_order')->default(0)->after('status');

            $table->index(['user_id', 'display_order']);
        });

        // Number each user's existing focus items from 1, in the order they were created.
        DB::table('focus_items')->orderBy('user_id')->orderBy('id')->get(['id', 'user_id'])
            ->groupBy('user_id')
            ->each(fn ($focusItems) => $focusItems->values()->each(
                fn (object $focusItem, int $index) => DB::table('focus_items')
                    ->where('id', $focusItem->id)
                    ->update(['display_order' => $index + 1]),
            ));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('focus_items', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'display_order']);
            $table->dropColumn('display_order');
        });
    }
};
