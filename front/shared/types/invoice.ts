import type { Iri, IsoDate, JsonLdResource } from './api'
import type { Client } from './client'
import type { NextReminder } from './reminder'

/** Statuts présents dans l'API (voir les fixtures) */
export type InvoiceStatus
  = | 'draft'
    | 'issued'
    | 'overdue'
    | 'reminded'
    | 'paid'
    | 'disputed'
    | 'written_off'

export interface Invoice extends JsonLdResource {
  id: number
  number: string
  /** Client imbriqué : seul `name` est dans le groupe invoice:read */
  client: JsonLdResource & Pick<Client, 'name'>
  amountHtCents: number
  amountTtcCents: number
  status: InvoiceStatus
  issuedAt: IsoDate
  dueAt: IsoDate
  /** Paiements renvoyés sous forme d'IRI */
  payments: Iri[]
  /** Actions possibles maintenant, calculées par l'API */
  availableTransitions: InvoiceTransition[]
  /** Date de suspension, ou null si les relances sont actives */
  remindersSuspendedAt: IsoDate | null
  /** Absent dans les listes, null si aucune relance n'est prévue */
  nextReminder?: NextReminder | null
  /** true si un PDF est joint (le chemin du fichier n'est jamais exposé) */
  hasPdf: boolean

}

/** Corps d'un POST / PATCH (groupe invoice:write). Le client est envoyé en IRI. */
export interface InvoiceInput {
  client: Iri
  number: string
  amountHtCents: number
  amountTtcCents: number
  issuedAt: IsoDate
  dueAt: IsoDate
}

/** Transitions que l'utilisateur peut déclencher lui-même (metadata.manual dans le workflow) */
export type InvoiceTransition = 'dispute' | 'resolve_dispute' | 'write_off'
