<?php

/*
 * Timebox
 * Copyright (C) 2026 Leo van Elburg, assisted by Claude (Anthropic)
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published
 * by the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The focus item list became a tree: sub items keep one order under their parent (`position`), and each user
 * orders the top-level items of their own list (`focus_item_list_positions`), replacing `display_order`.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('focus_items', function (Blueprint $table) {
            $table->unsignedInteger('position')->default(0)->after('status');

            $table->index(['parent_id', 'position']);
        });

        Schema::create('focus_item_list_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('focus_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->timestamps();

            $table->unique(['user_id', 'focus_item_id']);
        });

        $focusItems = DB::table('focus_items')->orderBy('display_order')->orderBy('id')->get(['id', 'parent_id', 'user_id']);

        // Top-level items keep their place in their assignee's list.
        $focusItems->whereNull('parent_id')->groupBy('user_id')->each(
            fn ($items, $userId) => DB::table('focus_item_list_positions')->insert(
                $items->values()->map(fn (object $item, int $index): array => [
                    'user_id' => $userId,
                    'focus_item_id' => $item->id,
                    'position' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])->all(),
            ),
        );

        // Sub items are numbered under their parent in the order they had in their lists.
        $focusItems->whereNotNull('parent_id')->groupBy('parent_id')->each(
            fn ($items) => $items->values()->each(
                fn (object $item, int $index) => DB::table('focus_items')->where('id', $item->id)->update(['position' => $index + 1]),
            ),
        );

        Schema::table('focus_items', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'display_order']);
            $table->dropColumn('display_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('focus_items', function (Blueprint $table) {
            $table->unsignedInteger('display_order')->default(0)->after('status');

            $table->index(['user_id', 'display_order']);
        });

        // Number each user's focus items from 1: their top-level order first, then the rest as created.
        $positions = DB::table('focus_item_list_positions')->get()->keyBy(fn (object $row): string => $row->user_id.'-'.$row->focus_item_id);

        DB::table('focus_items')->orderBy('id')->get(['id', 'user_id'])
            ->groupBy('user_id')
            ->each(fn ($items, $userId) => $items
                ->sortBy(fn (object $item): array => [$positions->has($userId.'-'.$item->id) ? $positions[$userId.'-'.$item->id]->position : PHP_INT_MAX, $item->id])
                ->values()
                ->each(fn (object $item, int $index) => DB::table('focus_items')->where('id', $item->id)->update(['display_order' => $index + 1])));

        Schema::dropIfExists('focus_item_list_positions');

        Schema::table('focus_items', function (Blueprint $table) {
            $table->dropIndex(['parent_id', 'position']);
            $table->dropColumn('position');
        });
    }
};
