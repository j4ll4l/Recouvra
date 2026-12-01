<script setup lang="ts">
export interface RelatedLink {
  kind: string
  title: string
  text: string
  to: string
}

defineProps<{ links: RelatedLink[] }>()
</script>

<template>
  <section
    class="section section--paper"
    aria-labelledby="lire-aussi"
  >
    <div class="container">
      <h2
        id="lire-aussi"
        class="h2"
      >
        À lire aussi
      </h2>
      <ul class="related">
        <li
          v-for="link in links"
          :key="link.to"
        >
          <NuxtLink
            :to="link.to"
            class="related__card"
          >
            <span class="related__kind">{{ link.kind }}</span>
            <span class="related__title">{{ link.title }}</span>
            <span>{{ link.text }}</span>
          </NuxtLink>
        </li>
      </ul>
    </div>
  </section>
</template>

<style scoped>
.related {
  display: grid;
  gap: var(--space-5);
  margin: var(--space-8) 0 0;
  padding: 0;
  list-style: none;
}

.related__card {
  display: flex;
  flex-direction: column;
  gap: var(--space-3);
  height: 100%;
  padding: var(--space-6);
  border: 1px solid var(--color-line);
  border-radius: var(--radius-md);
  background: var(--color-white);
  color: var(--color-muted);
  text-decoration: none;
}

.related__card:hover {
  border-color: var(--color-ink);
}

.related__kind {
  font-size: var(--text-xs);
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.related__title {
  font-size: var(--text-lg);
  font-weight: 700;
  color: var(--color-text);
}

@media (min-width: 1024px) {
  .related {
    grid-template-columns: repeat(3, 1fr);
  }
}
</style>
