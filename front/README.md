# Recouvra — front (Nuxt 4)

Interface de Recouvra : pages publiques (landing, calculateur, guide, métiers, tarifs) et espace connecté (tableau de bord, factures, clients, paiements).

## Lancer en local

Prérequis : Node (version dans `.nvmrc`) et l’API Symfony lancée (`api/`).

```bash
nvm use
npm ci
cp .env.example .env   # puis remplir les secrets (32 caractères minimum)
npm run dev            # http://localhost:3000
```

Variables d’environnement :

| Variable | Rôle |
|---|---|
| `NUXT_API_BASE_URL` | URL de l’API Symfony (défaut `http://localhost:8000/api`) |
| `NUXT_SESSION_PASSWORD` | Secret de chiffrement du cookie de session (32 caractères minimum) |
| `NUXT_APP_SECRET` | Secret de nuxt-auth-utils (32 caractères minimum) |
| `NUXT_PUBLIC_SITE_URL` | URL publique, utilisée pour les canonical, le sitemap et le JSON-LD |

## Scripts

| Commande | Effet |
|---|---|
| `npm run dev` | Serveur de développement (`npm run dev -- --port 7253` pour changer de port) |
| `npm run check` | Lint, typecheck, tests et build : à lancer avant chaque commit |
| `npm run test` | Tests Vitest (`tests/unit`) |
| `npm run build` | Build de production, avec prérendu des pages publiques |

## Organisation

```
app/
  components/   ui/ (boutons, champs, modale…), landing/, public/, invoice/, client/, penalty/
  composables/  useApi (appels via le BFF), useInvoices, useClients, usePayments, usePublicPage (SEO)
  layouts/      default (pages publiques), dashboard (espace connecté)
  pages/        une page = une route
  utils/        forgetData (invalidation du cache useAsyncData)
server/
  api/auth/     connexion et déconnexion (session chiffrée, le JWT ne va jamais dans le navigateur)
  api/backend/  proxy vers l’API Symfony avec le JWT de la session (BFF)
  routes/       sitemap.xml
shared/
  utils/        logique pure testée : pénalités, dates, TVA, SIRET, formatage, sitemap
```

## Choix techniques

- **BFF** : le navigateur n’appelle que `/api/backend/**`. Le serveur Nuxt ajoute le JWT gardé dans un cookie chiffré `httpOnly`.
- **Rendu** : pages publiques prérendues (HTML statique, idéal pour le SEO), espace connecté rendu côté client (`ssr: false`).
- **Montants en centimes** partout ; conversion en euros seulement à l’affichage.
- **Pas de framework CSS** : variables CSS dans `app/assets/css/main.css`, police Archivo servie depuis le site.
- **Accessibilité** : composants utilisables au clavier, `aria-*` sur les onglets, la modale et les champs, contraste AA.

## Captures

À ajouter dans `docs/captures/` après la recette (voir `docs/recette-atelier-4.md`).
