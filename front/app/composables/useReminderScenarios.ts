import type { Iri, Paginated, ReminderPreview, ReminderScenario, ReminderStep, ReminderStepInput } from '#shared/types'

export function useReminderScenarios() {
  const api = useApi()

  return {
    /** Le scénario de l'entreprise (un seul pour l'instant) */
    getDefault: async () =>
      (await api<Paginated<ReminderScenario>>('/reminder_scenarios')).member[0] ?? null,

    createStep: (input: ReminderStepInput) =>
      api<ReminderStep>('/reminder_steps', { method: 'POST', body: input }),

    // API Platform demande merge-patch+json pour les PATCH
    updateStep: (id: number, input: Partial<ReminderStepInput>) =>
      api<ReminderStep>(`/reminder_steps/${id}`, {
        method: 'PATCH',
        body: input,
        headers: { 'Content-Type': 'application/merge-patch+json' },
      }),

    removeStep: (id: number) =>
      api(`/reminder_steps/${id}`, { method: 'DELETE' }),

    /** Texte rendu avec une facture, rien n'est enregistré */
    preview: (invoice: Iri, subject: string, body: string) =>
      api<ReminderPreview>('/reminder_previews', { method: 'POST', body: { invoice, subject, body } }),
  }
}
