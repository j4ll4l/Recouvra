<script setup lang="ts">
import type { Reminder } from '#shared/types'

defineProps<{ reminder: Reminder | null }>()
const open = defineModel<boolean>('open', { default: false })
</script>

<template>
  <UiModal
    v-model:open="open"
    :title="reminder?.subject ?? 'Relance'"
  >
    <p
      v-if="reminder"
      class="content"
    >
      {{ reminder.body }}
    </p>
  </UiModal>
</template>

<style scoped>
.content { white-space: pre-line; }
</style>
