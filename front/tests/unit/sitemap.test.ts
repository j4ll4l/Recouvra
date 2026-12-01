import { describe, expect, it } from 'vitest'
import { buildSitemap, PUBLIC_PAGES } from '../../shared/utils/sitemap'

describe('sitemap', () => {
  const xml = buildSitemap('https://recouvra.fr', PUBLIC_PAGES, '2026-11-28')

  it('liste chaque page publique avec son URL complète', () => {
    for (const page of PUBLIC_PAGES) expect(xml).toContain(`<loc>https://recouvra.fr${page.path}</loc>`)
  })

  it('ne contient aucune page de l’espace connecté', () => {
    expect(xml).not.toContain('/dashboard')
    expect(xml).not.toContain('/login')
  })

  it('n’a pas deux fois la même URL', () => {
    const paths = PUBLIC_PAGES.map(page => page.path)
    expect(new Set(paths).size).toBe(paths.length)
  })
})
