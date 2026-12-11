<script setup lang="ts">
import type { Reminder } from '#shared/types'
import { formatDate } from '#shared/utils/format'
import { REMINDER_TONE_LABELS } from '#shared/utils/reminder'

defineProps<{ reminders: Reminder[] }>()
const emit = defineEmits<{ open: [reminder: Reminder] }>()
defineSlots<{ actions?: (props: { reminder: Reminder }) => unknown }>()
</script>

<template>
  <!-- Ordinateur : tableau -->
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th scope="col">
            Facture
          </th>
          <th scope="col">
            Client
          </th>
          <th scope="col">
            Étape
          </th>
          <th scope="col">
            Statut
          </th>
          <th scope="col">
            Envoyée le
          </th>
          <th scope="col">
            <span class="sr-only">Actions</span>
          </th>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="r in reminders"
          :key="r.id"
        >
          <td>
            <NuxtLink :to="`/dashboard/factures/${r.invoice.id}`">
              {{ r.invoice.number }}
            </NuxtLink>
          </td>
          <td>{{ r.invoice.client.name }}</td>
          <td>J+{{ r.step.delayDays }} · {{ REMINDER_TONE_LABELS[r.step.tone] }}</td>
          <td><ReminderStatusBadge :status="r.status" /></td>
          <td>{{ r.sentAt ? formatDate(r.sentAt) : '—' }}</td>
          <td class="actions">
            <button
              type="button"
              class="link"
              @click="emit('open', r)"
            >
              Voir
            </button>
            <slot
              name="actions"
              :reminder="r"
            />
          </td>
        </tr>
      </tbody>
    </table>
  </div>

  <!-- Mobile : cartes -->
  <ul class="cards">
    <li
      v-for="r in reminders"
      :key="r.id"
      class="card"
    >
      <span class="card__top">
        <strong>{{ r.invoice.client.name }}</strong>
        <ReminderStatusBadge :status="r.status" />
      </span>
      <span class="card__meta">
        <NuxtLink :to="`/dashboard/factures/${r.invoice.id}`">{{ r.invoice.number }}</NuxtLink>
        · J+{{ r.step.delayDays }} · {{ REMINDER_TONE_LABELS[r.step.tone] }}
        <template v-if="r.sentAt"> · envoyée le {{ formatDate(r.sentAt) }}</template>
      </span>
      <span class="actions">
        <button
          type="button"
          class="link"
          @click="emit('open', r)"
        >
          Voir le contenu
        </button>
        <slot
          name="actions"
          :reminder="r"
        />
      </span>
    </li>
  </ul>
</template>

<style scoped>
.link { padding: 0; border: 0; background: none; color: var(--color-primary); font: inherit; text-decoration: underline; cursor: pointer; }
.actions { display: flex; flex-wrap: wrap; align-items: center; gap: var(--space-2); }

/* Mobile : cartes */
.table-wrap { display: none; }
.cards { display: flex; flex-direction: column; gap: var(--space-2); margin: 0; padding: 0; list-style: none; }
.card { display: flex; flex-direction: column; gap: var(--space-2); padding: var(--space-4); border: 1px solid var(--color-line); border-radius: var(--radius-md); background: var(--color-white); }
.card__top { display: flex; justify-content: space-between; align-items: center; gap: var(--space-3); }
.card__meta { font-size: var(--text-sm); color: var(--color-muted); }

/* Ordinateur : tableau */
@media (min-width: 768px) {
  .cards { display: none; }
  .table-wrap { display: block; overflow-x: auto; border: 1px solid var(--color-line); border-radius: var(--radius-md); background: var(--color-white); }
  .table { width: 100%; border-collapse: collapse; font-size: var(--text-sm); }
  .table th { padding: var(--space-3) var(--space-4); border-bottom: 1px solid var(--color-line); font-size: var(--text-xs); font-weight: 600; letter-spacing: 0.05em; text-align: left; text-transform: uppercase; color: var(--color-muted); }
  .table td { padding: var(--space-3) var(--space-4); border-bottom: 1px solid var(--color-line); }
  .actions { justify-content: flex-end; }
}
</style>
