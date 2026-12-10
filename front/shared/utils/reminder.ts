import type { ReminderSendMode, ReminderTone, ReminderStatus } from '../types'

export const REMINDER_TONE_LABELS: Record<ReminderTone, string> = {
  courteous: 'Courtois',
  firm: 'Ferme',
  formal_notice: 'Mise en demeure',
}

export const SEND_MODE_LABELS: Record<ReminderSendMode, string> = {
  auto: 'Envoi automatique',
  after_validation: 'Après ma validation',
}

export const REMINDER_STATUS_LABELS: Record<ReminderStatus, string> = {
  scheduled: 'Programmée',
  awaiting_validation: 'À valider',
  sent: 'Envoyée',
  failed: 'Échec',
  cancelled: 'Annulée',
}

/**
 * Variables utilisables dans l'objet et le texte.
 * Même liste que ReminderTemplate::VARIABLES (API) : modifier les deux ensemble.
 */
export const TEMPLATE_VARIABLES = [
  { name: 'client', label: 'Client' },
  { name: 'numero', label: 'N° de facture' },
  { name: 'montant_du', label: 'Montant dû' },
  { name: 'echeance', label: 'Échéance' },
  { name: 'jours_retard', label: 'Jours de retard' },
  { name: 'penalites', label: 'Pénalités' },
  { name: 'indemnite', label: 'Indemnité 40 €' },
  { name: 'total_exigible', label: 'Total exigible' },
  { name: 'entreprise', label: 'Votre entreprise' },
] as const
