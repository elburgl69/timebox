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
 * Shown instead of something that loads from the server (useHttp) when that failed for want of a connection:
 * offline, or the server can't be reached. Try again asks the parent to load it once more; the parents also do
 * that by themselves when the network is back.
 */
const emit = defineEmits<{
    /** Load it once more. */
    retry: [];
}>();
</script>

<template>
    <div class="column items-start q-gutter-y-sm" data-test="connection-needed">
        <div class="row no-wrap items-center text-body2 text-muted">
            <q-icon name="cloud_off" size="sm" class="q-mr-sm" />
            {{ __("This can't be loaded without a connection.") }}
        </div>
        <q-btn
            flat
            dense
            no-caps
            color="primary"
            icon="refresh"
            :label="__('Try again')"
            @click="emit('retry')"
        />
    </div>
</template>
