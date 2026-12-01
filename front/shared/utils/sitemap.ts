/** Pages publiques à indexer. Ajouter ici chaque nouvelle page publique. */
export const PUBLIC_PAGES: { path: string, priority: number }[] = [
  { path: '/', priority: 1 },
  { path: '/tarifs', priority: 0.8 },
  { path: '/outils/calcul-penalites-retard', priority: 0.9 },
  { path: '/guides/mise-en-demeure-facture-impayee', priority: 0.8 },
  { path: '/metiers/plombier', priority: 0.7 },
]

/** Construit le XML du sitemap (protocole sitemaps.org) */
export function buildSitemap(siteUrl: string, pages: { path: string, priority: number }[], lastmod: string): string {
  const urls = pages.map(page => [
    '  <url>',
    `    <loc>${siteUrl}${page.path}</loc>`,
    `    <lastmod>${lastmod}</lastmod>`,
    `    <priority>${page.priority.toFixed(1)}</priority>`,
    '  </url>',
  ].join('\n'))

  return [
    '<?xml version="1.0" encoding="UTF-8"?>',
    '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
    ...urls,
    '</urlset>',
    '',
  ].join('\n')
}
