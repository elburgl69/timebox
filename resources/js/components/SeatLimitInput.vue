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
/**
 * The number of seats of an organisation (requirement 1.8): a whole number of at least one, or empty for no
 * limit. Attributes such as label, error and data-test go to the input.
 */
const seatLimit = defineModel<number | null>({ required: true });

/** Store what the input holds as a number, or as null (no limit) when it is empty. */
function update(value: string | number | null): void {
    seatLimit.value = value === null || value === '' ? null : Number(value);
}
</script>

<template>
    <q-input
        :model-value="seatLimit"
        outlined
        clearable
        type="number"
        min="1"
        :hint="__('Leave empty for no limit')"
        @update:model-value="update"
    />
</template>
