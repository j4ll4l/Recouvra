<script setup lang="ts">
import type { ReminderPreview } from '#shared/types'
import { violationsByField } from '#shared/utils/violations'

// Le texte en cours de saisie, rendu par l'API avec une vraie facture
const props = defineProps<{ subject: string, body: string }>()

const scenarios = useReminderScenarios()
const invoices = useInvoices()

// Une facture en retard sert d'exemple ; à défaut, n'importe laquelle.
// Clé partagée : changer d'étape ne recharge pas la facture.
const { data: sample } = useAsyncData('reminder-preview-invoice', async () => {
  const overdue = await invoices.list({ status: 'overdue', itemsPerPage: 1 })
  return overdue.member[0] ?? (await invoices.list({ itemsPerPage: 1 })).member[0] ?? null
})

const preview = ref<ReminderPreview | null>(null)
const problem = ref('')
let timer: ReturnType<typeof setTimeout> | undefined
let lastRequest = 0

async function refresh() {
  if (!sample.value) return

  const request = ++lastRequest
  try {
    const result = await scenarios.preview(sample.value['@id'], props.subject, props.body)
    if (request !== lastRequest) return // une réponse plus récente est attendue : on ignore celle-ci
    preview.value = result
    problem.value = ''
  }
  catch (e) {
    if (request !== lastRequest) return
    const fieldErrors = violationsByField(e)
    problem.value = fieldErrors
      ? Object.values(fieldErrors)[0] ?? ''
      : 'Aperçu indisponible pour le moment.'
  }
}

// On attend 400 ms sans frappe avant d'appeler l'API : pas une requête par lettre
watch(() => [props.subject, props.body, sample.value], () => {
  clearTimeout(timer)
  timer = setTimeout(refresh, 400)
}, { immediate: true })

onBeforeUnmount(() => clearTimeout(timer))
</script>

<template>
  <aside
    class="preview"
    aria-labelledby="apercu-titre"
  >
    <h2
      id="apercu-titre"
      class="preview__title"
    >
      Aperçu
    </h2>

    <p
      v-if="!sample"
      class="preview__muted"
    >
      Ajoutez une facture pour voir l’aperçu d’une relance.
    </p>

    <template v-else>
      <p class="preview__muted">
        Avec la facture {{ sample.number }} ({{ sample.client.name }}).
      </p>
      <UiAlert
        v-if="problem"
        tone="warning"
      >
        {{ problem }}
      </UiAlert>
      <div
        v-else-if="preview"
        class="email"
      >
        <p class="email__subject">
          {{ preview.subject }}
        </p>
        <p class="email__body">
          {{ preview.body }}
        </p>
      </div>
    </template>
  </aside>
</template>

<style scoped>
.preview {
  display: flex;
  flex-direction: column;
  gap: var(--space-3);
}

.preview__title {
  font-size: var(--text-lg);
}

.preview__muted {
  font-size: var(--text-sm);
  color: var(--color-muted);
}

.email {
  padding: var(--space-5);
  border: 1px solid var(--color-line);
  border-radius: var(--radius-md);
  background: var(--color-white);
}

.email__subject {
  margin-bottom: var(--space-3);
  padding-bottom: var(--space-3);
  border-bottom: 1px solid var(--color-line);
  font-weight: 700;
}

.email__body {
  white-space: pre-line; /* garde les retours à la ligne du texte */
}
</style>
