<script setup>
import { computed } from 'vue'
import { hour, kw } from '@/utils/format'
import PowerChart from './PowerChart.vue'

const props = defineProps({
    night: { type: Object, default: null },
    points: { type: Array, required: true },
    cabinets: { type: Array, required: true },
})

const ms = Date.parse

const level = (t) => {
    const n = props.night
    if (!n || t < ms(n.on) || t >= ms(n.off)) return 0
    return t >= ms(n.dim) && t < ms(n.full) ? n.dim_percent / 100 : 1
}

const title = computed(() =>
    props.night && Date.now() >= ms(props.night.off) ? 'La notte scorsa' : 'Stanotte',
)
const schedule = computed(() => {
    const n = props.night
    if (!n) return ''
    return `Accesa alle ${hour(n.on)} · al ${n.dim_percent}% dalle ${hour(n.dim)} · al 100% dalle ${hour(n.full)} · spenta alle ${hour(n.off)}`
})
const range = computed(() => props.night && { min: ms(props.night.on), max: ms(props.night.off) })
const expected = computed(() => {
    const n = props.night
    if (!n) return []
    const r = props.cabinets.reduce((s, c) => s + c.rated_w, 0)
    const d = (r * n.dim_percent) / 100
    return [
        [n.on, r],
        [n.dim, r],
        [n.dim, d],
        [n.full, d],
        [n.full, r],
        [n.off, r],
    ].map(([t, w]) => ({ t, w }))
})
const farthest = computed(() => {
    const now = level(Date.now())
    if (!now) return []
    return props.cabinets
        .map((c) => ({ ...c, diff: c.power_w - c.rated_w * now }))
        .sort((a, b) => Math.abs(b.diff) - Math.abs(a.diff))
        .slice(0, 2)
})
const signed = (w) => `${w < 0 ? '−' : '+'}${kw(Math.abs(w))}`
</script>

<template>
    <section class="p-5">
        <h2 class="font-semibold">{{ title }}</h2>
        <p class="text-sm text-(--p-text-muted-color)">
            Potenza dell'impianto, kW · linea: misurata · tratteggio: attesa
        </p>
        <p class="text-sm text-(--p-text-muted-color)">{{ schedule }}</p>
        <PowerChart
            :measured="points"
            :expected="expected"
            :range="range"
            :step-hours="2"
            :gap-minutes="10"
            class="mt-3 h-36"
        />
        <p v-if="farthest.length" class="mt-3 text-sm">
            Più lontani dall'attesa adesso:
            <template v-for="(c, i) in farthest" :key="c.id">
                {{ i ? ' · ' : '' }}<span class="font-mono">{{ c.code }}</span> {{ c.name }}
                <span class="font-mono">{{ signed(c.diff) }}</span> kW
            </template>
        </p>
    </section>
</template>
