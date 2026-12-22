import type { ExtractionFailureReason } from '../types'

/** Message affiché quand la lecture échoue : l'utilisateur continue à la main, le PDF reste joint */
export const EXTRACTION_FAILURE_MESSAGES: Record<ExtractionFailureReason, string> = {
  scanned_pdf: 'Ce PDF est une image (document scanné) : il ne peut pas être lu automatiquement.',
  quota_exceeded: 'Le nombre de lectures automatiques du jour est atteint.',
  ai_unavailable: 'La lecture automatique est indisponible pour le moment.',
  invalid_ai_response: 'La lecture automatique n’a pas donné de résultat exploitable.',
  timeout: 'La lecture prend trop de temps.',
}
