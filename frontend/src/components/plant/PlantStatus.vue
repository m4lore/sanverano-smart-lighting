<script setup>
import { computed } from 'vue'
import '@/assets/styles/status.css'

const props = defineProps({
    updatedAt: { type: Date, default: null },
    failed: { type: Boolean, default: false },
})

const time = computed(() => props.updatedAt?.toLocaleTimeString('it-IT'))
const label = computed(() => {
    if (!props.failed) return 'Aggiornato alle'
    return time.value ? 'API non raggiungibile: dati fermi alle' : 'API non raggiungibile'
})
</script>

<template>
    <p
        v-if="time || failed"
        :role="failed ? 'alert' : null"
        class="flex h-10 items-center gap-2 rounded-full border border-(--band-border) px-3.5 text-sm"
    >
        <span
            class="size-2 rounded-full"
            :class="failed ? 'bg-(--status-offline)' : 'bg-(--p-traffic-yellow)'"
        />
        {{ label }}
        <span v-if="time" class="font-mono">{{ time }}</span>
    </p>
</template>
