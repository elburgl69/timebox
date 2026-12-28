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
type Props = {
    /** The heading text. */
    title: string;
    /** A line of muted text under the heading. */
    description?: string;
    /**
     * `small` for a section within a page, `default` (larger, with more space below) for the page itself.
     */
    variant?: 'default' | 'small';
};

withDefaults(defineProps<Props>(), {
    variant: 'default',
});
</script>

<template>
    <header :class="variant === 'small' ? 'q-mb-md' : 'q-mb-lg'">
        <h2
            class="q-my-none"
            :class="
                variant === 'small'
                    ? 'text-subtitle1 text-weight-medium'
                    : 'text-h6'
            "
        >
            {{ title }}
        </h2>
        <p v-if="description" class="text-body2 text-muted q-mb-none">
            {{ description }}
        </p>
    </header>
</template>
