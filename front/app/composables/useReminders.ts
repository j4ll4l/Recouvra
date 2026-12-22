import type { Invoice, Iri, ManualReminderInput, Paginated, Reminder, ReminderDraft, ReminderStatus, ReminderTone } from '#shared/types'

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

    /** Brouillon rédigé par l'IA (ou modèle de l'étape si fallback). Peut prendre 10 à 30 s */
    draft: (invoiceId: number, options: { tone?: ReminderTone, shorter?: boolean } = {}) =>
      api<ReminderDraft>(`/invoices/${invoiceId}/reminder-draft`, { method: 'POST', body: options }),

    /** Envoie le texte relu, exactement tel quel (202 : l'email part via le worker) */
    sendManual: (invoiceId: number, input: ManualReminderInput) =>
      api<{ id: number, status: string }>(`/invoices/${invoiceId}/reminders`, { method: 'POST', body: input }),

  }
}
