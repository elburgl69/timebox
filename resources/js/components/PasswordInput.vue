<script setup lang="ts">
import { ref, useTemplateRef } from 'vue';

/**
 * A Quasar text field for passwords with a show / hide toggle.
 * Other attributes (label, autocomplete, error, error-message, ...) go straight to q-input.
 */
defineOptions({ inheritAttrs: false });

const model = defineModel<string>({ default: '' });

const showPassword = ref(false);
const inputRef = useTemplateRef('inputRef');

defineExpose({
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
