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
import LocaleController from '@/actions/App/Http/Controllers/LocaleController';
import LocaleFlag from '@/components/LocaleFlag.vue';
import type { LocaleCode } from '@/lib/i18n';

/**
 * The languages to choose from, each with its flag and name: the language switcher's menu, and on a phone the
 * user menu. The server remembers the choice.
 */
defineProps<{
    /** Flags in a narrow column, for a menu of only the languages; otherwise they line up with other menu items. */
    compact?: boolean;
}>();

const page = usePage();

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
    <q-list>
        <q-item
            v-for="option in page.props.locales"
            :key="option.code"
            v-close-popup
            clickable
            :active="option.code === page.props.locale"
            active-class="text-primary"
            :data-test="`locale-option-${option.code}`"
            @click="choose(option.code)"
        >
            <q-item-section
                avatar
                :style="compact ? 'min-width: 32px' : undefined"
            >
                <LocaleFlag :locale="option.code" />
            </q-item-section>
            <q-item-section>{{ option.label }}</q-item-section>
            <q-item-section v-if="option.code === page.props.locale" side>
                <q-icon name="check" color="primary" size="xs" />
            </q-item-section>
        </q-item>
    </q-list>
</template>
