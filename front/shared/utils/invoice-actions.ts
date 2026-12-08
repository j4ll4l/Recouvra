import type { InvoiceTransition } from '../types'

export interface InvoiceAction {
  label: string
  /** Fin de la route : POST /invoices/{id}/{path} */
  path: string
  variant: 'outline' | 'danger'
  /** Présent si l'action est définitive : texte de la confirmation */
  confirm?: string
}

/** Record<InvoiceTransition, …> : une nouvelle transition oblige à définir son bouton ici */
export const INVOICE_ACTIONS: Record<InvoiceTransition, InvoiceAction> = {
  dispute: { label: 'Mettre en litige', path: 'dispute', variant: 'outline' },
  resolve_dispute: { label: 'Lever le litige', path: 'resolve-dispute', variant: 'outline' },
  write_off: {
    label: 'Passer en irrécouvrable',
    path: 'write-off',
    variant: 'danger',
    confirm: 'La facture ne sera plus relancée. Cette action est définitive.',
  },
}
