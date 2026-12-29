<!--
  Timebox
  Copyright (C) 2026 Leo van Elburg, assisted by Claude (Anthropic)

  This program is free software: you can redistribute it and/or modify
  it under the terms of the GNU Affero General Public License as published
  by the Free Software Foundation, either version 3 of the License, or
  (at your option) any later version.

  This program is distributed in the hope that it will be useful,
  but WITHOUT ANY WARRANTY; without even the implied warranty of
  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
  GNU Affero General Public License for more details.

  You should have received a copy of the GNU Affero General Public License
  along with this program.  If not, see <https://www.gnu.org/licenses/>.
-->

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import LocaleFlag from '@/components/LocaleFlag.vue';
import LocaleOptions from '@/components/LocaleOptions.vue';

/**
 * The language switcher: shows the current language's flag, and opens a menu
 * with each language's flag and name (LocaleOptions).
 */
const page = usePage();

const current = computed(
    () =>
        page.props.locales.find(({ code }) => code === page.props.locale) ??
        page.props.locales[0],
);
</script>

<template>
    <q-btn
        flat
        round
        dense
        :aria-label="__('Language: :language', { language: current.label })"
        data-test="locale-switcher"
    >
        <LocaleFlag :locale="current.code" />
        <q-tooltip>{{ current.label }}</q-tooltip>

        <q-menu anchor="bottom right" self="top right">
            <LocaleOptions compact style="min-width: 168px" />
        </q-menu>
    </q-btn>
</template>
