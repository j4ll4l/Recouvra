<script setup lang="ts">
import type { FaqItem } from '~/components/landing/Faq.vue'
import type { RelatedLink } from '~/components/public/Related.vue'
import { computeLatePenalties, PENALTY_RATES } from '#shared/utils/penalties'
import { formatCents } from '#shared/utils/format'
import { addDays } from '#shared/utils/date'

type ClientKind = 'pro' | 'consumer' | 'contractor'

interface Step { day: string, tone: string, note: string, final?: boolean }

const kinds: Record<ClientKind, { label: string, title: string, habit: string, rules: string[], source: string, steps: Step[], tip: string }> = {
  pro: {
    label: 'Entreprise ou commerce',
    title: 'Un client professionnel',
    habit: 'Boulangerie, agence immobilière, bureaux : le paiement passe par la comptabilité. Une facture sans numéro de commande ou envoyée à la mauvaise adresse dort dans un tiroir.',
    rules: [
      'Délai maximal : 60 jours après la date de facture, ou 45 jours fin de mois si c’est prévu au contrat.',
      'Pénalités de retard dues dès le lendemain de l’échéance, sans rappel préalable.',
      'Indemnité forfaitaire de 40 € par facture en retard.',
    ],
    source: 'Code de commerce, art. L441-10 et D441-5.',
    steps: [
      { day: 'J+3', tone: 'Courtois', note: 'Simple rappel, facture jointe' },
      { day: 'J+15', tone: 'Ferme', note: 'Demande d’une date de paiement' },
      { day: 'J+30', tone: 'Formel', note: 'Rappel des pénalités et des 40 €' },
      { day: 'J+45', tone: 'Mise en demeure', note: 'Après votre validation', final: true },
    ],
    tip: 'Envoyez la relance à la comptabilité fournisseurs, avec le numéro de commande ou d’ordre de service.',
  },
  consumer: {
    label: 'Particulier',
    title: 'Un particulier',
    habit: 'Acompte à la commande, solde à la fin du chantier. Le retard vient souvent d’un oubli, d’un virement « en cours » ou d’une finition contestée.',
    rules: [
      'Délai de paiement : celui écrit sur votre devis ou votre facture.',
      'Pas de pénalités du Code de commerce ni d’indemnité de 40 € : ces règles valent entre professionnels.',
      `Intérêts au taux légal (${PENALTY_RATES.consumerRate.toLocaleString('fr-FR')} % au ${PENALTY_RATES.period}) à partir de la mise en demeure.`,
    ],
    source: 'Code civil, art. 1231-6 · taux de l’intérêt légal, arrêté du 26 juin 2026.',
    steps: [
      { day: 'J+3', tone: 'Courtois', note: 'Rappel amical, RIB joint' },
      { day: 'J+10', tone: 'Ferme', note: 'Demande d’une date de paiement' },
      { day: 'J+21', tone: 'Formel', note: 'Annonce de la mise en demeure' },
      { day: 'J+30', tone: 'Mise en demeure', note: 'Après votre validation', final: true },
    ],
    tip: 'Avec un particulier, un appel avant la mise en demeure débloque souvent la situation. Recouvra vous le rappelle.',
  },
  contractor: {
    label: 'Entreprise générale (sous-traitance)',
    title: 'Vous êtes sous-traitant',
    habit: 'Situations de travaux mensuelles, validées par le conducteur de travaux avant paiement. Une situation non validée bloque tout le reste.',
    rules: [
      'Mêmes règles qu’entre professionnels : délai maximal, pénalités et 40 € par facture.',
      'Retenue de garantie : 5 % maximum du marché, à libérer en principe un an après la réception, sauf réserves.',
      'Chaque situation est une facture : elle a sa propre échéance et ses propres relances.',
    ],
    source: 'Code de commerce, art. L441-10 · loi n° 71-584 du 16 juillet 1971.',
    steps: [
      { day: 'J+3', tone: 'Courtois', note: 'Copie au conducteur de travaux' },
      { day: 'J+15', tone: 'Ferme', note: 'Rappel des situations en attente' },
      { day: 'J+30', tone: 'Formel', note: 'Rappel des pénalités et des 40 €' },
      { day: 'J+45', tone: 'Mise en demeure', note: 'Après votre validation', final: true },
    ],
    tip: 'Ajoutez la retenue de garantie comme une facture à part : Recouvra la relancera à sa date de libération.',
  },
}

const kind = ref<ClientKind>('pro')
const tabs = (Object.keys(kinds) as ClientKind[]).map(value => ({ value, label: kinds[value].label }))
const current = computed(() => kinds[kind.value])

const features = [
  { title: 'Facture PDF lue pour vous', text: 'Client, montant et échéance sont extraits du PDF. Vous vérifiez, puis le scénario démarre.' },
  { title: 'Le bon ton au bon moment', text: 'Courtois à J+3, ferme à J+15, formel à J+30 : chaque relance part à 9 h, jamais le week-end.' },
  { title: 'Paiements en plusieurs fois', text: 'Le client règle la moitié ? Le reste dû est recalculé et seules les relances utiles partent.' },
  { title: 'Mise en demeure prête à signer', text: 'Montants, pénalités et articles de loi déjà calculés. Elle ne part qu’après votre validation.' },
]

// Exemple chiffré, calculé avec la même fonction que le calculateur
const example = computeLatePenalties({ amountCents: 48000, dueAt: '2026-09-01', paidAt: addDays('2026-09-01', 45), clientType: 'professional' })

const faq: FaqItem[] = [
  { question: 'Puis-je réclamer 40 € d’indemnité à un particulier ?', answer: 'Non. L’indemnité de 40 € et les pénalités du Code de commerce valent entre professionnels. Pour un particulier, vous pouvez réclamer des intérêts au taux légal à partir de la mise en demeure.' },
  { question: 'Mon client conteste une finition : faut-il continuer à relancer ?', answer: 'Non. Passez la facture en litige : les relances s’arrêtent, l’historique est gardé, et vous reprenez quand le désaccord est réglé.' },
  { question: 'Comment suivre une retenue de garantie ?', answer: 'Ajoutez-la comme une facture à part, avec sa date de libération : en principe un an après la réception des travaux, sauf réserves. Recouvra la relance à cette date.' },
  { question: 'Mes clients verront-ils que la relance vient d’un logiciel ?', answer: 'Chaque email porte le nom de votre entreprise et votre signature, et les réponses arrivent dans votre boîte mail.' },
]

const related: RelatedLink[] = [
  { kind: 'Guide', title: 'Mise en demeure : modèle et étapes', text: 'Le courrier à envoyer quand les relances ne suffisent plus.', to: '/guides/mise-en-demeure-facture-impayee' },
  { kind: 'Outil gratuit', title: 'Calcul des pénalités de retard', text: 'Pénalités, indemnité de 40 € et total, au taux du semestre.', to: '/outils/calcul-penalites-retard' },
  { kind: 'Tarifs', title: '29 € HT par mois', text: 'Pour toute l’entreprise, jusqu’à 5 utilisateurs.', to: '/tarifs' },
]

const breadcrumb = [
  { label: 'Accueil', to: '/' },
  { label: 'Plombiers' },
]

usePublicPage({
  path: '/metiers/plombier',
  title: 'Relance des factures impayées pour les plombiers | Recouvra',
  description: 'Particulier, entreprise ou sous-traitance : les règles, le scénario de relance conseillé et les pénalités à réclamer pour les plombiers et chauffagistes.',
  breadcrumb,
  schemas: [faqSchema(faq)],
})
</script>

<template>
  <div>
    <PublicPageHero
      eyebrow="Plombiers et chauffagistes"
      title="Relance des factures impayées pour les plombiers"
      lead="Dépannage réglé « la semaine prochaine », solde de salle de bain qui traîne, entreprise générale qui paie à 60 jours : Recouvra relance vos clients à votre place, avec le bon ton et les bons montants."
      :breadcrumb="breadcrumb"
    >
      <div class="hero-extra">
        <div class="hero-extra__text">
          <div class="hero-extra__actions">
            <UiButton
              to="/login"
              size="lg"
            >
              Essayer gratuitement
            </UiButton>
            <NuxtLink
              to="/outils/calcul-penalites-retard"
              class="hero-extra__link"
            >Calculer mes pénalités</NuxtLink>
          </div>
          <ul class="hero-extra__points">
            <li>Essai gratuit de 14 jours</li>
            <li>Relances à votre nom</li>
            <li>Mises en demeure validées par vous</li>
          </ul>
        </div>
        <figure class="hero-extra__photo">
          <img
            src="/images/plombier-800.webp"
            srcset="/images/plombier-400.webp 400w, /images/plombier-800.webp 800w"
            sizes="(min-width: 1024px) 560px, 100vw"
            width="800"
            height="600"
            alt="Mains d’un plombier qui coupe un tube au coupe-tube"
            fetchpriority="high"
          >
        </figure>
      </div>
    </PublicPageHero>

    <section
      class="section"
      aria-labelledby="clients-titre"
    >
      <div class="container">
        <LandingSectionHead
          eyebrow="Vos clients"
          title="Chaque client paie à sa façon."
          title-id="clients-titre"
        >
          Les règles et le bon scénario changent selon qui vous doit de l’argent. Choisissez un type de client.
        </LandingSectionHead>

        <UiTabs
          v-model="kind"
          :tabs="tabs"
          label="Type de client"
          panel-id="panneau-client"
          class="kinds"
        />
        <div
          id="panneau-client"
          role="tabpanel"
          :aria-labelledby="`panneau-client-${kind}`"
          class="panel"
        >
          <div class="panel__rules">
            <h3>{{ current.title }}</h3>
            <p>{{ current.habit }}</p>
            <h4>Ce que vous pouvez réclamer</h4>
            <ul>
              <li
                v-for="rule in current.rules"
                :key="rule"
              >
                {{ rule }}
              </li>
            </ul>
            <p class="panel__source">
              {{ current.source }}
            </p>
          </div>
          <div class="panel__steps">
            <h3>Le scénario conseillé</h3>
            <ol>
              <li
                v-for="step in current.steps"
                :key="step.day"
              >
                <span
                  class="step__day"
                  :class="{ 'step__day--final': step.final }"
                >{{ step.day }}</span>
                <span><strong>{{ step.tone }}</strong> · {{ step.note }}</span>
              </li>
            </ol>
            <p class="panel__tip">
              {{ current.tip }}
            </p>
          </div>
        </div>
      </div>
    </section>

    <section
      class="section section--paper"
      aria-labelledby="pour-plombiers"
    >
      <div class="container">
        <LandingSectionHead
          eyebrow="Recouvra pour les plombiers"
          title="Vous êtes sur le chantier, les relances partent."
          title-id="pour-plombiers"
        />
        <ul class="features">
          <li
            v-for="feature in features"
            :key="feature.title"
          >
            <h3>{{ feature.title }}</h3>
            <p>{{ feature.text }}</p>
          </li>
        </ul>

        <div class="example">
          <figure class="mail">
            <figcaption>Exemple : relance J+15 après un dépannage</figcaption>
            <p class="mail__head">
              De : Martin BTP via Recouvra · À : comptabilite@exemple.fr
            </p>
            <p class="mail__subject">
              Facture F-2026-127 toujours impayée
            </p>
            <p>Bonjour,</p>
            <p>Notre facture F-2026-127 de 3 120,00 € pour le remplacement du ballon d’eau chaude du 2 octobre reste impayée malgré notre premier rappel. Merci de nous indiquer une date de règlement sous 8 jours.</p>
            <p>Cordialement,<br>Julie Martin, Martin BTP</p>
          </figure>
          <div class="calc-hint">
            <p>
              Un dépannage de 480 € payé par un professionnel avec {{ example.days }} jours de retard :
              <strong>{{ formatCents(example.penaltyCents) }} de pénalités et {{ formatCents(example.indemnityCents) }} d’indemnité</strong> vous sont dus.
            </p>
            <UiButton
              to="/outils/calcul-penalites-retard"
              variant="outline"
            >
              Faire mon calcul
            </UiButton>
          </div>
        </div>
      </div>
    </section>

    <LandingFaq :items="faq" />

    <PublicRelated :links="related" />

    <PublicCtaBand
      title="Moins de soirées à relancer, plus de factures payées."
      text="Votre premier scénario est prêt en quelques clics."
      secondary-label="Voir les tarifs"
      secondary-to="/tarifs"
    />
  </div>
</template>

<style scoped>
.hero-extra {
  display: grid;
  gap: var(--space-6);
}

.hero-extra__text {
  display: flex;
  flex-direction: column;
  gap: var(--space-6);
}

.hero-extra__actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: var(--space-5);
}

.hero-extra__link {
  font-weight: 600;
  color: var(--color-white);
}

.hero-extra__points {
  display: flex;
  flex-wrap: wrap;
  gap: var(--space-3) var(--space-6);
  margin: 0;
  padding: 0;
  list-style: none;
  font-size: var(--text-sm);
  color: var(--color-text-on-dark);
}

.hero-extra__points li::before {
  content: '✓';
  margin-right: var(--space-2);
  color: var(--color-yellow);
  font-weight: 800;
}

.hero-extra__photo {
  margin: 0;
}

.hero-extra__photo img {
  display: block;
  width: 100%;
  height: auto;
  max-height: 360px;
  object-fit: cover;
  border-radius: var(--radius-md);
}

.kinds {
  margin-top: var(--space-8);
}

.panel {
  display: grid;
  gap: var(--space-8);
  padding: var(--space-6) 0;
}

.panel h3 {
  font-size: var(--text-xl);
}

.panel h4 {
  margin-top: var(--space-2);
  font-size: var(--text-base, 1rem);
}

.panel__rules,
.panel__steps {
  display: flex;
  flex-direction: column;
  gap: var(--space-3);
}

.panel ul {
  display: grid;
  gap: var(--space-2);
  margin: 0;
  padding-left: var(--space-5);
}

.panel__source {
  font-size: var(--text-sm);
  color: var(--color-muted);
}

.panel__steps ol {
  display: grid;
  gap: var(--space-3);
  margin: 0;
  padding: 0;
  list-style: none;
}

.panel__steps li {
  display: flex;
  align-items: center;
  gap: var(--space-4);
}

.step__day {
  display: grid;
  flex: none;
  place-items: center;
  min-width: 58px;
  height: 34px;
  border-radius: var(--radius-sm);
  background: var(--color-ink-2);
  color: var(--color-white);
  font-weight: 700;
}

.step__day--final {
  background: var(--color-yellow);
  color: var(--color-ink);
}

.panel__tip {
  padding: var(--space-4);
  border-left: 4px solid var(--color-yellow);
  background: var(--color-paper);
}

.features {
  display: grid;
  gap: var(--space-5);
  margin: var(--space-8) 0 0;
  padding: 0;
  list-style: none;
}

.features li {
  display: flex;
  flex-direction: column;
  gap: var(--space-2);
  padding: var(--space-6);
  border: 1px solid var(--color-line);
  border-radius: var(--radius-md);
  background: var(--color-white);
}

.features h3 {
  font-size: var(--text-lg);
}

.example {
  display: grid;
  gap: var(--space-6);
  margin-top: var(--space-10);
}

.mail {
  display: flex;
  flex-direction: column;
  gap: var(--space-3);
  margin: 0;
  padding: var(--space-6);
  border: 1px solid var(--color-line);
  border-radius: var(--radius-md);
  background: var(--color-white);
}

.mail figcaption {
  font-size: var(--text-xs);
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--color-muted);
}

.mail__head {
  font-size: var(--text-sm);
  color: var(--color-muted);
}

.mail__subject {
  font-weight: 700;
}

.calc-hint {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  justify-content: center;
  gap: var(--space-4);
  font-size: var(--text-lg);
}

@media (min-width: 1024px) {
  .hero-extra {
    grid-template-columns: 1fr 1fr;
    align-items: start;
  }

  .panel {
    grid-template-columns: 1fr 1fr;
  }

  .features {
    grid-template-columns: repeat(2, 1fr);
  }

  .example {
    grid-template-columns: 1.3fr 1fr;
  }
}
</style>
