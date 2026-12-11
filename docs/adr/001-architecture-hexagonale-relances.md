# ADR 0001 — Architecture hexagonale pour le module de relances

- Statut : acceptée
- Date : décembre 2026

## Contexte

Le module de relances décide, pour une facture et un jour donnés, quelle relance envoyer : J+3 courtoise, J+15 ferme, J+30 mise en demeure à valider. Ces règles sont le cœur de Recouvra :

- R1 : seules les factures échues (`overdue`) ou déjà relancées (`reminded`) sont relancées ;
- R2 : une étape déjà envoyée ne repart jamais ;
- R3 : si plusieurs étapes sont dues, seule la plus avancée part ;
- R4 : client sans email → rien ;
- R5 : relances suspendues → rien ;
- R6 : reste dû à 0 → rien.

Une erreur sur ces règles a un coût réel : une mise en demeure envoyée à un client qui a déjà payé, ou une relance envoyée deux fois. Il faut pouvoir les tester une par une, vite, sans base de données.

Le reste de l’API (clients, factures, paiements) est du CRUD exposé par API Platform : des entités Doctrine dans `src/Entity`, avec des processors et des voters.

## Décision

Le module de relances suit une architecture hexagonale (ports et adaptateurs), dans `src/Reminder`, en trois couches :

| Couche | Rôle | Exemples |
|---|---|---|
| `Domain` | Règles métier, en PHP pur | `NextReminderPolicy`, `LatePenaltyCalculator`, `Scenario`, `Step`, `InvoiceSnapshot`, `Decision` |
| `Application` | Cas d’usage, ne connaît que le domaine et des interfaces (ports) | `PrepareDueReminders`, `ReminderRenderer`, ports `RemindableInvoiceReader`, `ScenarioReader`, `PlannedReminderWriter` |
| `Infrastructure` | Implémente les ports avec Doctrine | `DoctrineRemindableInvoiceReader`, `DoctrineScenarioReader`, `DoctrinePlannedReminderWriter` |

```mermaid
flowchart LR
    subgraph Infrastructure
        R1[DoctrineRemindableInvoiceReader]
        R2[DoctrineScenarioReader]
        W1[DoctrinePlannedReminderWriter]
    end
    subgraph Application
        UC[PrepareDueReminders]
        P1([RemindableInvoiceReader])
        P2([ScenarioReader])
        P3([PlannedReminderWriter])
    end
    subgraph Domain
        NRP[NextReminderPolicy]
        LPC[LatePenaltyCalculator]
    end
    R1 -. implémente .-> P1
    R2 -. implémente .-> P2
    W1 -. implémente .-> P3
    UC --> P1
    UC --> P2
    UC --> P3
    UC --> NRP
    NRP --> LPC
```

Les dépendances vont toujours vers le domaine : `Infrastructure → Application → Domain`, jamais l’inverse.

### Exemple

La facture F-2026-0004 est échue le 1er novembre, le scénario prévoit J+3, J+15 et J+30, et seule J+3 a été envoyée. Le 20 novembre (J+19) :

```php
$decision = (new NextReminderPolicy())->decide($snapshot, $scenario, new \DateTimeImmutable('2026-11-20'));
// → étape J+15 (ferme) : J+3 est déjà partie (R2), J+30 n’est pas encore due
```

Ce test tourne sans kernel Symfony ni base de données : `$snapshot` et `$scenario` sont de simples objets PHP construits dans le test.

## Vérification automatique : PHPat plutôt que Deptrac

Les règles d’architecture sont vérifiées dans `api/tests/Architecture/ReminderArchitecture.php` :

- `Domain` ne dépend que de `Domain` ;
- `Application` ne dépend que de `Application` et `Domain`.

Une classe du domaine qui importerait `Doctrine\ORM\EntityManagerInterface` fait échouer `make lint` et la CI.

L’issue prévoyait Deptrac. J’ai choisi PHPat, une extension de PHPStan :

- il tourne dans `make lint` et dans le job PHPStan existant : pas d’outil ni d’étape de CI en plus ;
- les règles sont écrites en PHP, avec un message (`because`) qui explique la règle quand elle casse ;
- pour deux règles, Deptrac (fichier de config séparé, couches et ruleset) aurait été plus lourd.

## Alternatives écartées

- **Services dans `src/Service`, qui utilisent directement les entités et l’EntityManager.** C’est plus rapide à écrire, mais chaque test de règle aurait demandé la base de données (`KernelTestCase`, fixtures), et les règles auraient été mélangées avec Doctrine.
- **Architecture hexagonale pour toute l’API.** Pour du CRUD sans règle métier, API Platform fait déjà le travail : ajouter des ports et des adaptateurs n’aurait apporté que du code en plus.

## Conséquences

- Les règles de relance sont testées en millisecondes avec des tests unitaires purs (`tests/Unit/Reminder`).
- Un changement de stockage ne touche que `Infrastructure`. L’envoi par email (#160) ajoutera un port `ReminderMailer` et son adaptateur Symfony Mailer, sans toucher au domaine.
- En contrepartie, il y a plus de classes : des objets du domaine (`InvoiceSnapshot`) en plus des entités Doctrine, et un mapper entre les deux (`RemindableInvoiceMapper`).
- Deux styles cohabitent dans l’API : CRUD standard dans `src/Entity`, hexagonal dans `src/Reminder`. Ce choix est volontaire et limité à ce module.