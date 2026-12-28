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
import { Link } from '@inertiajs/vue3';
import AppLogo from '@/components/AppLogo.vue';
import LocaleSwitcher from '@/components/LocaleSwitcher.vue';
import SourceCodeLink from '@/components/SourceCodeLink.vue';
import { home } from '@/routes';

const { title = '', description = '' } = defineProps<{
    /**
     * The page's heading: English text this layout translates, which pages mark with `translatable()`.
     */
    title?: string;
    /** A line under the heading, translated like the title. */
    description?: string;
}>();
</script>

<template>
    <q-layout view="hHh lpr fff">
        <q-page-container>
            <q-page class="flex flex-center q-pa-md">
                <div class="absolute-top-right q-pa-md">
                    <LocaleSwitcher />
                </div>
                <div class="full-width" style="max-width: 400px">
                    <div class="column items-center q-mb-lg">
                        <Link
                            :href="home()"
                            class="q-mb-md"
                            style="text-decoration: none"
                            :aria-label="__(title)"
                        >
                            <AppLogo :show-name="false" size="48px" />
                        </Link>
                        <h1 class="text-h6 q-my-none text-center">
                            {{ __(title) }}
                        </h1>
                        <p
                            class="text-body2 text-muted text-center q-mt-sm q-mb-none"
                        >
                            {{ __(description) }}
                        </p>
                    </div>

                    <slot />

                    <div
                        v-if="$page.props.sourceCodeUrl"
                        class="text-center q-mt-xl"
                    >
                        <SourceCodeLink />
                    </div>
                </div>
            </q-page>
        </q-page-container>
    </q-layout>
</template>
