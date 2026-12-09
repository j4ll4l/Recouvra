<script setup lang="ts">
import type { ReminderStepInput } from '#shared/types'
import { violationsByField } from '#shared/utils/violations'

definePageMeta({ layout: 'dashboard' })
useSeoMeta({ title: 'Scénario de relance | Recouvra', robots: 'noindex' })

const scenarios = useReminderScenarios()
const { data: scenario, error } = await useAsyncData('reminder-scenario', () => scenarios.getDefault())

// ---------- Étape choisie sur le mètre ----------
const selectedId = ref<number | null>(scenario.value?.steps[0]?.id ?? null)
const selected = computed(() => scenario.value?.steps.find(step => step.id === selectedId.value) ?? null)

// ---------- Enregistrer ----------
const saving = ref(false)
const errors = ref<Record<string, string>>({})
const globalError = ref<string | null>(null)
const success = ref('')

// Changer d'étape efface les messages de l'étape précédente
watch(selectedId, () => {
  errors.value = {}
  globalError.value = null
  success.value = ''
})

async function save(input: ReminderStepInput) {
  if (!scenario.value || !selected.value) return

  saving.value = true
  errors.value = {}
  globalError.value = null
  success.value = ''
  try {
    const updated = await scenarios.updateStep(selected.value.id, input)
    // On remplace l'objet entier : data de useAsyncData ne suit pas les modifications internes
    scenario.value = {
      ...scenario.value,
      steps: scenario.value.steps
        .map(step => (step.id === updated.id ? updated : step))
        .sort((a, b) => a.delayDays - b.delayDays),
    }
    success.value = `Étape J+${updated.delayDays} enregistrée.`
  }
  catch (e) {
    const fieldErrors = violationsByField(e)
    if (fieldErrors) errors.value = fieldErrors
    else globalError.value = 'L’étape n’a pas pu être enregistrée. Réessayez dans un instant.'
  }
  finally {
    saving.value = false
  }
}
</script>

<template>
  <div class="scenario">
    <header>
      <h1 class="scenario__title">
        Scénario de relance
      </h1>
      <p class="scenario__intro">
        Chaque étape part automatiquement le jour indiqué après l’échéance d’une facture impayée.
      </p>
    </header>

    <UiEmptyState
      v-if="error || !scenario"
      title="Aucun scénario de relance"
      text="Votre scénario n’a pas pu être chargé. Rechargez la page dans un instant."
    />

    <template v-else>
      <ReminderStepRuler
        v-model="selectedId"
        :steps="scenario.steps"
      />

      <UiAlert
        v-if="success"
        tone="success"
      >
        {{ success }}
      </UiAlert>

      <ReminderStepForm
        v-if="selected"
        :key="selected.id"
        :step="selected"
        :pending="saving"
        :errors="errors"
        :global-error="globalError"
        @submit="save"
      />
    </template>
  </div>
</template>

<style scoped>
.scenario {
  display: flex;
  flex-direction: column;
  gap: var(--space-5);
  max-width: 1100px;
}

.scenario__title {
  font-size: var(--text-2xl);
}

.scenario__intro {
  margin-top: var(--space-1);
  color: var(--color-muted);
}
</style>
