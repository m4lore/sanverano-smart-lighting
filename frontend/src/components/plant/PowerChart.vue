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
import { hour, kw } from '@/utils/format'

Chart.register(Filler, LineController, LineElement, LinearScale, PointElement, Tooltip)

const props = defineProps({
    measured: { type: Array, required: true },
    expected: { type: Array, default: () => [] },
    range: { type: Object, default: null },
    stepHours: { type: Number, default: 1 },
    gapMinutes: { type: Number, default: null },
})
const el = useTemplateRef('el')
let chart

const MINUTE = 60 * 1000
const HOUR = 60 * MINUTE
const xy = (p) => ({ x: Date.parse(p.t), y: p.w })

function draw() {
    chart.options.scales.x.min = props.range?.min
    chart.options.scales.x.max = props.range?.max
    chart.data.datasets[0].data = props.measured.map(xy)
    chart.data.datasets[1].data = props.expected.map(xy)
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
                    spanGaps: props.gapMinutes && props.gapMinutes * MINUTE,
                },
                {
                    data: [],
                    borderColor: v('--p-text-muted-color'),
                    borderWidth: 1.5,
                    borderDash: [5, 4],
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
                    ticks: { ...ticks, maxRotation: 0, callback: hour },
                    afterBuildTicks: (axis) => {
                        const step = props.stepHours * HOUR
                        axis.ticks = []
                        for (let t = Math.ceil(axis.min / HOUR) * HOUR; t <= axis.max; t += step)
                            axis.ticks.push({ value: t })
                    },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: v('--p-content-border-color') },
                    ticks: {
                        ...ticks,
                        callback: (w) =>
                            (w / 1000).toLocaleString('it-IT', { maximumFractionDigits: 1 }),
                    },
                },
            },
            plugins: {
                tooltip: {
                    displayColors: false,
                    titleFont: ticks.font,
                    bodyFont: ticks.font,
                    callbacks: {
                        title: ([i]) => hour(i.parsed.x),
                        label: (i) => {
                            const name = i.datasetIndex ? 'attesa ' : 'misurata '
                            return `${props.expected.length ? name : ''}${kw(i.parsed.y)} kW`
                        },
                    },
                },
            },
        },
    })
    draw()
})

watch(() => [props.measured, props.expected, props.range], draw)
onBeforeUnmount(() => chart?.destroy())
</script>

<template>
    <div class="relative"><canvas ref="el" /></div>
</template>
