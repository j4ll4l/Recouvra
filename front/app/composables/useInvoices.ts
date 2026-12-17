import type { Invoice, InvoiceInput, InvoiceStatus, Iri, Paginated } from '#shared/types'
import { INVOICE_ACTIONS } from '#shared/utils/invoice-actions'

type SortDirection = 'asc' | 'desc'

export interface InvoiceFilters {
  'page'?: number
  /** 100 au maximum (pagination_maximum_items_per_page) */
  'itemsPerPage'?: number
  'status'?: InvoiceStatus
  'client'?: Iri
  'number'?: string
  'order[dueAt]'?: SortDirection
  'order[amountTtcCents]'?: SortDirection
  /** true seulement pour les factures dont les relances sont suspendues */
  'exists[remindersSuspendedAt]'?: boolean
}

export function useInvoices() {
  const api = useApi()

  return {
    list: (filters: InvoiceFilters = {}) =>
      api<Paginated<Invoice>>('/invoices', { query: filters }),

    get: (id: number) =>
      api<Invoice>(`/invoices/${id}`),

    create: (input: InvoiceInput) =>
      api<Invoice>('/invoices', { method: 'POST', body: input }),

    // API Platform demande merge-patch+json pour les PATCH
    update: (id: number, input: Partial<InvoiceInput>) =>
      api<Invoice>(`/invoices/${id}`, {
        method: 'PATCH',
        body: input,
        headers: { 'Content-Type': 'application/merge-patch+json' },
      }),

    remove: (id: number) =>
      api(`/invoices/${id}`, { method: 'DELETE' }),

    /** Applique une action ; l'API renvoie la facture à jour */
    transition: (id: number, transition: InvoiceTransition) =>
      api<Invoice>(`/invoices/${id}/${INVOICE_ACTIONS[transition].path}`, { method: 'POST' }),

    /**
     * Envoie le PDF en multipart. On n'utilise pas `api` : il force Content-Type: application/ld+json,
     * alors qu'ici le navigateur doit écrire lui-même multipart/form-data avec son « boundary ».
     */
    uploadPdf: (id: number, file: File) => {
      const form = new FormData()
      form.append('file', file)
      return $fetch<{ hasPdf: boolean }>(`/api/backend/invoices/${id}/pdf`, { method: 'POST', body: form })
    },

    /** Adresse du PDF, à ouvrir dans un nouvel onglet */
    pdfUrl: (id: number) => `/api/backend/invoices/${id}/pdf`,
  }
}
