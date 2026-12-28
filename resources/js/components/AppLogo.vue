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

const { showName = true, size = '32px' } = defineProps<{
    /** Show the application's name next to the logo (default true). */
    showName?: boolean;
    /** The logo's width and height, as a CSS length (default 32px). */
    size?: string;
}>();

const name = usePage().props.name;
</script>

<template>
    <div class="row items-center no-wrap">
        <!-- The application icon, also the favicon: a calendar with one time box in teal. -->
        <q-avatar :size="size" square>
            <img src="/favicon.svg" alt="" />
        </q-avatar>
        <span v-if="showName" class="q-ml-sm text-weight-bold ellipsis">
            {{ name }}
        </span>
    </div>
</template>
