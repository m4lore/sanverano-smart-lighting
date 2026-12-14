<script setup>
import { computed } from 'vue'
import Message from 'primevue/message'

const props = defineProps({
    updatedAt: { type: Date, default: null },
    failed: { type: Boolean, default: false },
})

const text = computed(() => {
    const t = props.updatedAt?.toLocaleTimeString('it-IT')
    if (!props.failed) return t && `Aggiornato alle ${t}`
    return t ? `API non raggiungibile: dati fermi alle ${t}` : 'API non raggiungibile'
})
</script>

<template>
    <Message v-if="failed" severity="error" variant="simple" size="small">{{ text }}</Message>
    <span v-else class="text-sm text-(--p-text-muted-color)">{{ text }}</span>
</template>
