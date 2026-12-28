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
import { computed } from 'vue';
import { useAppearance } from '@/composables/useAppearance';
import { __ } from '@/lib/i18n';
import type { Appearance } from '@/types';

const { appearance, updateAppearance } = useAppearance();

const options = computed<{ value: Appearance; icon: string; label: string }[]>(
    () => [
        { value: 'light', icon: 'light_mode', label: __('Light') },
        { value: 'dark', icon: 'dark_mode', label: __('Dark') },
        { value: 'system', icon: 'computer', label: __('System') },
    ],
);
</script>

<template>
    <q-btn-toggle
        :model-value="appearance"
        :options="options"
        no-caps
        unelevated
        rounded
        toggle-color="primary"
        @update:model-value="updateAppearance"
    />
</template>
