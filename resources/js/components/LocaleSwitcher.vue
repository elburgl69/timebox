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
import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import LocaleController from '@/actions/App/Http/Controllers/LocaleController';
import LocaleFlag from '@/components/LocaleFlag.vue';
import type { LocaleCode } from '@/lib/i18n';

/**
 * The language switcher: shows the current language's flag, and opens a menu
 * with each language's flag and name. The server remembers the choice.
 */
const page = usePage();

const current = computed(
    () =>
        page.props.locales.find(({ code }) => code === page.props.locale) ??
        page.props.locales[0],
);

/**
 * Switch to the chosen language; the server stores it for the user and in a cookie. Choosing the current
 * language does nothing.
 */
function choose(code: LocaleCode): void {
    if (code !== page.props.locale) {
        router.put(
            LocaleController(),
            { locale: code },
            { preserveScroll: true, preserveState: true },
        );
    }
}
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
            <q-list style="min-width: 168px">
                <q-item
                    v-for="option in page.props.locales"
                    :key="option.code"
                    v-close-popup
                    clickable
                    :active="option.code === current.code"
                    active-class="text-primary"
                    :data-test="`locale-option-${option.code}`"
                    @click="choose(option.code)"
                >
                    <q-item-section avatar style="min-width: 32px">
                        <LocaleFlag :locale="option.code" />
                    </q-item-section>
                    <q-item-section>{{ option.label }}</q-item-section>
                    <q-item-section v-if="option.code === current.code" side>
                        <q-icon name="check" color="primary" size="xs" />
                    </q-item-section>
                </q-item>
            </q-list>
        </q-menu>
    </q-btn>
</template>
