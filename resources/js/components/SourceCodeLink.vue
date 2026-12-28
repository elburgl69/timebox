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
 * A link to the source code of this installation (`SOURCE_CODE_URL`), which the AGPL asks whoever runs a modified
 * Timebox as a service to offer. Hidden without an address.
 */
</script>

<template>
    <a
        v-if="$page.props.sourceCodeUrl"
        :href="$page.props.sourceCodeUrl"
        target="_blank"
        rel="noopener"
        class="text-caption text-link"
        data-test="source-code-link"
    >
        {{ __('Source code') }}
    </a>
</template>
