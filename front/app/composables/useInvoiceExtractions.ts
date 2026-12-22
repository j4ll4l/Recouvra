import type { InvoiceExtraction } from '#shared/types'

export const EXTRACTION_POLL_INTERVAL_MS = 2_000
export const EXTRACTION_TIMEOUT_MS = 60_000

export class ExtractionTimeoutError extends Error {
  constructor() {
    super('timeout')
  }
}

export function useInvoiceExtractions() {
  const api = useApi()

  const get = (id: number) =>
    api<InvoiceExtraction>(`/invoice_extractions/${id}`)

  return {
    /**
     * Envoie le PDF : la lecture se fait ensuite en arrière-plan (réponse 202).
     * $fetch direct, comme uploadPdf : le navigateur écrit lui-même multipart/form-data.
     */
    start: (file: File) => {
      const form = new FormData()
      form.append('file', file)
      return $fetch<InvoiceExtraction>('/api/backend/invoice_extractions', { method: 'POST', body: form })
    },

    get,

    /**
     * Interroge l'API jusqu'à « done » ou « failed ».
     * Lève ExtractionTimeoutError après 60 s ; s'arrête aussi si `signal` est annulé (page quittée).
     */
    async waitUntilFinished(id: number, signal?: AbortSignal): Promise<InvoiceExtraction> {
      const deadline = Date.now() + EXTRACTION_TIMEOUT_MS

      while (Date.now() < deadline) {
        signal?.throwIfAborted()

        const extraction = await get(id)
        if (extraction.status !== 'pending') {
          return extraction
        }

        await new Promise(resolve => setTimeout(resolve, EXTRACTION_POLL_INTERVAL_MS))
      }

      throw new ExtractionTimeoutError()
    },

    /** Rattache la lecture (et son PDF) à la facture créée */
    attach: (id: number, invoiceId: number) =>
      api<{ hasPdf: boolean }>(`/invoice_extractions/${id}/attach`, {
        method: 'POST',
        body: { invoice: invoiceId },
      }),
  }
}
