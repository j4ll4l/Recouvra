<script setup lang="ts">
import type { InvoiceTransition, PaymentMethod, Reminder } from '#shared/types'
import { INVOICE_ACTIONS } from '#shared/utils/invoice-actions'
import { INVOICE_STATUS_LABELS } from '#shared/utils/invoice-status'
import { REMINDER_TONE_LABELS } from '#shared/utils/reminder'
import {
  formatCents,
  formatDate,
  parseEurosToCents,
} from '#shared/utils/format'
import {
  idFromIri,
  paidPercent,
  PAYMENT_METHOD_LABELS,
} from '#shared/utils/payment'
import { computeLatePenalties, daysBetween } from '#shared/utils/penalties'
import { violationsByField } from '#shared/utils/violations'

definePageMeta({ layout: 'dashboard' })

const route = useRoute()
const invoices = useInvoices()
const payments = usePayments()
const today = todayIso()
const id = Number(route.params.id)

// ---------- Données ----------
// Une facture inexistante ou d'une autre entreprise renvoie une erreur : on affiche « introuvable »
const {
  data: invoice,
  error,
  refresh: refreshInvoice,
} = await useAsyncData(`invoice-${id}`, () => invoices.get(id))

const { data: paymentList } = await useAsyncData(
  `invoice-${id}-payments`,
  () =>
    invoice.value
      ? payments.listForInvoice(invoice.value['@id'])
      : Promise.resolve(null),
  { watch: [invoice] },
)

const reminders = useReminders()

const { data: reminderList } = await useAsyncData(
  `invoice-${id}-reminders`,
  () => reminders.list({ invoice: `/api/invoices/${id}` }),
)

const openedReminder = ref<Reminder | null>(null)
const reminderModalOpen = computed({
  get: () => openedReminder.value !== null,
  set: (value) => {
    if (!value) openedReminder.value = null
  },
})

const togglingReminders = ref(false)
async function toggleReminders() {
  if (!invoice.value) return
  actionError.value = ''
  togglingReminders.value = true
  try {
    // L'API renvoie la facture à jour : remindersSuspendedAt et nextReminder changent d'un coup
    invoice.value = invoice.value.remindersSuspendedAt
      ? await reminders.resume(id)
      : await reminders.suspend(id)
  }
  catch {
    actionError.value = 'Impossible de modifier les relances. Réessayez.'
  }
  finally {
    togglingReminders.value = false
  }
}

useSeoMeta({
  title: () => `${invoice.value?.number ?? 'Facture'} | Recouvra`,
  robots: 'noindex',
})

// ---------- Calculs ----------
const paidCents = computed(() =>
  (paymentList.value?.member ?? []).reduce((sum, p) => sum + p.amountCents, 0),
)
const remainingCents = computed(() =>
  Math.max(0, (invoice.value?.amountTtcCents ?? 0) - paidCents.value),
)
const percent = computed(() =>
  paidPercent(paidCents.value, invoice.value?.amountTtcCents ?? 0),
)
const daysLate = computed(() =>
  invoice.value ? daysBetween(invoice.value.dueAt, today) : 0,
)

// Pénalités sur le reste dû, en supposant un client professionnel (L441-10)
const penalties = computed(() => {
  if (!invoice.value || remainingCents.value === 0 || daysLate.value <= 0)
    return null
  return computeLatePenalties({
    amountCents: remainingCents.value,
    dueAt: invoice.value.dueAt,
    paidAt: today,
    clientType: 'professional',
  })
})

// ---------- Enregistrer un paiement ----------
const modalOpen = ref(false)
const success = ref('')
const form = reactive({
  amount: '',
  paidAt: today,
  method: 'transfer' as PaymentMethod,
})
const errors = reactive({ amount: '', paidAt: '', method: '', form: '' })
const clearErrors = () =>
  Object.assign(errors, { amount: '', paidAt: '', method: '', form: '' })
const sending = ref(false)

// ---------- Changer le statut ----------
const actionError = ref('')
const runningAction = ref<InvoiceTransition | null>(null)
/** Action définitive en attente de confirmation (modale ouverte tant qu'elle n'est pas null) */
const pendingConfirm = ref<InvoiceTransition | null>(null)
const confirmOpen = computed({
  get: () => pendingConfirm.value !== null,
  set: (open: boolean) => {
    if (!open) pendingConfirm.value = null
  },
})

function requestAction(transition: InvoiceTransition) {
  if (INVOICE_ACTIONS[transition].confirm) pendingConfirm.value = transition
  else runAction(transition)
}

async function runAction(transition: InvoiceTransition) {
  actionError.value = ''
  success.value = ''
  runningAction.value = transition
  try {
    // L'API renvoie la facture à jour : statut et availableTransitions changent d'un coup
    invoice.value = await invoices.transition(id, transition)
    success.value = `Statut mis à jour : ${INVOICE_STATUS_LABELS[invoice.value.status]}.`
    forgetData('invoices', 'invoice-counts', 'dashboard-*', 'client-*')
  }
  catch {
    // 422 si quelqu'un a changé le statut entre-temps : le message de l'API est technique
    actionError.value
      = 'Cette action n’est plus possible. Rechargez la page pour voir le statut actuel.'
  }
  finally {
    runningAction.value = null
    pendingConfirm.value = null
  }
}

function openModal() {
  form.amount = (remainingCents.value / 100).toFixed(2).replace('.', ',') // proposé : le reste dû
  form.paidAt = today
  form.method = 'transfer'
  clearErrors()
  modalOpen.value = true
}

async function submitPayment() {
  clearErrors()
  const amountCents = parseEurosToCents(form.amount)

  // Contrôles rapides côté navigateur ; l'API refait tout (règle R11 comprise)
  if (amountCents === null || amountCents <= 0)
    errors.amount = 'Entrez un montant, par exemple 1 250,00.'
  else if (amountCents > remainingCents.value)
    errors.amount = `Le montant dépasse le reste dû (${formatCents(remainingCents.value)}).`
  if (!form.paidAt || form.paidAt > today)
    errors.paidAt = 'La date ne peut pas être dans le futur.'
  if (errors.amount || errors.paidAt || !invoice.value || amountCents === null)
    return

  sending.value = true
  try {
    await payments.create({
      invoice: invoice.value['@id'],
      amountCents,
      paidAt: form.paidAt,
      method: form.method,
    })
    modalOpen.value = false
    success.value = `Paiement de ${formatCents(amountCents)} enregistré.`
    await refreshInvoice()
    // Les montants payés changent aussi dans les listes et le tableau de bord
    forgetData('invoices', 'invoice-counts', 'dashboard-*', 'client-*')
  }
  catch (e) {
    const fieldErrors = violationsByField(e)
    if (fieldErrors) {
      // Les champs de l'API (amountCents) n'ont pas tous le même nom que ceux du formulaire
      errors.amount = fieldErrors.amountCents ?? ''
      errors.paidAt = fieldErrors.paidAt ?? ''
      errors.method = fieldErrors.method ?? ''
      errors.form = fieldErrors[''] ?? ''
    }
    else {
      errors.form
        = 'Le paiement n’a pas pu être enregistré. Réessayez dans un instant.'
    }
  }
  finally {
    sending.value = false
  }
}

// Rédaction IA : seulement pour une facture échue dont les relances sont actives (mêmes règles que l'API)
const canWriteReminder = computed(() =>
  Boolean(invoice.value)
  && ['overdue', 'reminded'].includes(invoice.value!.status)
  && !invoice.value!.remindersSuspendedAt,
)
</script>

<template>
  <div class="detail">
    <NuxtLink
      to="/dashboard/factures"
      class="detail__back"
    >← Factures</NuxtLink>

    <UiEmptyState
      v-if="error || !invoice"
      title="Facture introuvable"
      text="Elle a peut-être été supprimée, ou elle n’appartient pas à votre entreprise."
    >
      <UiButton to="/dashboard/factures">
        Retour aux factures
      </UiButton>
    </UiEmptyState>

    <template v-else>
      <header class="detail__head">
        <div>
          <div class="detail__title-row">
            <h1 class="detail__title">
              {{ invoice.number }}
            </h1>
            <InvoiceStatusBadge :status="invoice.status" />
          </div>
          <p class="detail__client">
            <NuxtLink
              :to="`/dashboard/clients/${idFromIri(invoice.client['@id'])}`"
            >
              {{ invoice.client.name }}
            </NuxtLink>
          </p>
        </div>
        <div class="detail__actions">
          <UiButton
            v-for="transition in invoice.availableTransitions"
            :key="transition"
            :variant="INVOICE_ACTIONS[transition].variant"
            :loading="runningAction === transition"
            :disabled="runningAction !== null"
            @click="requestAction(transition)"
          >
            {{ INVOICE_ACTIONS[transition].label }}
          </UiButton>
          <UiButton
            v-if="remainingCents > 0"
            @click="openModal"
          >
            Enregistrer un paiement
          </UiButton>
        </div>
      </header>

      <UiAlert
        v-if="success"
        tone="success"
      >
        {{ success }}
      </UiAlert>
      <UiAlert
        v-if="actionError"
        tone="error"
      >
        {{ actionError }}
      </UiAlert>

      <div class="detail__grid">
        <UiCard aria-labelledby="montants-titre">
          <h2
            id="montants-titre"
            class="block__title"
          >
            Montants
          </h2>
          <dl class="amounts">
            <div>
              <dt>Montant HT</dt>
              <dd>{{ formatCents(invoice.amountHtCents) }}</dd>
            </div>
            <div>
              <dt>Montant TTC</dt>
              <dd>{{ formatCents(invoice.amountTtcCents) }}</dd>
            </div>
            <div>
              <dt>Déjà payé</dt>
              <dd>{{ formatCents(paidCents) }}</dd>
            </div>
            <div class="amounts__remaining">
              <dt>Reste dû</dt>
              <dd>{{ formatCents(remainingCents) }}</dd>
            </div>
          </dl>
          <div
            class="progress"
            role="progressbar"
            :aria-valuenow="percent"
            aria-valuemin="0"
            aria-valuemax="100"
            :aria-label="`Payé à ${percent} %`"
          >
            <span :style="{ width: `${percent}%` }" />
          </div>
          <p class="block__muted">
            Payé à {{ percent }} %
          </p>
        </UiCard>

        <UiCard aria-labelledby="dates-titre">
          <h2
            id="dates-titre"
            class="block__title"
          >
            Dates
          </h2>
          <dl class="amounts">
            <div>
              <dt>Émise le</dt>
              <dd>{{ formatDate(invoice.issuedAt) }}</dd>
            </div>
            <div>
              <dt>Échéance</dt>
              <dd>{{ formatDate(invoice.dueAt) }}</dd>
            </div>
            <div v-if="remainingCents > 0 && daysLate > 0">
              <dt>Retard</dt>
              <dd class="late">
                {{ daysLate }} jours
              </dd>
            </div>
          </dl>
          <template v-if="penalties">
            <h3 class="block__subtitle">
              Pénalités à ce jour
            </h3>
            <dl class="amounts">
              <div>
                <dt>
                  Pénalités ({{ penalties.rate.toLocaleString("fr-FR") }} %)
                </dt>
                <dd>{{ formatCents(penalties.penaltyCents) }}</dd>
              </div>
              <div>
                <dt>Indemnité forfaitaire</dt>
                <dd>{{ formatCents(penalties.indemnityCents) }}</dd>
              </div>
              <div class="amounts__remaining">
                <dt>Total exigible</dt>
                <dd>{{ formatCents(penalties.totalCents) }}</dd>
              </div>
            </dl>
            <p class="block__muted">
              Calcul pour un client professionnel (art. L441-10 et D441-5).
            </p>
          </template>
        </UiCard>
      </div>

      <UiCard aria-labelledby="pdf-titre">
        <h2
          id="pdf-titre"
          class="block__title"
        >
          Document
        </h2>
        <UiAlert
          v-if="route.query.pdf === 'echec' && !invoice.hasPdf"
          tone="warning"
        >
          La facture est enregistrée, mais le PDF n’a pas pu être joint. Déposez-le ci-dessous.
        </UiAlert>
        <p
          v-if="invoice.hasPdf"
          class="pdf__actions"
        >
          <UiButton
            variant="outline"
            :to="invoices.pdfUrl(id)"
            target="_blank"
            external
          >
            Voir le PDF
          </UiButton>
          <span class="block__muted">Déposez un autre fichier pour le remplacer.</span>
        </p>
        <InvoicePdfDropzone
          :invoice-id="id"
          @uploaded="invoice.hasPdf = true"
        />
      </UiCard>
      <UiCard aria-labelledby="paiements-titre">
        <h2
          id="paiements-titre"
          class="block__title"
        >
          Paiements
        </h2>
        <p
          v-if="!paymentList?.member.length"
          class="block__muted"
        >
          Aucun paiement enregistré.
        </p>
        <ul
          v-else
          class="payments"
        >
          <li
            v-for="payment in paymentList.member"
            :key="payment.id"
          >
            <span>{{ formatDate(payment.paidAt) }} ·
              {{ PAYMENT_METHOD_LABELS[payment.method] }}</span>
            <strong>{{ formatCents(payment.amountCents) }}</strong>
          </li>
        </ul>
      </UiCard>

      <UiCard aria-labelledby="relances-titre">
        <h2
          id="relances-titre"
          class="block__title"
        >
          Relances
        </h2>
        <div class="reminders__head">
          <p v-if="invoice.remindersSuspendedAt">
            Relances suspendues depuis le
            {{ formatDate(invoice.remindersSuspendedAt) }}
          </p>
          <p v-else-if="invoice.nextReminder">
            Prochaine relance le
            <strong>{{ formatDate(invoice.nextReminder.date) }}</strong> · J+{{
              invoice.nextReminder.delayDays
            }}
            · {{ REMINDER_TONE_LABELS[invoice.nextReminder.tone] }}
          </p>
          <p v-else>
            Aucune relance prévue.
          </p>

          <UiButton
            variant="outline"
            :disabled="togglingReminders"
            @click="toggleReminders"
          >
            {{
              invoice.remindersSuspendedAt
                ? "Reprendre les relances"
                : "Suspendre les relances"
            }}
          </UiButton>
          <UiButton
            v-if="canWriteReminder"
            :to="`/dashboard/relances/${encodeURIComponent(invoice.number)}`"
          >
            Rédiger avec l’IA
          </UiButton>
        </div>

        <ReminderTimeline
          v-if="reminderList?.member.length"
          :reminders="reminderList.member"
          @open="openedReminder = $event"
        />
        <UiEmptyState
          v-else
          title="Aucune relance pour l’instant"
          text="Les relances envoyées et programmées apparaîtront ici."
        />

        <ReminderContentModal
          v-model:open="reminderModalOpen"
          :reminder="openedReminder"
        />
      </UiCard>

      <UiModal
        v-model:open="modalOpen"
        title="Enregistrer un paiement"
      >
        <form
          class="pay-form"
          novalidate
          @submit.prevent="submitPayment"
        >
          <p class="block__muted">
            Reste dû : {{ formatCents(remainingCents) }}
          </p>
          <UiField
            v-slot="{ id: fieldId, describedby, invalid }"
            label="Montant reçu (€)"
            :error="errors.amount"
          >
            <input
              :id="fieldId"
              v-model="form.amount"
              inputmode="decimal"
              :aria-describedby="describedby"
              :aria-invalid="invalid"
            >
          </UiField>
          <UiField
            v-slot="{ id: fieldId, describedby, invalid }"
            label="Date du paiement"
            :error="errors.paidAt"
          >
            <input
              :id="fieldId"
              v-model="form.paidAt"
              type="date"
              :max="today"
              :aria-describedby="describedby"
              :aria-invalid="invalid"
            >
          </UiField>
          <UiField
            v-slot="{ id: fieldId, describedby, invalid }"
            label="Moyen de paiement"
            :error="errors.method"
          >
            <select
              :id="fieldId"
              v-model="form.method"
              :aria-describedby="describedby"
              :aria-invalid="invalid"
            >
              <option
                v-for="(label, value) in PAYMENT_METHOD_LABELS"
                :key="value"
                :value="value"
              >
                {{ label }}
              </option>
            </select>
          </UiField>
          <UiAlert
            v-if="errors.form"
            tone="error"
          >
            {{ errors.form }}
          </UiAlert>
          <UiButton
            type="submit"
            block
            :loading="sending"
          >
            Enregistrer
          </UiButton>
        </form>
      </UiModal>
      <UiModal
        v-model:open="confirmOpen"
        :title="pendingConfirm ? INVOICE_ACTIONS[pendingConfirm].label : ''"
      >
        <p v-if="pendingConfirm">
          {{ INVOICE_ACTIONS[pendingConfirm].confirm }}
        </p>
        <div class="confirm__buttons">
          <UiButton
            variant="outline"
            @click="pendingConfirm = null"
          >
            Annuler
          </UiButton>
          <UiButton
            v-if="pendingConfirm"
            variant="danger"
            :loading="runningAction !== null"
            @click="runAction(pendingConfirm)"
          >
            Confirmer
          </UiButton>
        </div>
      </UiModal>
    </template>
  </div>
</template>

<style scoped>
.detail {
  display: flex;
  flex-direction: column;
  gap: var(--space-5);
  max-width: 1100px;
}

.detail__back {
  align-self: flex-start;
  font-size: var(--text-sm);
  font-weight: 600;
  text-decoration: none;
}

.detail__head {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: flex-end;
  gap: var(--space-4);
}

.detail__title-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: var(--space-3);
}

.detail__title {
  font-size: var(--text-2xl);
}

.detail__client {
  margin-top: var(--space-1);
  font-weight: 600;
}

.detail__grid {
  display: grid;
  gap: var(--space-4);
}

.block__title {
  margin-bottom: var(--space-3);
  font-size: var(--text-lg);
}

.detail__actions {
  display: flex;
  flex-wrap: wrap;
  gap: var(--space-2);
}

.confirm__buttons {
  display: flex;
  justify-content: flex-end;
  gap: var(--space-2);
  margin-top: var(--space-4);
}

.block__subtitle {
  margin: var(--space-5) 0 var(--space-2);
  font-size: var(--text-base);
}

.block__muted {
  font-size: var(--text-sm);
  color: var(--color-muted);
}

.amounts div {
  display: flex;
  justify-content: space-between;
  gap: var(--space-3);
  padding: var(--space-2) 0;
  border-bottom: 1px solid var(--color-line);
}

.amounts dt {
  color: var(--color-muted);
}

.amounts dd {
  margin: 0;
  font-variant-numeric: tabular-nums;
}

.amounts__remaining dt,
.amounts__remaining dd {
  font-weight: 700;
  color: var(--color-text);
}

.late {
  font-weight: 700;
  color: var(--color-warning);
}

.progress {
  height: 8px;
  margin: var(--space-4) 0 var(--space-2);
  overflow: hidden;
  border-radius: 4px;
  background: var(--color-line);
}

.progress span {
  display: block;
  height: 100%;
  background: var(--color-success);
  transition: width 300ms;
}

.payments {
  margin: 0;
  padding: 0;
  list-style: none;
}

.payments li {
  display: flex;
  justify-content: space-between;
  gap: var(--space-3);
  padding: var(--space-3) 0;
  border-bottom: 1px solid var(--color-line);
  font-variant-numeric: tabular-nums;
}

.pay-form {
  display: flex;
  flex-direction: column;
  gap: var(--space-4);
}

.pdf__actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: var(--space-3);
  margin-bottom: var(--space-3);
}

@media (min-width: 900px) {
  .detail__grid {
    grid-template-columns: 1fr 1fr;
  }
}
</style>
