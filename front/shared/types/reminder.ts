import type { Iri, JsonLdResource, IsoDate } from './api'

/** Mêmes valeurs que les enums Tone et SendMode de l'API */
export type ReminderTone = 'courteous' | 'firm' | 'formal_notice'
export type ReminderSendMode = 'auto' | 'after_validation'

export interface ReminderStep extends JsonLdResource {
  id: number
  delayDays: number
  tone: ReminderTone
  sendMode: ReminderSendMode
  /** Modèles avec variables, ex. « Facture {numero} » */
  subject: string
  body: string
}

/** Lecture seule : les étapes se modifient une par une (/reminder_steps) */
export interface ReminderScenario extends JsonLdResource {
  id: number
  name: string
  /** Triées par délai croissant */
  steps: ReminderStep[]
}

export interface ReminderStepInput {
  /** Seulement à la création */
  scenario?: Iri
  delayDays: number
  tone: ReminderTone
  sendMode: ReminderSendMode
  subject: string
  body: string
}

export interface ReminderPreview {
  subject: string
  body: string
}

/** Statuts de la state machine `reminder` de l'API */
export type ReminderStatus = 'scheduled' | 'awaiting_validation' | 'sent' | 'failed' | 'cancelled'

/** Groupe reminder:read : l'étape est imbriquée (sans objet ni texte), la facture est une IRI */
export interface Reminder extends JsonLdResource {
  id: number
  /** Facture imbriquée par l'API, numéro et client seulement */
  invoice: JsonLdResource & {
    id: number
    number: string
    client: JsonLdResource & { id: number, name: string }
  }
  step: JsonLdResource & Pick<ReminderStep, 'id' | 'delayDays' | 'tone' | 'sendMode'>
  /** Texte final, variables déjà remplacées */
  subject: string
  body: string
  status: ReminderStatus
  sentAt: IsoDate | null
  failureReason: string | null
  validatedAt: IsoDate | null
}

/** Calculée par NextReminderPolicy, seulement sur GET /invoices/{id} */
export interface NextReminder {
  date: IsoDate
  tone: ReminderTone
  delayDays: number
}

/** Brouillon proposé par POST /invoices/{id}/reminder-draft. Rien n'est enregistré */
export interface ReminderDraft {
  subject: string
  body: string
  /** true : l'IA n'a pas pu rédiger, c'est le modèle de l'étape */
  fallback: boolean
  tone: ReminderTone
  delayDays: number
  /** Étape du scénario à laquelle la relance sera rattachée à l'envoi */
  stepId: number
}

/** Corps de POST /invoices/{id}/reminders : le texte relu, envoyé tel quel */
export interface ManualReminderInput {
  step: number
  subject: string
  body: string
}
