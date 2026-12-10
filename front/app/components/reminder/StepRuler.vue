<script setup lang="ts">
import type { ReminderStep } from '#shared/types'
import { REMINDER_TONE_LABELS } from '#shared/utils/reminder'

// Le mètre du scénario : une graduation par étape, on en choisit une pour la modifier
defineProps<{ steps: ReminderStep[] }>()

const selected = defineModel<number | null>({ required: true })
</script>

<template>
  <div
    class="ruler"
    role="group"
    aria-label="Étapes du scénario"
  >
    <button
      v-for="step in steps"
      :key="step.id"
      type="button"
      class="ruler__step"
      :aria-pressed="step.id === selected"
      @click="selected = step.id"
    >
      <span class="ruler__day">J+{{ step.delayDays }}</span>
      <span class="ruler__tone">{{ REMINDER_TONE_LABELS[step.tone] }}</span>
    </button>
  </div>
</template>

<style scoped>
.ruler {
  display: flex;
  gap: var(--space-2);
  padding-bottom: var(--space-3);
  overflow-x: auto;
  border-bottom: 3px solid var(--color-yellow);
}

.ruler__step {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  min-width: 120px;
  min-height: 44px;
  padding: var(--space-2) var(--space-4);
  border: 1px solid var(--color-line-strong);
  border-radius: var(--radius-sm);
  background: var(--color-white);
  color: var(--color-text);
  cursor: pointer;
}

.ruler__step[aria-pressed='true'] {
  border-color: var(--color-ink);
  background: var(--color-ink);
  color: var(--color-white);
}

.ruler__day {
  font-size: var(--text-lg);
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}

.ruler__tone {
  font-size: var(--text-sm);
}

/* Mobile : boutons plus compacts, les 3 étapes tiennent sur la largeur */
@media (max-width: 699px) {
  .ruler__step {
    min-width: 88px;
    padding: var(--space-2) var(--space-3);
  }

  .ruler__day {
    font-size: var(--text-base);
  }

  .ruler__tone {
    font-size: var(--text-xs);
  }
}
</style>
