<script setup lang="ts">
import type { FaqItem } from '~/components/landing/Faq.vue'
import type { RelatedLink } from '~/components/public/Related.vue'

/**
 * Relecture juridique : à remplir seulement avec l'accord de la personne.
 * Tant que c'est null, la page dit « relecture en cours » et le JSON-LD n'a pas de relecteur.
 */
const reviewer = null as { name: string, jobTitle: string } | null
const updatedAt = '2026-11-28'
const updatedLabel = new Date(updatedAt).toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' })

const toc = [
  { id: 'quand', label: 'Quand l’envoyer' },
  { id: 'contenu', label: 'Ce qu’elle doit contenir' },
  { id: 'modele', label: 'Le modèle à copier' },
  { id: 'envoi', label: 'Comment l’envoyer' },
  { id: 'ensuite', label: 'S’il ne paie toujours pas' },
  { id: 'faq', label: 'Questions fréquentes' },
]

const contents = [
  { title: 'Vos coordonnées', text: 'Nom, adresse, SIRET.' },
  { title: 'Celles du client', text: 'Raison sociale et adresse de facturation.' },
  { title: 'Les mots « mise en demeure »', text: 'Sans eux, le courrier peut passer pour une simple relance.' },
  { title: 'La facture concernée', text: 'Numéro, date, montant TTC et date d’échéance.' },
  { title: 'La somme réclamée, détaillée', text: 'Principal, pénalités de retard et indemnité de 40 € (entre professionnels).' },
  { title: 'Un délai pour payer', text: 'Aucun délai n’est fixé par la loi : 8 jours est l’usage.' },
  { title: 'La suite si rien ne change', text: 'Par exemple une injonction de payer.' },
  { title: 'Date et signature', text: 'Du dirigeant ou d’une personne habilitée.' },
]

const letter = `[Votre entreprise]
[Adresse]
SIRET [SIRET]

[Nom du client]
[Adresse du client]

À [ville], le [date]

Lettre recommandée avec accusé de réception
Objet : mise en demeure de payer — facture n° [numéro]

Madame, Monsieur,

Malgré nos relances du [dates], la facture n° [numéro] du [date], d’un montant de [montant] TTC, échue le [échéance], reste impayée.

Par la présente, nous vous mettons en demeure de nous régler sous huit jours à compter de la réception de ce courrier la somme de [total], soit :
– principal : [montant] ;
– pénalités de retard : [pénalités], au taux de [taux] (art. L441-10 du Code de commerce) ;
– indemnité forfaitaire pour frais de recouvrement : 40,00 € (art. D441-5 du Code de commerce).

À défaut de paiement dans ce délai, nous engagerons une procédure de recouvrement judiciaire, sans autre avis.

Veuillez agréer, Madame, Monsieur, nos salutations distinguées.

[Nom, fonction]
[Signature]`

// Les passages entre crochets sont surlignés à l'écran
const letterParts = letter.split(/(\[[^\]]+\])/).map(text => ({ text, blank: text.startsWith('[') }))

const copyStatus = ref('')
async function copyLetter() {
  try {
    await navigator.clipboard.writeText(letter)
    copyStatus.value = 'Modèle copié. Collez-le dans votre traitement de texte.'
  }
  catch {
    copyStatus.value = 'Copie impossible : sélectionnez le texte du modèle à la main.'
  }
}

const sendings = [
  { tag: 'Conseillé', title: 'Lettre recommandée avec AR', text: 'La preuve la plus solide : date d’envoi et de réception.' },
  { tag: 'Conseillé', title: 'Recommandé électronique', text: 'Même valeur qu’un recommandé papier, sans passer à La Poste.' },
  { tag: 'À éviter seul', title: 'Email simple', text: 'Possible, mais la date de réception est difficile à prouver.' },
]

const nextSteps = [
  { title: 'Appelez votre client', text: 'Un échéancier écrit vaut souvent mieux qu’une procédure longue.' },
  { title: 'Moins de 5 000 € : procédure simplifiée', text: 'Un commissaire de justice contacte votre client. S’il accepte, un titre exécutoire est délivré sans passer par le tribunal.' },
  { title: 'Injonction de payer', text: 'Une requête au tribunal, sans audience : tribunal de commerce si votre client est une société commerciale, tribunal judiciaire dans les autres cas.' },
]

const faq: FaqItem[] = [
  { question: 'Une mise en demeure par email est-elle valable ?', answer: 'Oui, si elle est claire et sans ambiguïté. Mais vous devez pouvoir prouver sa réception : le recommandé, papier ou électronique, reste la solution la plus sûre.' },
  { question: 'Quel délai laisser au client ?', answer: 'La loi ne fixe pas de délai. Huit jours à compter de la réception est l’usage, et laisse le temps de réagir.' },
  { question: 'Faut-il un avocat pour envoyer une mise en demeure ?', answer: 'Non. Vous pouvez l’écrire et la signer vous-même. Un courrier d’avocat ou de commissaire de justice peut toutefois avoir plus de poids.' },
  { question: 'Puis-je y ajouter les pénalités de retard ?', answer: 'Oui, entre professionnels : pénalités au taux de vos conditions générales et indemnité de 40 € par facture.' },
]

const related: RelatedLink[] = [
  { kind: 'Outil gratuit', title: 'Calcul des pénalités de retard', text: 'Le montant exact à indiquer dans votre courrier.', to: '/outils/calcul-penalites-retard' },
  { kind: 'Par métier', title: 'Relances pour les plombiers', text: 'Particulier, entreprise ou sous-traitance : les bons réflexes.', to: '/metiers/plombier' },
  { kind: 'Tarifs', title: 'Recouvra à 29 € HT par mois', text: 'Relances et mises en demeure préparées pour vous.', to: '/tarifs' },
]

const breadcrumb = [
  { label: 'Accueil', to: '/' },
  { label: 'Mise en demeure pour facture impayée' },
]

const title = 'Mise en demeure pour facture impayée : modèle et étapes'
const siteUrl = useRuntimeConfig().public.siteUrl

usePublicPage({
  path: '/guides/mise-en-demeure-facture-impayee',
  title: 'Mise en demeure pour facture impayée : modèle gratuit | Recouvra',
  description: 'Quand envoyer une mise en demeure, ce qu’elle doit contenir et comment l’envoyer. Modèle de lettre gratuit à copier, avec pénalités et indemnité de 40 €.',
  breadcrumb,
  schemas: [
    {
      '@type': 'Article',
      'headline': title,
      'dateModified': updatedAt,
      'inLanguage': 'fr-FR',
      'image': `${siteUrl}/og-image.jpg`,
      'author': { '@type': 'Organization', 'name': 'Recouvra', 'url': siteUrl },
      'publisher': { '@type': 'Organization', 'name': 'Recouvra', 'logo': { '@type': 'ImageObject', 'url': `${siteUrl}/apple-touch-icon.png` } },
      'mainEntityOfPage': `${siteUrl}/guides/mise-en-demeure-facture-impayee`,
      ...(reviewer ? { reviewedBy: { '@type': 'Person', 'name': reviewer.name, 'jobTitle': reviewer.jobTitle } } : {}),
    },
    faqSchema(faq),
  ],
})
</script>

<template>
  <div>
    <PublicPageHero
      eyebrow="Guide · Recouvrement"
      :title="title"
      lead="Vos relances restent sans réponse ? La mise en demeure est le dernier courrier avant la justice. Voici quand l’envoyer, ce qu’elle doit contenir, et un modèle prêt à remplir."
      :breadcrumb="breadcrumb"
    >
      <p class="meta">
        Mis à jour le <time :datetime="updatedAt">{{ updatedLabel }}</time> · 7 min de lecture ·
        <template v-if="reviewer">
          Relu par {{ reviewer.name }}, {{ reviewer.jobTitle }}
        </template>
        <template v-else>
          Relecture juridique en cours
        </template>
      </p>
    </PublicPageHero>

    <div class="container article">
      <nav
        class="toc"
        aria-labelledby="sommaire"
      >
        <details
          class="toc__box"
          open
        >
          <summary
            id="sommaire"
            class="toc__title"
          >
            Sommaire
          </summary>
          <ol class="toc__list">
            <li
              v-for="item in toc"
              :key="item.id"
            >
              <a :href="`#${item.id}`">{{ item.label }}</a>
            </li>
          </ol>
        </details>
      </nav>

      <div class="prose">
        <aside
          class="summary"
          aria-labelledby="en-bref"
        >
          <h2
            id="en-bref"
            class="summary__title"
          >
            En bref
          </h2>
          <ul>
            <li>À envoyer quand les relances amiables restent sans réponse, souvent 30 à 45 jours après l’échéance.</li>
            <li>Elle doit dire « mise en demeure », la somme due et le délai pour payer.</li>
            <li>Envoyez-la en recommandé pour pouvoir prouver la date.</li>
            <li>Entre professionnels, ajoutez les pénalités et l’indemnité de 40 €.</li>
          </ul>
        </aside>

        <section aria-labelledby="quand">
          <h2 id="quand">
            Quand envoyer une mise en demeure ?
          </h2>
          <p>
            Après vos relances amiables : un rappel courtois, puis un rappel plus ferme. Si la facture reste impayée 30 à 45 jours après l’échéance, il est temps.
            La mise en demeure fixe officiellement la date à partir de laquelle votre client est en défaut, et elle est en pratique demandée avant toute procédure.
          </p>
          <p>Avec un client particulier, elle a un effet de plus : les intérêts au taux légal commencent à courir à sa date de réception.</p>
        </section>

        <section aria-labelledby="contenu">
          <h2 id="contenu">
            Ce que la lettre doit contenir
          </h2>
          <ol class="steps">
            <li
              v-for="item in contents"
              :key="item.title"
            >
              <strong>{{ item.title }}</strong>
              <span>{{ item.text }}</span>
            </li>
          </ol>
        </section>

        <section aria-labelledby="modele">
          <h2 id="modele">
            Modèle de mise en demeure à copier
          </h2>
          <p>
            Remplacez les passages surlignés. Pour un client particulier, retirez les lignes sur les pénalités et l’indemnité de 40 €.
            Le montant des pénalités se calcule avec notre <NuxtLink to="/outils/calcul-penalites-retard">calculateur gratuit</NuxtLink>.
          </p>
          <pre
            class="letter"
            tabindex="0"
            aria-label="Modèle de lettre de mise en demeure"
          ><template
            v-for="(part, index) in letterParts"
            :key="index"
          ><mark v-if="part.blank">{{ part.text }}</mark><template v-else>{{ part.text }}</template></template></pre>
          <div class="letter__actions">
            <UiButton
              variant="dark"
              @click="copyLetter"
            >
              Copier le modèle
            </UiButton>
            <p
              class="letter__status"
              role="status"
            >
              {{ copyStatus }}
            </p>
          </div>
        </section>

        <section aria-labelledby="envoi">
          <h2 id="envoi">
            Comment l’envoyer
          </h2>
          <p>La loi n’impose pas de forme particulière, mais en cas de litige c’est à vous de prouver que le client l’a reçue, et quand.</p>
          <ul class="cards">
            <li
              v-for="item in sendings"
              :key="item.title"
              class="card"
            >
              <span
                class="card__tag"
                :class="{ 'card__tag--warn': item.tag !== 'Conseillé' }"
              >{{ item.tag }}</span>
              <strong>{{ item.title }}</strong>
              <span>{{ item.text }}</span>
            </li>
          </ul>
        </section>

        <aside class="promo theme-dark">
          <p class="promo__title">
            Recouvra prépare la mise en demeure pour vous
          </p>
          <p>Montants, pénalités et articles de loi calculés à partir de la facture. Vous relisez, vous validez, elle part.</p>
          <UiButton to="/login">
            Essayer gratuitement
          </UiButton>
        </aside>

        <section aria-labelledby="ensuite">
          <h2 id="ensuite">
            Et s’il ne paie toujours pas ?
          </h2>
          <p>Le délai est passé sans paiement ni réponse. Trois options, de la plus simple à la plus formelle :</p>
          <ol class="steps">
            <li
              v-for="item in nextSteps"
              :key="item.title"
            >
              <strong>{{ item.title }}</strong>
              <span>{{ item.text }}</span>
            </li>
          </ol>
          <p class="disclaimer">
            Ce guide donne des repères généraux. Pour un dossier important ou contesté, faites-vous conseiller par un avocat ou un commissaire de justice.
          </p>
        </section>
      </div>
    </div>

    <LandingFaq :items="faq" />

    <PublicRelated :links="related" />

    <PublicCtaBand
      title="La prochaine mise en demeure, Recouvra la rédige."
      text="Vous gardez la main : rien ne part sans votre validation."
      secondary-label="Calculer mes pénalités"
      secondary-to="/outils/calcul-penalites-retard"
    />
  </div>
</template>

<style scoped>
.meta {
  font-size: var(--text-sm);
  color: var(--color-muted-on-dark);
}

.article {
  display: grid;
  gap: var(--space-10);
  padding-block: var(--space-12);
}

.toc__box {
  padding: var(--space-5);
  border: 1px solid var(--color-line);
  border-radius: var(--radius-md);
}

.toc__title {
  font-weight: 700;
  cursor: pointer;
}

.toc__list {
  display: grid;
  gap: var(--space-2);
  margin: var(--space-4) 0 0;
  padding-left: var(--space-5);
}

.toc__list a {
  display: inline-block;
  padding-block: var(--space-1);
  color: var(--color-muted);
}

.prose {
  display: flex;
  flex-direction: column;
  gap: var(--space-12);
  max-width: 760px;
  min-width: 0;
}

.prose section {
  display: flex;
  flex-direction: column;
  gap: var(--space-4);
  scroll-margin-top: var(--space-24);
}

.prose h2 {
  font-size: var(--text-2xl);
  letter-spacing: -0.03em;
}

.summary {
  padding: var(--space-6);
  border-left: 4px solid var(--color-yellow);
  background: var(--color-paper);
}

.prose .summary__title {
  margin-bottom: var(--space-3);
  font-size: var(--text-lg);
}

.summary ul {
  display: grid;
  gap: var(--space-2);
  margin: 0;
  padding-left: var(--space-5);
}

.steps {
  display: grid;
  gap: var(--space-4);
  margin: 0;
  padding-left: var(--space-6);
}

.steps li {
  display: flex;
  flex-direction: column;
  gap: var(--space-1);
}

.steps span {
  color: var(--color-muted);
}

.letter {
  margin: 0;
  padding: var(--space-6);
  overflow-x: auto;
  border: 1px solid var(--color-line-strong);
  border-radius: var(--radius-md);
  background: var(--color-white);
  font-family: inherit;
  font-size: var(--text-sm);
  line-height: 1.7;
  white-space: pre-wrap;
}

.letter mark {
  padding: 0 2px;
  border-radius: 2px;
  background: var(--status-overdue-bg);
  color: var(--color-text);
}

.letter__actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: var(--space-4);
}

.letter__status {
  font-size: var(--text-sm);
  color: var(--color-muted);
}

.cards {
  display: grid;
  gap: var(--space-4);
  margin: 0;
  padding: 0;
  list-style: none;
}

.card {
  display: flex;
  flex-direction: column;
  gap: var(--space-2);
  padding: var(--space-5);
  border: 1px solid var(--color-line);
  border-radius: var(--radius-md);
}

.card span:last-child {
  color: var(--color-muted);
}

.card__tag {
  align-self: flex-start;
  padding: 2px var(--space-2);
  border-radius: var(--radius-sm);
  background: var(--status-paid-bg);
  color: var(--status-paid);
  font-size: var(--text-xs);
  font-weight: 700;
}

.card__tag--warn {
  background: var(--status-overdue-bg);
  color: var(--status-overdue);
}

.promo {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: var(--space-4);
  padding: var(--space-8);
  border-radius: var(--radius-md);
  background: var(--color-ink);
  color: var(--color-text-on-dark);
}

.promo__title {
  font-size: var(--text-xl);
  font-weight: 700;
  color: var(--color-white);
}

.disclaimer {
  font-size: var(--text-sm);
  color: var(--color-muted);
}

@media (min-width: 1024px) {
  .article {
    grid-template-columns: 260px 1fr;
    align-items: start;
  }

  .toc {
    position: sticky;
    top: var(--space-24);
  }

  .cards {
    grid-template-columns: repeat(3, 1fr);
  }
}
</style>
