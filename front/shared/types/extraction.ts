export type InvoiceExtractionStatus = 'pending' | 'done' | 'failed'

/** Raisons d'échec renvoyées par l'API, plus « timeout » décidé par le front */
export type ExtractionFailureReason
  = | 'scanned_pdf'
    | 'quota_exceeded'
    | 'ai_unavailable'
    | 'invalid_ai_response'
    | 'timeout'

export const EXTRACTED_FIELDS = [
  'number',
  'clientName',
  'clientSiret',
  'amountHtCents',
  'amountTtcCents',
  'issuedAt',
  'dueAt',
] as const

export type ExtractedField = typeof EXTRACTED_FIELDS[number]

/** Ce que l'IA a lu. null = absent ou rejeté par les garde-fous : à vérifier */
export interface ExtractedInvoiceData {
  number: string | null
  clientName: string | null
  clientSiret: string | null
  amountHtCents: number | null
  amountTtcCents: number | null
  /** AAAA-MM-JJ */
  issuedAt: string | null
  dueAt: string | null
  confidence: Record<ExtractedField, number>
}

export interface InvoiceExtraction {
  id: number
  status: InvoiceExtractionStatus
  result: ExtractedInvoiceData | null
  error: ExtractionFailureReason | null
}
