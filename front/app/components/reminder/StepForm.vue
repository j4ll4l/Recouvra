<script setup lang="ts">
import type { ReminderStep, ReminderStepInput } from '#shared/types'
import { REMINDER_TONE_LABELS, SEND_MODE_LABELS } from '#shared/utils/reminder'

// Formulaire d'une étape. Il ne parle pas à l'API : il émet les données, la page décide quoi en faire.
// La page lui donne une :key par étape : changer d'étape recrée le formulaire avec les bonnes valeurs.
const props = defineProps<{
  step: ReminderStep
  pending: boolean
  errors: Record<string, string>
  globalError: string | null
}>()

const emit = defineEmits<{ submit: [input: ReminderStepInput] }>()

const form = reactive({
  delayDays: props.step.delayDays,
  tone: props.step.tone,
  sendMode: props.step.sendMode,
  subject: props.step.subject,
  body: props.step.body,
})

function onSubmit() {
  emit('submit', {
    delayDays: Number(form.delayDays),
    tone: form.tone,
    sendMode: form.sendMode,
    subject: form.subject.trim(),
    body: form.body.trim(),
  })
}
</script>

<template>
  <form
    class="step-form"
    novalidate
    @submit.prevent="onSubmit"
  >
    <UiCard>
      <div class="step-form__row">
        <UiField
          v-slot="{ id, describedby, invalid }"
          label="Jour d’envoi"
          hint="Nombre de jours après l’échéance."
          :error="errors.delayDays"
          required
        >
          <input
            :id="id"
            v-model.number="form.delayDays"
            type="number"
            min="1"
            max="365"
            inputmode="numeric"
            :aria-describedby="describedby"
            :aria-invalid="invalid"
          >
        </UiField>
        <UiField
          v-slot="{ id, describedby, invalid }"
          label="Ton"
          :error="errors.tone"
        >
          <select
            :id="id"
            v-model="form.tone"
            :aria-describedby="describedby"
            :aria-invalid="invalid"
          >
            <option
              v-for="(label, value) in REMINDER_TONE_LABELS"
              :key="value"
              :value="value"
            >
              {{ label }}
            </option>
          </select>
        </UiField>
      </div>

      <fieldset class="step-form__mode">
        <legend>Envoi</legend>
        <label
          v-for="(label, value) in SEND_MODE_LABELS"
          :key="value"
          class="step-form__radio"
        >
          <input
            v-model="form.sendMode"
            type="radio"
            name="sendMode"
            :value="value"
          >
          {{ label }}
        </label>
        <p class="step-form__hint">
          « Après ma validation » : la relance attend votre accord dans la page Relances. Conseillé pour la mise en demeure.
        </p>
      </fieldset>

      <UiField
        v-slot="{ id, describedby, invalid }"
        label="Objet"
        :error="errors.subject"
        required
      >
        <input
          :id="id"
          v-model="form.subject"
          type="text"
          maxlength="200"
          :aria-describedby="describedby"
          :aria-invalid="invalid"
        >
      </UiField>

      <UiField
        v-slot="{ id, describedby, invalid }"
        label="Texte"
        hint="Les variables entre accolades, comme {numero}, sont remplacées pour chaque facture."
        :error="errors.body"
        required
      >
        <textarea
          :id="id"
          v-model="form.body"
          rows="10"
          :aria-describedby="describedby"
          :aria-invalid="invalid"
        />
      </UiField>

      <UiAlert
        v-if="globalError"
        tone="error"
      >
        {{ globalError }}
      </UiAlert>

      <div class="step-form__actions">
        <UiButton
          type="submit"
          :loading="pending"
        >
          Enregistrer l’étape
        </UiButton>
      </div>
    </UiCard>
  </form>
</template>

<style scoped>
.step-form :deep(.card) {
  display: flex;
  flex-direction: column;
  gap: var(--space-5);
}

.step-form__row {
  display: grid;
  gap: var(--space-4);
}

.step-form__mode {
  margin: 0;
  padding: 0;
  border: 0;
}

.step-form__mode legend {
  margin-bottom: var(--space-2);
  font-weight: 600;
}

.step-form__radio {
  display: flex;
  align-items: center;
  gap: var(--space-2);
  min-height: 44px;
}

.step-form__hint {
  font-size: var(--text-sm);
  color: var(--color-muted);
}

.step-form__actions {
  display: flex;
  justify-content: flex-end;
}

@media (min-width: 700px) {
  .step-form__row {
    grid-template-columns: 1fr 1fr;
  }
}
</style>
