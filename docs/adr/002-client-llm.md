# ADR 0002 — Client LLM : appels HTTP au format OpenAI, modèle local pour l'instant

- Statut : accepté
- Date : 2026-12-16
- Issue : #164

## Contexte

Recouvra va utiliser un LLM pour lire des factures PDF (#165) et rédiger des relances (#167).
Le code métier ne doit pas dépendre d'un fournisseur, la CI ne doit faire aucun appel réseau,
et le contenu des factures ne doit jamais apparaître dans les logs.

## Décision

- **Interface `App\AI\LlmClient`** : le code métier ne connaît qu'elle.
- **Appels HTTP directs** (`symfony/http-client`) au format *chat completions* d'OpenAI,
  devenu un standard de fait. Un seul adaptateur, `OpenAiCompatibleLlmClient`,
  fonctionne avec tout fournisseur compatible : changer de fournisseur = changer
  `LLM_BASE_URL`, `LLM_MODEL` et `LLM_API_KEY`.
  Symfony AI (Platform) a été écarté pour l'instant : couche d'abstraction en plus,
  alors que l'objectif est de comprendre et maîtriser les appels.
- **Modèle local pour l'instant** : Ollama + `qwen2.5:3b` en développement. Aucune donnée ne quitte la machine.
- **Tests et CI** : `FakeLlmClient` remplace le client en environnement `test`.
- **Robustesse** : timeout de 30 s, 2 retries sur erreur réseau, 429 et 5xx ;
  toute panne devient une `LlmUnavailableException` (erreur métier, pas une 500).
- **Observabilité** : canal de log `ai` (fonction, modèle, tokens, coût estimé, durée), jamais le contenu.
- **Coûts** : quota d'appels par entreprise et par jour (`symfony/rate-limiter`, `AI_DAILY_LIMIT`).

## Reporté

Le choix du fournisseur de production. Critères retenus : hébergement dans l'UE et conformité RGPD
(factures de clients réels), prix par million de tokens, qualité de la sortie JSON structurée.


## Conséquences

- Pas de dépendance à un SDK : on voit exactement ce qui part sur le réseau.
- La qualité dépend du modèle : `qwen2.5:3b` suffit pour développer, mais il faudra la mesurer
  sur le jeu d'évaluation (#169) avant la mise en production.