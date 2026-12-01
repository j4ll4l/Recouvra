<script setup lang="ts">
import type { NuxtError } from '#app'

const props = defineProps<{ error: NuxtError }>()

const notFound = computed(() => props.error.statusCode === 404)
useSeoMeta({
  title: () => (notFound.value ? 'Page introuvable | Recouvra' : 'Erreur | Recouvra'),
  robots: 'noindex',
})

// Vide l'erreur puis ramène à l'accueil
const goHome = () => clearError({ redirect: '/' })
</script>

<template>
  <NuxtLayout>
    <section
      class="section"
      aria-labelledby="h1"
    >
      <div class="container error">
        <span class="eyebrow">Erreur {{ error.statusCode }}</span>
        <h1
          id="h1"
          class="h2"
        >
          {{ notFound ? 'Cette page n’existe pas.' : 'Un problème est survenu.' }}
        </h1>
        <p class="lead">
          {{ notFound
            ? 'Le lien est peut-être ancien, ou l’adresse contient une faute de frappe.'
            : 'Réessayez dans un instant. Si le problème continue, écrivez-nous à contact@recouvra.fr.' }}
        </p>
        <div class="error__actions">
          <UiButton @click="goHome">
            Retour à l’accueil
          </UiButton>
          <UiButton
            to="/outils/calcul-penalites-retard"
            variant="outline"
          >
            Calculer mes pénalités
          </UiButton>
        </div>
      </div>
    </section>
  </NuxtLayout>
</template>

<style scoped>
.error {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: var(--space-5);
  padding-block: var(--space-16);
}

.error__actions {
  display: flex;
  flex-wrap: wrap;
  gap: var(--space-4);
}
</style>
