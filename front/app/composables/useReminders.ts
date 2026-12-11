import type { Invoice, Iri, Paginated, Reminder, ReminderStatus } from '#shared/types'

export interface ReminderFilters {
  'invoice'?: Iri
  'invoice.client'?: Iri
  'status'?: ReminderStatus
  'itemsPerPage'?: number
}

export function useReminders() {
  const api = useApi()

  return {
    /** Triées de la plus récente à la plus ancienne (order id DESC côté API) */
    list: (filters: ReminderFilters = {}) =>
      api<Paginated<Reminder>>('/reminders', { query: { itemsPerPage: 100, ...filters } }),

    /** L'API renvoie la facture à jour, nextReminder compris */
    suspend: (invoiceId: number) =>
      api<Invoice>(`/invoices/${invoiceId}/suspend-reminders`, { method: 'POST' }),

    resume: (invoiceId: number) =>
      api<Invoice>(`/invoices/${invoiceId}/resume-reminders`, { method: 'POST' }),

    /** Mise en demeure à valider → programmée. L'API renvoie la relance à jour */
    validate: (reminderId: number) =>
      api<Reminder>(`/reminders/${reminderId}/validate`, { method: 'POST' }),

    /** L'API renvoie la relance à jour (status: 'cancelled') */
    cancel: (reminderId: number) =>
      api<Reminder>(`/reminders/${reminderId}/cancel`, { method: 'POST' }),

  }
}
