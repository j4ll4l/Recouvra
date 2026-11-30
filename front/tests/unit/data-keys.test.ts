import { describe, expect, it } from 'vitest'
import { matchesDataKey } from '../../shared/utils/data-keys'

describe('matchesDataKey', () => {
  it('compare une clé exacte', () => {
    expect(matchesDataKey('clients', ['clients'])).toBe(true)
    expect(matchesDataKey('client-options', ['clients'])).toBe(false)
  })

  it('accepte un préfixe terminé par *', () => {
    expect(matchesDataKey('client-12-invoices', ['client-*'])).toBe(true)
    expect(matchesDataKey('clients', ['client-*'])).toBe(false)
  })

  it('ne confond pas client-1 et client-12', () => {
    expect(matchesDataKey('client-12', ['client-1'])).toBe(false)
  })
})
