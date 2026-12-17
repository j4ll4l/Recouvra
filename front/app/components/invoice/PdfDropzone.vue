<script setup lang="ts">
import { violationsByField } from '#shared/utils/violations'

const MAX_BYTES = 5 * 1024 * 1024

/**
 * Avec invoiceId : envoie le PDF tout de suite (fiche facture).
 * Sans invoiceId : garde seulement le fichier choisi (formulaire de création, la facture n'existe pas encore).
 */
const props = defineProps<{ invoiceId?: number }>()
const emit = defineEmits<{ uploaded: [], selected: [file: File] }>()

const invoices = useInvoices()
const input = ref<HTMLInputElement | null>(null)
const dragging = ref(false)
const sending = ref(false)
const error = ref('')
const success = ref('')

/** Contrôles rapides dans le navigateur ; l'API vérifie le vrai contenu du fichier */
function checkFile(file: File): string {
  if (file.type !== 'application/pdf') return 'Le fichier doit être un PDF.'
  if (file.size > MAX_BYTES) return 'Le PDF ne doit pas dépasser 5 Mo.'
  return ''
}

async function send(file: File | undefined) {
  error.value = ''
  success.value = ''
  if (!file) return

  error.value = checkFile(file)
  if (error.value) return

  if (props.invoiceId === undefined) {
    success.value = `« ${file.name} » sera joint à l’enregistrement de la facture.`
    emit('selected', file)
    return
  }

  sending.value = true
  try {
    await invoices.uploadPdf(props.invoiceId, file)
    success.value = `« ${file.name} » est joint à la facture.`
    emit('uploaded')
  }
  catch (e) {
    error.value = violationsByField(e)?.file ?? 'L’envoi a échoué. Réessayez dans un instant.'
  }
  finally {
    sending.value = false
    if (input.value) input.value.value = '' // permet de renvoyer le même fichier
  }
}

function onDrop(event: DragEvent) {
  dragging.value = false
  send(event.dataTransfer?.files[0])
}

function onChange(event: Event) {
  send((event.target as HTMLInputElement).files?.[0])
}
</script>

<template>
  <div class="dropzone-wrap">
    <div
      :class="['dropzone', { 'dropzone--active': dragging }]"
      @dragover.prevent="dragging = true"
      @dragleave="dragging = false"
      @drop.prevent="onDrop"
    >
      <p>Glissez le PDF ici, ou</p>
      <UiButton
        variant="outline"
        :loading="sending"
        @click="input?.click()"
      >
        Choisir un fichier
      </UiButton>
      <p class="dropzone__hint">
        PDF uniquement, 5 Mo maximum
      </p>
      <input
        ref="input"
        type="file"
        accept="application/pdf"
        class="visually-hidden"
        tabindex="-1"
        aria-hidden="true"
        @change="onChange"
      >
    </div>

    <UiAlert
      v-if="error"
      tone="error"
    >
      {{ error }}
    </UiAlert>
    <UiAlert
      v-if="success"
      tone="success"
    >
      {{ success }}
    </UiAlert>
  </div>
</template>

<style scoped>
.dropzone-wrap {
  display: flex;
  flex-direction: column;
  gap: var(--space-3);
}

.dropzone {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: var(--space-2);
  padding: var(--space-5);
  border: 2px dashed var(--color-line);
  border-radius: var(--radius-sm);
  text-align: center;
}

.dropzone--active {
  border-color: var(--color-primary);
}

.dropzone__hint {
  font-size: var(--text-sm);
  color: var(--color-muted);
}

.visually-hidden {
  position: absolute;
  width: 1px;
  height: 1px;
  overflow: hidden;
  clip: rect(0 0 0 0);
}
</style>
