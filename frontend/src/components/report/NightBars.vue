<script setup>
import { computed } from 'vue'
import { day, percent } from '@/utils/format'

const props = defineProps({
    nights: { type: Array, required: true },
    tolerance: { type: Number, required: true },
})

const bars = computed(() => {
    const max = Math.max(props.tolerance, ...props.nights.map((n) => Math.abs(n.deviation)))
    return props.nights.map((n) => ({
        ...n,
        out: Math.abs(n.deviation) > props.tolerance,
        style: {
            height: `${(Math.abs(n.deviation) / max) * 50}%`,
            [n.deviation < 0 ? 'top' : 'bottom']: '50%',
        },
    }))
})
</script>

<template>
    <div class="relative flex gap-px">
        <span class="absolute inset-x-0 top-1/2 border-t border-current opacity-20" />
        <span
            v-for="b in bars"
            :key="b.date"
            :title="`${day(b.date)} · ${percent(b.deviation)}`"
            class="relative flex-1"
        >
            <span
                class="absolute inset-x-0 bg-current"
                :class="{ 'opacity-30': !b.out }"
                :style="b.style"
            />
        </span>
    </div>
</template>
