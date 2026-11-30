/**
 * Une clé useAsyncData correspond-elle à l'un des motifs ?
 * 'clients' : la clé exacte · 'client-*' : toutes les clés qui commencent par 'client-'
 */
export function matchesDataKey(key: string, patterns: string[]): boolean {
  return patterns.some(pattern => (pattern.endsWith('*')
    ? key.startsWith(pattern.slice(0, -1))
    : key === pattern))
}
