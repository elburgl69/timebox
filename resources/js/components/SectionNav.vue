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
import { useQuasar } from 'quasar';
import { nextTick, ref, watch } from 'vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl, visitLink } from '@/lib/utils';
import type { NavItem } from '@/types';

/**
 * The menu of a section with several pages (Settings, User admin): a list beside the page, and on a narrow screen
 * (below 1024px) a row of tabs above it, which scrolls sideways when it doesn't fit, instead of a list that pushes the
 * page down. Both are links, so ctrl-click still opens a page in a new tab.
 */
defineProps<{
    /** The section's pages. */
    items: NavItem[];
    /** The menu's name for screen readers, already translated. */
    label: string;
}>();

const $q = useQuasar();
const { currentUrl, isCurrentOrParentUrl } = useCurrentUrl();
const tabs = ref<HTMLElement | null>(null);

/** Keep the current page's tab in view, also when it is far along the row. */
watch(
    [currentUrl, tabs],
    async () => {
        await nextTick();
        tabs.value
            ?.querySelector('[aria-current="page"]')
            ?.scrollIntoView({ block: 'nearest', inline: 'center' });
    },
    { immediate: true },
);
</script>

<template>
    <nav :aria-label="label">
        <div
            v-if="$q.screen.lt.md"
            ref="tabs"
            class="section-nav__tabs row no-wrap"
            data-test="section-tabs"
        >
            <q-btn
                v-for="item in items"
                :key="toUrl(item.href)"
                flat
                no-caps
                :icon="item.icon"
                :label="__(item.title)"
                :href="toUrl(item.href)"
                :class="[
                    'section-nav__tab',
                    {
                        'section-nav__tab--active': isCurrentOrParentUrl(
                            item.href,
                        ),
                    },
                ]"
                :aria-current="
                    isCurrentOrParentUrl(item.href) ? 'page' : undefined
                "
                @click="(event: Event) => visitLink(event, item.href)"
            />
        </div>

        <q-list v-else dense style="min-width: 192px" data-test="section-menu">
            <q-item
                v-for="item in items"
                :key="toUrl(item.href)"
                clickable
                tag="a"
                :href="toUrl(item.href)"
                :active="isCurrentOrParentUrl(item.href)"
                active-class="bg-primary text-white"
                class="rounded-borders q-mb-xs"
                @click="(event: Event) => visitLink(event, item.href)"
            >
                <q-item-section avatar style="min-width: 36px">
                    <q-icon :name="item.icon" size="xs" />
                </q-item-section>
                <q-item-section>{{ __(item.title) }}</q-item-section>
            </q-item>
        </q-list>
    </nav>
</template>

<style scoped lang="scss">
/* The tabs scroll sideways on a narrow screen, without a scroll bar. */
.section-nav__tabs {
    overflow-x: auto;
    scrollbar-width: none;
    border-bottom: 1px solid rgba(128, 128, 128, 0.3);
}

/* Links that look like tabs, as in the header: the current one is underlined in the brand colour. */
.section-nav__tab {
    flex-shrink: 0;
    border-bottom: 2px solid transparent;
    border-radius: 0;
}

.section-nav__tab--active {
    color: var(--q-primary);
    border-bottom-color: var(--q-primary);
}

/* The brand colour is too dark to read on a dark page: keep the text light there. */
:global(.body--dark) .section-nav__tab--active {
    color: inherit;
}
</style>
