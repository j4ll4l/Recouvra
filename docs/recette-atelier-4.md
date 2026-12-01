# Recette de l’atelier 4 — interface

Date : 1/12/2026  · Navigateur : Firefox Developer Edition · Testé par : Jallal

## 1. Contrôles automatiques (faits avant la PR)

- axe-core (WCAG 2.1 AA) sur 16 pages × 2 largeurs (390 px et 1 440 px), pages publiques et espace connecté : **0 erreur** après corrections
- Défilement horizontal à 390 px : **aucun**, sur toutes les pages
- Corrigé pendant la recette :
  - landing, chiffres « 1 2 3 » des étapes : contraste 1,6:1 → texte encre souligné de jaune
  - tarifs : deux zones avec le même nom pour les lecteurs d’écran → nom propre pour le tableau
  - modale de paiement : le champ date débordait sur iPhone → largeur minimale retirée

## 2. Lighthouse (mobile, navigation privée, sur `npm run build` + `node .output/server/index.mjs`)

| Page | Performance | Accessibilité | Bonnes pratiques | SEO |
|---|---|---|---|---|
| `/` | | | | |
| `/outils/calcul-penalites-retard` | | | | |
| `/dashboard/factures` | | | | — |

Objectif : performance ≥ 90, accessibilité 100, SEO 100 sur les pages publiques.

## 3. Parcours au clavier seul (Tab, Maj+Tab, Entrée, Espace, Échap, flèches)

- [ ] Connexion : focus visible partout, « Afficher le mot de passe » au clavier, erreur annoncée
- [ ] Créer un client, puis le modifier : erreurs sous les champs, retour sur la fiche à jour
- [ ] Créer une facture pour ce client : TVA, échéance, la facture apparaît dans la liste et sur la fiche client
- [ ] Liste des factures : onglets avec les flèches, recherche, tri, pagination
- [ ] Enregistrer un paiement partiel : la modale s’ouvre, Échap la ferme, le focus revient sur le bouton
- [ ] Menu mobile des pages publiques : ouverture, Échap, fermeture au changement de page
- [ ] Lien « Aller au contenu » au premier Tab

## 4. Lecteur d’écran (VoiceOver : Cmd + F5 sur Mac)

- [ ] Connexion : chaque champ est annoncé avec son libellé, l’erreur est lue
- [ ] Détail d’une facture : titre, statut, montants, puis la modale de paiement (titre annoncé, erreurs lues)

## 5. Affichage

- [ ] Chaque page à 390 px (iPhone ou outils de développement) et à 1 440 px
- [ ] Captures desktop et mobile ajoutées dans `docs/captures/` et jointes à la PR

## Défauts trouvés

| Page | Défaut | Bloquant ? | Issue |
|---|---|---|---|
| | | | |
