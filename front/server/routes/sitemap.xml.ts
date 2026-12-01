import { buildSitemap, PUBLIC_PAGES } from '#shared/utils/sitemap'

// Généré au build (prerender) : la date est celle du déploiement
export default defineEventHandler((event) => {
  const { siteUrl } = useRuntimeConfig(event).public
  setHeader(event, 'Content-Type', 'application/xml; charset=utf-8')
  return buildSitemap(siteUrl, PUBLIC_PAGES, new Date().toISOString().slice(0, 10))
})
