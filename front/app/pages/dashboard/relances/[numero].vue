<script setup lang="ts">
import type { ReminderDraft, ReminderTone } from '#shared/types'
import { formatDate } from '#shared/utils/format'
import { REMINDER_TONE_LABELS } from '#shared/utils/reminder'
import { violationsByField } from '#shared/utils/violations'

definePageMeta({ layout: 'dashboard' })

const route = useRoute()
const numero = String(route.params.numero)
useSeoMeta({ title: `Relance ${numero} | Recouvra`, robots: 'noindex' })

const invoices = useInvoices()
const reminders = useReminders()

// Le filtre « number » est partiel : on garde la facture dont le numéro correspond exactement
const { data: invoice } = await useAsyncData(`relance-${numero}`, async () => {
  const found = await invoices.list({ number: numero, itemsPerPage: 10 })
  return found.member.find(i => i.number === numero) ?? null
})

if (!invoice.value) {
  throw createError({ statusCode: 404, statusMessage: 'Facture introuvable' })
}

const TONES = Object.entries(REMINDER_TONE_LABELS) as [ReminderTone, string][]

const queryTone = typeof route.query.ton === 'string' ? route.query.ton : ''
const tone = ref<ReminderTone | ''>(queryTone in REMINDER_TONE_LABELS ? (queryTone as ReminderTone) : '')
const draft = ref<ReminderDraft | null>(null)
const subject = ref('')
const body = ref('')
const generating = ref(false)
const status = ref('')
const errors = ref<Record<string, string>>({})
const confirmOpen = ref(false)
const sending = ref(false)

async function generate(shorter = false) {
  if (!invoice.value) return
  errors.value = {}
  generating.value = true
  status.value = 'Rédaction en cours. Cela prend en général 10 à 30 secondes…'

  try {
    const result = await reminders.draft(invoice.value.id, { tone: tone.value || undefined, shorter })
    draft.value = result
    tone.value = result.tone // « Régénérer » garde le même ton
    subject.value = result.subject
    body.value = result.body
    status.value = result.fallback
      ? 'Modèle de l’étape proposé : à relire avant l’envoi.'
      : 'Texte proposé par l’IA : à relire avant l’envoi.'
  }
  catch (e) {
    const fieldErrors = violationsByField(e)
    errors.value = { global: fieldErrors?.invoice ?? 'La rédaction est impossible pour le moment. Réessayez dans un instant.' }
    status.value = ''
  }
  finally {
    generating.value = false
  }
}

async function send() {
  if (!invoice.value || !draft.value) return
  errors.value = {}
  sending.value = true

  try {
    await reminders.sendManual(invoice.value.id, {
      step: draft.value.stepId,
      subject: subject.value,
      body: body.value,
    })
    forgetData('invoices', 'invoice-counts', 'dashboard-*', 'client-*')
    await navigateTo(`/dashboard/factures/${invoice.value.id}`)
  }
  catch (e) {
    const fieldErrors = violationsByField(e)
    errors.value = fieldErrors ?? { global: 'L’envoi a échoué. Réessayez dans un instant.' }
    if (fieldErrors?.step || fieldErrors?.invoice) {
      errors.value.global = fieldErrors.step ?? fieldErrors.invoice ?? ''
    }
    confirmOpen.value = false
  }
  finally {
    sending.value = false
  }
}
</script>

<template>
  <div
    v-if="invoice"
    class="draft"
  >
    <NuxtLink
      :to="`/dashboard/factures/${invoice.id}`"
      class="draft__back"
    >← Facture {{ invoice.number }}</NuxtLink>
    <header>
      <h1 class="draft__title">
        Rédiger une relance
      </h1>
      <p class="draft__meta">
        Facture {{ invoice.number }} · échue le {{ formatDate(invoice.dueAt) }}
      </p>
    </header>

    <UiCard aria-labelledby="ton-titre">
      <h2
        id="ton-titre"
        class="block__title"
      >
        Ton de la relance
      </h2>
      <div class="draft__controls">
        <UiField
          v-slot="{ id }"
          label="Ton"
        >
          <select
            :id="id"
            v-model="tone"
            :disabled="generating"
          >
            <option value="">
              Étape prévue par le scénario
            </option>
            <option
              v-for="[value, label] in TONES"
              :key="value"
              :value="value"
            >
              {{ label }}
            </option>
          </select>
        </UiField>
        <div class="draft__buttons">
          <UiButton
            :loading="generating"
            @click="generate()"
          >
            {{ draft ? 'Régénérer' : 'Générer' }}
          </UiButton>
          <UiButton
            v-if="draft"
            variant="outline"
            :disabled="generating"
            @click="generate(true)"
          >
            Plus court
          </UiButton>
        </div>
      </div>

      <!-- Toujours présent : les lecteurs d'écran annoncent chaque changement -->
      <p
        role="status"
        aria-live="polite"
        class="draft__status"
      >
        {{ status }}
      </p>
      <UiAlert
        v-if="errors.global"
        tone="error"
      >
        {{ errors.global }}
      </UiAlert>
    </UiCard>

    <template v-if="draft">
      <UiAlert
        v-if="draft.fallback"
        tone="warning"
      >
        La rédaction automatique n’a pas pu être utilisée : voici le modèle de l’étape « {{ REMINDER_TONE_LABELS[draft.tone] }} ». Relisez-le avant l’envoi.
      </UiAlert>
      <UiAlert
        v-else
        tone="info"
      >
        Texte proposé par l’IA, à relire. Vous pouvez le modifier librement : c’est exactement ce texte qui sera envoyé.
      </UiAlert>

      <UiCard aria-labelledby="texte-titre">
        <h2
          id="texte-titre"
          class="block__title"
        >
          Texte de la relance
        </h2>
        <UiField
          v-slot="{ id, describedby, invalid }"
          label="Objet"
          :error="errors.subject"
        >
          <input
            :id="id"
            v-model="subject"
            type="text"
            maxlength="255"
            :aria-describedby="describedby"
            :aria-invalid="invalid"
          >
        </UiField>
        <UiField
          v-slot="{ id, describedby, invalid }"
          label="Texte"
          :error="errors.body"
        >
          <textarea
            :id="id"
            v-model="body"
            rows="12"
            :aria-describedby="describedby"
            :aria-invalid="invalid"
          />
        </UiField>
      </UiCard>

      <UiCard aria-labelledby="apercu-titre">
        <h2
          id="apercu-titre"
          class="block__title"
        >
          Aperçu de l’email
        </h2>
        <p class="preview__subject">
          {{ subject }}
        </p>
        <p class="preview__body">
          {{ body }}
        </p>
      </UiCard>

      <div class="draft__actions">
        <UiButton
          :to="`/dashboard/factures/${invoice.id}`"
          variant="outline"
        >
          Annuler
        </UiButton>
        <UiButton
          :disabled="generating || !subject.trim() || !body.trim()"
          @click="confirmOpen = true"
        >
          Valider et envoyer
        </UiButton>
      </div>
    </template>

    <UiModal
      v-model:open="confirmOpen"
      title="Envoyer cette relance ?"
    >
      <p>L’email « {{ subject }} » partira au client de la facture {{ invoice.number }}, avec exactement le texte affiché.</p>
      <div class="confirm__actions">
        <UiButton
          variant="outline"
          @click="confirmOpen = false"
        >
          Retour
        </UiButton>
        <UiButton
          :loading="sending"
          @click="send"
        >
          Envoyer
        </UiButton>
      </div>
    </UiModal>
  </div>
</template>

<style scoped>
.draft {
  display: flex;
  flex-direction: column;
  gap: var(--space-4);
  max-width: 900px;
}

.draft__back {
  align-self: flex-start;
  font-size: var(--text-sm);
  font-weight: 600;
  text-decoration: none;
}

.draft__title {
  font-size: var(--text-2xl);
}

.draft__meta {
  color: var(--color-muted);
}

.block__title {
  margin-bottom: var(--space-4);
  font-size: var(--text-lg);
}

.draft__controls {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  gap: var(--space-4);
}

.draft__buttons {
  display: flex;
  flex-wrap: wrap;
  gap: var(--space-2);
}

.draft__status:empty {
  display: none;
}

.draft__status {
  margin-top: var(--space-3);
  color: var(--color-muted);
}

textarea {
  width: 100%;
  font: inherit;
}

.preview__subject {
  margin-bottom: var(--space-3);
  font-weight: 600;
}

.preview__body {
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}

.draft__actions {
  display: flex;
  flex-direction: column-reverse;
  gap: var(--space-2);
}

.confirm__actions {
  display: flex;
  justify-content: flex-end;
  gap: var(--space-2);
  margin-top: var(--space-4);
}

@media (min-width: 600px) {
  .draft__actions {
    flex-direction: row;
    justify-content: flex-end;
  }
}
</style>
