/**
 * Client HTTP vers le proxy BFF.
 * Toutes les pages passent par ici et non par /api/backend directement.
 */
export function useApi() {
  const nuxtApp = useNuxtApp()
  const { clear } = useUserSession()

  return $fetch.create({
    baseURL: '/api/backend',
    headers: {
      'Accept': 'application/ld+json',
      'Content-Type': 'application/ld+json',
    },
    async onResponseError({ response }) {
      // Session absente ou expirée : on vide aussi l'état côté navigateur,
      // sinon le middleware renvoie de /login vers /dashboard (loggedIn encore à true)
      if (response.status === 401) {
        await clear()
        await nuxtApp.runWithContext(() => navigateTo('/login'))
      }
    },
  })
}
