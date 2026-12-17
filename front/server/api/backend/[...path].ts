const METHODS_WITH_BODY = ['POST', 'PUT', 'PATCH']
const FORWARDED_RESPONSE_HEADERS = ['content-type', 'content-disposition']

export default defineEventHandler(async (event) => {
  // 1. Pas de session → 401 automatique
  const session = await requireUserSession(event)
  const token = session.secure?.token
  const expiresAt = session.secure?.expiresAt ?? 0

  // 2. JWT expiré → on force une reconnexion
  if (!token || Date.now() >= expiresAt) {
    await clearUserSession(event)
    throw createError({ statusCode: 401, statusMessage: 'Session expirée' })
  }

  // 3. Chemin demandé
  const path = getRouterParam(event, 'path') ?? ''
  if (path.includes('..')) {
    throw createError({ statusCode: 400, statusMessage: 'Chemin invalide' })
  }

  const { apiBaseUrl } = useRuntimeConfig(event)
  const hasBody = METHODS_WITH_BODY.includes(event.method)

  // Octets bruts (false = pas de décodage en texte) : JSON, multipart et PDF passent intacts
  const body = hasBody ? await readRawBody(event, false) : undefined

  // 4. Appel à Symfony avec le JWT
  const response = await $fetch.raw<ArrayBuffer>(`${apiBaseUrl}/${path}`, {
    method: event.method,
    query: getQuery(event),
    body,
    // Content-Type d'origine, avec le "boundary" du multipart
    headers: {
      Authorization: `Bearer ${token}`,
      Accept: getHeader(event, 'accept') ?? 'application/ld+json',
      ...(hasBody && { 'Content-Type': getHeader(event, 'content-type') ?? 'application/ld+json' }),
    },
    responseType: 'arrayBuffer',
    ignoreResponseError: true,
  })

  if (response.status === 401) {
    await clearUserSession(event)
  }

  setResponseStatus(event, response.status)
  for (const name of FORWARDED_RESPONSE_HEADERS) {
    const value = response.headers.get(name)
    if (value) setHeader(event, name, value)
  }

  // Réponse renvoyée telle quelle, octet pour octet
  const data = response._data
  return data && data.byteLength > 0 ? new Uint8Array(data) : null
})
