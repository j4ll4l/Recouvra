<script setup lang="ts">
import type { Invoice, Reminder } from '#shared/types'
import { formatDate } from '#shared/utils/format'

definePageMeta({ layout: 'dashboard' })
useSeoMeta({ title: 'Relances | Recouvra', robots: 'noindex' })

const route = useRoute()
const reminders = useReminders()
const invoices = useInvoices()

// ---------- Onglet lu dans l'URL : ?onglet=envoyees ----------
const TABS = ['a-venir', 'envoyees', 'suspendues'] as const
type Tab = typeof TABS[number]
const isTab = (value: unknown): value is Tab => TABS.includes(value as Tab)

const tab = computed<Tab>(() => (isTab(route.query.onglet) ? route.query.onglet : 'a-venir'))
const tabModel = computed({
  get: () => tab.value,
  set: (value: string) => navigateTo({ query: { ...route.query, onglet: value === 'a-venir' ? undefined : value } }),
})

// ---------- Données : tout est chargé d'un coup, les compteurs des onglets en ont besoin ----------
const { data: toValidate, refresh: refreshToValidate } = await useAsyncData(
  'reminders-awaiting',
  () => reminders.list({ status: 'awaiting_validation' }),
)
const { data: upcoming, refresh: refreshUpcoming } = await useAsyncData(
  'reminders-scheduled',
  () => reminders.list({ status: 'scheduled' }),
)
const { data: sent } = await useAsyncData(
  'reminders-sent',
  () => reminders.list({ status: 'sent' }),
)
const { data: suspended, refresh: refreshSuspended } = await useAsyncData(
  'invoices-suspended',
  () => invoices.list({ 'exists[remindersSuspendedAt]': true, 'itemsPerPage': 100 }),
)

const tabs = computed(() => [
  { value: 'a-venir', label: 'À venir', count: upcoming.value?.totalItems ?? 0 },
  { value: 'envoyees', label: 'Envoyées', count: sent.value?.totalItems ?? 0 },
  { value: 'suspendues', label: 'Suspendues', count: suspended.value?.totalItems ?? 0 },
])

// ---------- Actions ----------
const busyId = ref<number | null>(null)
const success = ref('')
const actionError = ref('')

async function act(id: number, run: () => Promise<unknown>, message: string) {
  busyId.value = id
  success.value = ''
  actionError.value = ''
  try {
    await run()
    success.value = message
    // Les fiches facture et client affichent aussi les relances
    forgetData('invoice-*', 'client-*', 'dashboard-*')
  }
  catch {
    actionError.value = 'Cette action n’est plus possible. Rechargez la page pour voir l’état actuel.'
  }
  finally {
    busyId.value = null
  }
}

// Validée → quitte « à valider » et arrive dans « À venir », sans recharger la page
const validate = (r: Reminder) => act(r.id, async () => {
  await reminders.validate(r.id)
  await Promise.all([refreshToValidate(), refreshUpcoming()])
}, `Mise en demeure ${r.invoice.number} validée : elle partira au prochain envoi.`)

const cancel = (r: Reminder) => act(r.id, async () => {
  await reminders.cancel(r.id)
  pendingCancel.value = null
  await refreshToValidate()
}, `Mise en demeure ${r.invoice.number} annulée.`)

const suspend = (r: Reminder) => act(r.id, async () => {
  await reminders.suspend(r.invoice.id)
  await refreshSuspended()
}, `Relances suspendues pour ${r.invoice.number}.`)

const resume = (invoice: Invoice) => act(invoice.id, async () => {
  await reminders.resume(invoice.id)
  await refreshSuspended()
}, `Relances reprises pour ${invoice.number}.`)

// ---------- Modales ----------
const openedReminder = ref<Reminder | null>(null)
const contentOpen = computed({
  get: () => openedReminder.value !== null,
  set: (value) => { if (!value) openedReminder.value = null },
})

const pendingCancel = ref<Reminder | null>(null)
const cancelOpen = computed({
  get: () => pendingCancel.value !== null,
  set: (value) => { if (!value) pendingCancel.value = null },
})
</script>

<template>
  <div class="relances">
    <header class="relances__head">
      <h1 class="relances__title">
        Relances
      </h1>
      <UiButton
        to="/dashboard/relances/scenarios"
        variant="outline"
      >
        Régler les scénarios
      </UiButton>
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

    <UiCard
      v-if="toValidate?.member.length"
      aria-labelledby="a-valider-titre"
    >
      <h2
        id="a-valider-titre"
        class="block__title"
      >
        Mises en demeure à valider ({{ toValidate.totalItems }})
      </h2>
      <ReminderList
        :reminders="toValidate.member"
        @open="openedReminder = $event"
      >
        <template #actions="{ reminder }">
          <UiButton
            :disabled="busyId === reminder.id"
            @click="validate(reminder)"
          >
            Valider
          </UiButton>
          <UiButton
            variant="outline"
            :to="`/dashboard/relances/${encodeURIComponent(reminder.invoice.number)}?ton=formal_notice`"
          >
            Réécrire avec l’IA
          </UiButton>
          <UiButton
            variant="outline"
            :disabled="busyId === reminder.id"
            @click="pendingCancel = reminder"
          >
            Annuler
          </UiButton>
        </template>
      </ReminderList>
    </UiCard>

    <UiTabs
      v-model="tabModel"
      :tabs="tabs"
      label="Relances par état"
    />

    <template v-if="tab === 'a-venir'">
      <ReminderList
        v-if="upcoming?.member.length"
        :reminders="upcoming.member"
        @open="openedReminder = $event"
      >
        <template #actions="{ reminder }">
          <UiButton
            variant="outline"
            :disabled="busyId === reminder.id"
            @click="suspend(reminder)"
          >
            Suspendre la facture
          </UiButton>
        </template>
      </ReminderList>
      <UiEmptyState
        v-else
        title="Aucune relance programmée"
      />
    </template>

    <template v-else-if="tab === 'envoyees'">
      <ReminderList
        v-if="sent?.member.length"
        :reminders="sent.member"
        @open="openedReminder = $event"
      />
      <UiEmptyState
        v-else
        title="Aucune relance envoyée"
      />
    </template>

    <template v-else>
      <ul
        v-if="suspended?.member.length"
        class="suspended"
      >
        <li
          v-for="invoice in suspended.member"
          :key="invoice.id"
          class="suspended__item"
        >
          <span>
            <NuxtLink :to="`/dashboard/factures/${invoice.id}`">
              <strong>{{ invoice.number }}</strong>
            </NuxtLink>
            · {{ invoice.client.name }}
            <span class="suspended__date">depuis le {{ formatDate(invoice.remindersSuspendedAt ?? '') }}</span>
          </span>
          <UiButton
            variant="outline"
            :disabled="busyId === invoice.id"
            @click="resume(invoice)"
          >
            Reprendre
          </UiButton>
        </li>
      </ul>
      <UiEmptyState
        v-else
        title="Aucune facture suspendue"
      />
    </template>

    <ReminderContentModal
      v-model:open="contentOpen"
      :reminder="openedReminder"
    />

    <UiModal
      v-model:open="cancelOpen"
      title="Annuler cette mise en demeure ?"
    >
      <p>La mise en demeure de {{ pendingCancel?.invoice.number }} ne partira pas. Cette action est définitive.</p>
      <div class="confirm__actions">
        <UiButton
          variant="outline"
          @click="pendingCancel = null"
        >
          Retour
        </UiButton>
        <UiButton
          variant="danger"
          :disabled="busyId !== null"
          @click="pendingCancel && cancel(pendingCancel)"
        >
          Annuler la mise en demeure
        </UiButton>
      </div>
    </UiModal>
  </div>
</template>

<style scoped>
.relances { display: flex; flex-direction: column; gap: var(--space-4); }
.relances__head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: var(--space-3); }
.relances__title { margin: 0; }
.suspended { display: flex; flex-direction: column; gap: var(--space-2); margin: 0; padding: 0; list-style: none; }
.suspended__item { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: var(--space-3); padding: var(--space-4); border: 1px solid var(--color-line); border-radius: var(--radius-md); background: var(--color-white); }
.suspended__date { font-size: var(--text-sm); color: var(--color-muted); }
.confirm__actions { display: flex; justify-content: flex-end; gap: var(--space-2); margin-top: var(--space-4); }
</style>
