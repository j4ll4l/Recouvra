<script setup lang="ts">
import type { Reminder } from '#shared/types'
import { REMINDER_TONE_LABELS } from '#shared/utils/reminder'
import { formatDate } from '#shared/utils/format'

defineProps<{
  reminders: Reminder[]
  /** Fiche client : IRI de facture → numéro, pour afficher « F-2026-042 » */
  invoiceNumbers?: Record<string, string>
}>()
const emit = defineEmits<{ open: [reminder: Reminder] }>()
</script>

<template>
  <ol class="timeline">
    <li
      v-for="r in reminders"
      :key="r.id"
      class="timeline__item"
    >
      <div class="timeline__head">
        <strong>J+{{ r.step.delayDays }} · {{ REMINDER_TONE_LABELS[r.step.tone] }}</strong>
        <ReminderStatusBadge :status="r.status" />
      </div>
      <p class="timeline__meta">
        <span v-if="invoiceNumbers">{{ invoiceNumbers[r.invoice] ?? '—' }} · </span>
        <span v-if="r.sentAt">Envoyée le {{ formatDate(r.sentAt) }}</span>
        <span v-else-if="r.status === 'failed'">{{ r.failureReason }}</span>
      </p>
      <button
        type="button"
        class="timeline__link"
        @click="emit('open', r)"
      >
        Voir le contenu
      </button>
    </li>
  </ol>
</template>
