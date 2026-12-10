<script setup lang="ts">
import type { ReminderStatus } from '#shared/types'
import { REMINDER_STATUS_LABELS } from '#shared/utils/reminder'

defineProps<{ status: ReminderStatus }>()
</script>

<template>
  <span
    class="badge"
    :data-status="status"
  >{{ REMINDER_STATUS_LABELS[status] }}</span>
</template>

<style scoped>
.badge { display: inline-block; padding: 3px 9px; border-radius: 3px; font-size: var(--text-xs); font-weight: 600; white-space: nowrap; }
.badge[data-status='scheduled'] { background: var(--status-issued-bg); color: var(--status-issued); }
.badge[data-status='awaiting_validation'] { background: var(--status-reminded-bg); color: var(--status-reminded); }
.badge[data-status='sent'] { background: var(--status-paid-bg); color: var(--status-paid); }
.badge[data-status='failed'] { background: var(--status-overdue-bg); color: var(--status-overdue); }
.badge[data-status='cancelled'] { background: var(--status-draft-bg); color: var(--status-draft); }
</style>
