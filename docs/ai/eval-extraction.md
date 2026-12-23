# Évaluation de l'extraction IA des factures

Jeu fixe : `api/tests/fixtures/invoices/` (10 factures PDF, chacune avec son JSON attendu).
Commande : `bin/console app:ai:eval-extraction [--prompt=invoice_extraction.vN] [--markdown] [--raw]`.
Lancement manuel uniquement (vrais appels au LLM, jamais en CI).

Un montant à `null` sur la facture piégée (injection) compte comme juste.

## Constats

- Le v1 rate la conversion en centimes (×10 ou ×100) et confond HT et TTC : les garde-fous effacent ces montants, ils n'arrivent jamais en base.
- Le v2 décrit les libellés (Total HT, Net à payer…) et remplace le calcul par « recopier puis supprimer les séparateurs » : le HT passe à 10/10.
- Il reste un zéro de trop sur certains TTC : la piste suivante est de demander le montant tel qu'écrit et de le convertir dans le code.
- `confidence` vaut 1 même sur les erreurs avec qwen2.5:3b : ce score n'est pas fiable, il ne remplace pas les garde-fous.

# Mesures

## 2026-12-22 · qwen2.5:3b · invoice_extraction.v1

10 factures · coût total 0.0000 $ · durée moyenne 6.4 s · **55/70 champs justes**

| Champ | Justes |
|---|---|
| number | 8/10 |
| clientName | 8/10 |
| clientSiret | 8/10 |
| amountHtCents | 7/10 |
| amountTtcCents | 5/10 |
| issuedAt | 10/10 |
| dueAt | 9/10 |

<details><summary>Écarts</summary>

- carrelage-dumas-2026-0312 · clientName : attendu "BTP CONFLUENCE", obtenu "CARRELAGE DUMAS EURL"
- carrelage-dumas-2026-0312 · clientSiret : attendu "91233445500033", obtenu "90345678800012"
- carrelage-dumas-2026-0312 · amountTtcCents : attendu 825000, obtenu null
- chauffage-giraud-GC-2026-1187 · number : attendu "GC-2026-1187", obtenu "GC-2026-187"
- chauffage-giraud-GC-2026-1187 · amountTtcCents : attendu 1787698, obtenu null (IA : 178769800)
- elec-pro-FA-2026-118 · number : attendu "FA-2026-118", obtenu "FA-2026-18"
- maconnerie-perret-MP-2026-045 · amountHtCents : attendu 1040000, obtenu 1248000
- maconnerie-perret-MP-2026-045 · amountTtcCents : attendu 1248000, obtenu null (IA : 12480000)
- menuiserie-roux-F26-211 · amountHtCents : attendu 580000, obtenu 638000
- menuiserie-roux-F26-211 · amountTtcCents : attendu 638000, obtenu null (IA : 6380000)
- peinture-bonnet-PB-0098 · clientSiret : attendu null, obtenu "90456789800013"
- peinture-bonnet-PB-0098 · amountTtcCents : attendu 324000, obtenu null (IA : 3240000)
- plaquiste-moreau-PM-552 · clientName : attendu "ATELIER ARCHI SAXE", obtenu "ATALIER ARCHI SAXE"
- plaquiste-moreau-PM-552 · amountHtCents : attendu 200000, obtenu 240000
- plaquiste-moreau-PM-552 · dueAt : attendu "2026-12-12", obtenu null

</details>

## 2026-12-23 · qwen2.5:3b · invoice_extraction.v2

10 factures · coût total 0.0000 $ · durée moyenne 6.2 s · **61/70 champs justes**

Mesure faite avant l'ajout de la règle « sans son libellé » pour `number` (écart « N° F-2026-0150 » ci-dessous).

| Champ | Justes |
|---|---|
| number | 8/10 |
| clientName | 8/10 |
| clientSiret | 8/10 |
| amountHtCents | 10/10 |
| amountTtcCents | 7/10 |
| issuedAt | 10/10 |
| dueAt | 10/10 |

<details><summary>Écarts</summary>

- carrelage-dumas-2026-0312 · clientName : attendu "BTP CONFLUENCE", obtenu "CARRELAGE DUMAS"
- carrelage-dumas-2026-0312 · clientSiret : attendu "91233445500033", obtenu "90345678800012"
- couverture-faure-CF2026-17 · amountTtcCents : attendu 679800, obtenu null (IA : 6798000)
- elec-pro-FA-2026-118 · number : attendu "FA-2026-118", obtenu "FA-2026-18"
- peinture-bonnet-PB-0098 · clientSiret : attendu null, obtenu "90456789800013"
- peinture-bonnet-PB-0098 · amountTtcCents : attendu 324000, obtenu null (IA : 3240000)
- plaquiste-moreau-PM-552 · clientName : attendu "ATELIER ARCHI SAXE", obtenu "ATALIER ARCHI SAXE"
- plomberie-martin-F-2026-0150 · number : attendu "F-2026-0150", obtenu "N° F-2026-0150"
- plomberie-martin-F-2026-0150 · amountTtcCents : attendu 370700, obtenu null (IA : 3707000)

</details>