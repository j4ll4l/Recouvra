import { matchesDataKey } from '#shared/utils/data-keys'

/**
 * À appeler après une création ou une modification : oublie les données useAsyncData
 * qui affichent l'ancienne version, pour que la page suivante les recharge depuis l'API.
 */
export function forgetData(...patterns: string[]) {
  clearNuxtData(key => matchesDataKey(key, patterns))
}
