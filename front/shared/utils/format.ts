const euro = new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' })

export function formatCents(cents: number): string {
  return euro.format(cents / 100)
}

const dateFr = new Intl.DateTimeFormat('fr-FR', { timeZone: 'Europe/Paris' })

/** « 2026-11-04 » ou « 2026-11-04T10:07:41+00:00 » → « 04/11/2026 » */
export function formatDate(isoDate: string): string {
  // Date seule (échéance) : pas de fuseau horaire, on la garde telle quelle
  if (isoDate.length === 10) {
    const [year, month, day] = isoDate.split('-')
    return `${day}/${month}/${year}`
  }
  // Date et heure (sentAt, remindersSuspendedAt) : affichée à l'heure de Paris
  return dateFr.format(new Date(isoDate))
}

export function parseEurosToCents(value: string): number | null {
  const normalized = value.replace(/\s/g, '').replace(',', '.')
  const match = /^(\d+)(?:\.(\d{1,2}))?$/.exec(normalized)
  if (!match) {
    return null
  }

  const euros = Number(match[1])
  const cents = Number((match[2] ?? '').padEnd(2, '0'))
  return euros * 100 + cents
}
