<script setup lang="ts">
import type { ExtractionFailureReason, InvoiceExtraction } from '#shared/types'
import { EXTRACTION_FAILURE_MESSAGES } from '#shared/utils/extraction'
import { violationsByField } from '#shared/utils/violations'
import { ExtractionTimeoutError } from '~/composables/useInvoiceExtractions'

const emit = defineEmits<{
  /** Le PDF est enregistré : il sera rattaché à la facture, même si la lecture échoue */
  started: [id: number]
  done: [extraction: InvoiceExtraction]
  failed: [reason: ExtractionFailureReason]
}>()

const extractions = useInvoiceExtractions()
const phase = ref<'idle' | 'reading' | 'done' | 'failed'>('idle')
const status = ref('')
const error = ref('')

// On arrête d'interroger l'API si l'utilisateur quitte la page
let controller: AbortController | null = null
onBeforeUnmount(() => controller?.abort())

function fail(reason: ExtractionFailureReason) {
  phase.value = 'failed'
  status.value = `${EXTRACTION_FAILURE_MESSAGES[reason]} Complétez le formulaire : le PDF restera joint à la facture.`
  emit('failed', reason)
}

async function read(file: File) {
  error.value = ''

  let id: number
  try {
    id = (await extractions.start(file)).id
  }
  catch (e) {
    error.value = violationsByField(e)?.file ?? 'L’envoi du PDF a échoué. Réessayez dans un instant.'
    return
  }

  emit('started', id)
  phase.value = 'reading'
  status.value = `Lecture de « ${file.name} » en cours. Cela prend en général 10 à 30 secondes…`
  controller = new AbortController()

  try {
    const extraction = await extractions.waitUntilFinished(id, controller.signal)
    if (extraction.status === 'done' && extraction.result) {
      phase.value = 'done'
      status.value = 'Lecture terminée. Vérifiez chaque champ avant de créer la facture.'
      emit('done', extraction)
    }
    else {
      fail(extraction.error ?? 'invalid_ai_response')
    }
  }
  catch (e) {
    if (controller.signal.aborted) return
    fail(e instanceof ExtractionTimeoutError ? 'timeout' : 'ai_unavailable')
  }
}
</script>

<template>
  <UiCard aria-labelledby="ia-titre">
    <h2
      id="ia-titre"
      class="panel__title"
    >
      Remplir depuis un PDF
    </h2>
    <p class="panel__intro">
      Déposez la facture : Recouvra lit le numéro, le client, les montants et les dates. Vous vérifiez avant d’enregistrer.
    </p>

    <InvoicePdfDropzone
      v-if="phase === 'idle'"
      @selected="read"
    />
    <UiAlert
      v-if="error"
      tone="error"
    >
      {{ error }}
    </UiAlert>

    <!-- Toujours présent dans la page : les lecteurs d'écran annoncent chaque changement -->
    <p
      role="status"
      aria-live="polite"
      :class="['panel__status', `panel__status--${phase}`]"
    >
      {{ status }}
    </p>
  </UiCard>
</template>

<style scoped>
.panel__title {
  margin-bottom: var(--space-2);
  font-size: var(--text-lg);
}

.panel__intro {
  margin-bottom: var(--space-4);
  color: var(--color-muted);
}

.panel__status:empty {
  display: none;
}

.panel__status {
  margin-top: var(--space-3);
  padding: var(--space-3);
  border-radius: var(--radius-sm);
}

.panel__status--reading {
  background: var(--color-surface-muted, #f3f5f8);
}

.panel__status--done {
  background: var(--color-success-soft, #e8f6ee);
}

.panel__status--failed {
  background: var(--color-warning-soft, #fff4e0);
}
</style>
