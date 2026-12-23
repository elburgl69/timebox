<script setup lang="ts">
import { ref } from 'vue';
import type { Passkey } from '@/types/auth';

const props = defineProps<{
    passkey: Passkey;
}>();

const emit = defineEmits<{
    remove: [id: number, onError: () => void];
}>();

const isConfirmOpen = ref(false);
const isDeleting = ref(false);

const handleDelete = () => {
    isDeleting.value = true;
    emit('remove', props.passkey.id, () => {
        isDeleting.value = false;
    });
};
</script>

<template>
    <q-item class="q-py-md">
        <q-item-section avatar>
            <q-avatar rounded color="grey-3" text-color="grey-8" icon="key" />
        </q-item-section>

        <q-item-section>
            <q-item-label class="text-weight-medium">
                {{ passkey.name }}
                <q-badge
                    v-if="passkey.authenticator"
                    outline
                    color="grey-7"
                    class="q-ml-sm text-uppercase"
                    :label="passkey.authenticator"
                />
            </q-item-label>
            <q-item-label caption>
                {{ __('Added :time', { time: passkey.created_at_diff }) }}
                <template v-if="passkey.last_used_at_diff">
                    /
                    {{
                        __('Last used :time', {
                            time: passkey.last_used_at_diff,
                        })
                    }}
                </template>
            </q-item-label>
        </q-item-section>

        <q-item-section side>
            <q-btn
                flat
                round
                dense
                color="negative"
                icon="delete"
                :aria-label="__('Remove')"
                @click="isConfirmOpen = true"
            />
        </q-item-section>

        <q-dialog v-model="isConfirmOpen">
            <q-card style="width: 420px; max-width: 90vw">
                <q-card-section>
                    <div class="text-h6">{{ __('Remove passkey') }}</div>
                    <p class="text-body2 text-muted q-mt-sm q-mb-none">
                        {{
                            __(
                                'Are you sure you want to remove the ":name" passkey? You will no longer be able to use it to sign in.',
                                { name: passkey.name },
                            )
                        }}
                    </p>
                </q-card-section>
                <q-card-actions align="right">
                    <q-btn v-close-popup flat no-caps :label="__('Cancel')" />
                    <q-btn
                        unelevated
                        no-caps
                        color="negative"
                        :label="
                            isDeleting
                                ? __('Removing...')
                                : __('Remove passkey')
                        "
                        :loading="isDeleting"
                        @click="handleDelete"
                    />
                </q-card-actions>
            </q-card>
        </q-dialog>
    </q-item>
</template>
