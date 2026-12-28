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
import { useId } from 'vue';
import type { LocaleCode } from '@/lib/i18n';

/** The flag for a language: the Netherlands for Dutch, the United Kingdom for English. */
const { locale, size = 20 } = defineProps<{
    /** The language whose flag is shown. */
    locale: LocaleCode;
    /** Width in pixels; the height follows at 2:3. */
    size?: number;
}>();

const clipId = useId();
</script>

<template>
    <svg
        class="locale-flag"
        :width="size"
        :height="Math.round((size * 2) / 3)"
        :viewBox="locale === 'nl' ? '0 0 9 6' : '0 0 60 30'"
        preserveAspectRatio="xMidYMid slice"
        aria-hidden="true"
    >
        <template v-if="locale === 'nl'">
            <rect width="9" height="2" fill="#AE1C28" />
            <rect y="2" width="9" height="2" fill="#FFFFFF" />
            <rect y="4" width="9" height="2" fill="#21468B" />
        </template>
        <template v-else>
            <clipPath :id="clipId">
                <path d="M30,15 h30 v15 z v15 h-30 z h-30 v-15 z v-15 h30 z" />
            </clipPath>
            <rect width="60" height="30" fill="#012169" />
            <path
                d="M0,0 L60,30 M60,0 L0,30"
                stroke="#FFFFFF"
                stroke-width="6"
            />
            <path
                d="M0,0 L60,30 M60,0 L0,30"
                :clip-path="`url(#${clipId})`"
                stroke="#C8102E"
                stroke-width="4"
            />
            <path d="M30,0 v30 M0,15 h60" stroke="#FFFFFF" stroke-width="10" />
            <path d="M30,0 v30 M0,15 h60" stroke="#C8102E" stroke-width="6" />
        </template>
    </svg>
</template>

<style scoped lang="scss">
.locale-flag {
    display: block;
    border-radius: 2px;
    box-shadow: 0 0 0 1px rgba(0, 0, 0, 0.12);
}
</style>
