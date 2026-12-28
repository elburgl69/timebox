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
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('roepnaam', 40)->nullable()->after('name');
            $table->string('tussenvoegsel', 25)->nullable()->after('roepnaam');
            $table->string('naam', 225)->nullable()->after('tussenvoegsel');
            $table->string('adres')->nullable()->after('naam');
            $table->string('postcode', 7)->nullable()->after('adres');
            $table->string('woonplaats')->nullable()->after('postcode');
            $table->string('mobiel', 15)->nullable()->after('woonplaats');
            $table->string('telefoon', 15)->nullable()->after('mobiel');
            $table->string('land')->nullable()->after('telefoon');
            $table->boolean('beheerder')->default(false)->after('land');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'roepnaam', 'tussenvoegsel', 'naam', 'adres', 'postcode',
                'woonplaats', 'mobiel', 'telefoon', 'land', 'beheerder',
            ]);
        });
    }
};
