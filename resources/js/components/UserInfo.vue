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
import { useInitials } from '@/composables/useInitials';
import type { User } from '@/types';

type Props = {
    /** The user whose avatar (or initials) and name are shown. */
    user: User;
    /** Also show the user's email address under the name. */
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
