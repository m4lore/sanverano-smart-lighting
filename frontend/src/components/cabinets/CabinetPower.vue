<script setup>
import { onBeforeUnmount, onMounted, useTemplateRef, watch } from 'vue'
import {
    Chart,
    Filler,
    LineController,
    LineElement,
    LinearScale,
    PointElement,
    Tooltip,
} from 'chart.js'
import { kw } from '@/utils/format'

Chart.register(Filler, LineController, LineElement, LinearScale, PointElement, Tooltip)

const props = defineProps({ points: { type: Array, required: true } })
const el = useTemplateRef('el')
let chart

const HOUR = 60 * 60 * 1000

const hour = (ms) =>
    new Date(ms).toLocaleTimeString('it-IT', { hour: '2-digit', minute: '2-digit' })

function draw() {
    chart.data.datasets[0].data = props.points.map((p) => ({ x: Date.parse(p.t), y: p.w }))
    chart.update('none')
}

onMounted(() => {
    const css = getComputedStyle(el.value)
    const v = (name) => css.getPropertyValue(name).trim()
    const ticks = { color: v('--p-text-muted-color'), font: { family: v('--font-mono') } }
    chart = new Chart(el.value, {
        type: 'line',
        data: {
            datasets: [
                {
                    data: [],
                    borderColor: v('--p-text-color'),
                    borderWidth: 1.5,
                    backgroundColor: v('--p-content-hover-background'),
                    fill: true,
                    pointRadius: 0,
                },
            ],
        },
        options: {
            animation: false,
            maintainAspectRatio: false,
            interaction: { mode: 'nearest', axis: 'x', intersect: false },
            scales: {
                x: {
                    type: 'linear',
                    bounds: 'data',
                    grid: { display: false },
                    ticks: { ...ticks, callback: hour },
                    afterBuildTicks: (axis) => {
                        axis.ticks = []
                        for (let t = Math.ceil(axis.min / HOUR) * HOUR; t <= axis.max; t += HOUR)
                            axis.ticks.push({ value: t })
                    },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: v('--p-content-border-color') },
                    ticks: { ...ticks, callback: kw },
                },
            },
            plugins: {
                tooltip: {
                    displayColors: false,
                    titleFont: ticks.font,
                    bodyFont: ticks.font,
                    callbacks: {
                        title: ([i]) => hour(i.parsed.x),
                        label: (i) => `${kw(i.parsed.y)} kW`,
                    },
                },
            },
        },
    })
    draw()
})

watch(() => props.points, draw)
onBeforeUnmount(() => chart?.destroy())
</script>

<template>
    <section>
        <h4 class="text-sm text-(--p-text-muted-color)">Potenza nelle ultime 6 ore, kW</h4>
        <div class="relative mt-2 h-48"><canvas ref="el" /></div>
    </section>
</template>
