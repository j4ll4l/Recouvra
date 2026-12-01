<script setup lang="ts">
const props = defineProps<{ title: string }>()

// Page vide tant que le texte n'est pas validé : pas d'indexation
useSeoMeta({ title: `${props.title} | Recouvra`, robots: 'noindex' })
</script>

<template>
  <section
    class="section"
    aria-labelledby="h1"
  >
    <div class="container legal">
      <h1
        id="h1"
        class="h2"
      >
        {{ title }}
      </h1>
      <p class="lead">
        Cette page est en cours de rédaction. Pour toute question, écrivez-nous à
        <a href="mailto:contact@recouvra.fr">contact@recouvra.fr</a>.
      </p>
    </div>
  </section>
</template>

<style scoped>
.legal {
  display: flex;
  flex-direction: column;
  gap: var(--space-5);
  max-width: 760px;
}
</style>
