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
import { ref, useTemplateRef } from 'vue';

/**
 * A Quasar text field for passwords with a show / hide toggle.
 * Other attributes (label, autocomplete, error, error-message, ...) go straight to q-input.
 */
defineOptions({ inheritAttrs: false });

/** The password (v-model). */
const model = defineModel<string>({ default: '' });

const showPassword = ref(false);
const inputRef = useTemplateRef('inputRef');

defineExpose({
    /** Put the cursor in the password field. */
    focus: () => inputRef.value?.focus(),
});
</script>

<template>
    <q-input
        ref="inputRef"
        v-model="model"
        :type="showPassword ? 'text' : 'password'"
        outlined
        v-bind="$attrs"
    >
        <template #append>
            <q-icon
                :name="showPassword ? 'visibility_off' : 'visibility'"
                class="cursor-pointer"
                role="button"
                :aria-label="
                    showPassword ? __('Hide password') : __('Show password')
                "
                @click="showPassword = !showPassword"
            />
        </template>
    </q-input>
</template>
