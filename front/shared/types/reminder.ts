import type { Iri, JsonLdResource } from './api'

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
