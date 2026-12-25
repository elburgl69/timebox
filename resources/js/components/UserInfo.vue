<script setup lang="ts">
import { computed } from 'vue';
import { useInitials } from '@/composables/useInitials';
import type { User } from '@/types';

type Props = {
    user: User;
    showEmail?: boolean;
    /** Only the avatar, e.g. in the header on a phone. */
    avatarOnly?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    showEmail: false,
    avatarOnly: false,
});

const { getInitials } = useInitials();

const showAvatar = computed(
    () => props.user.avatar && props.user.avatar !== '',
);
</script>

<template>
    <div class="row items-center no-wrap q-gutter-x-sm">
        <q-avatar size="32px" rounded color="grey-4" text-color="dark">
            <img v-if="showAvatar" :src="user.avatar!" :alt="user.name" />
            <template v-else>{{ getInitials(user.name) }}</template>
        </q-avatar>

        <div
            v-if="!avatarOnly"
            class="column text-left"
            style="line-height: 1.2"
        >
            <span class="text-weight-medium ellipsis">{{ user.name }}</span>
            <span v-if="showEmail" class="text-caption text-muted ellipsis">
                {{ user.email }}
            </span>
        </div>
    </div>
</template>
