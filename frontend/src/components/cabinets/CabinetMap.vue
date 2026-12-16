<script setup>
import { onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from 'vue'
import L from 'leaflet'
import 'leaflet/dist/leaflet.css'
import '@/assets/styles/map.css'
import AutoComplete from 'primevue/autocomplete'

const props = defineProps({ points: { type: Array, required: true } })
const selected = defineModel('selected', { type: Number, default: null })
const el = useTemplateRef('el')
const query = ref('')
const matches = ref([])
const markers = new Map()
let map
let layer

const search = (e) =>
    (matches.value = props.points.filter((p) => p.code.includes(e.query.toUpperCase())))

function overview() {
    const b = layer.getBounds()
    if (b.isValid()) map.setView(b.getCenter(), 17)
}

function draw() {
    query.value = ''
    selected.value = null
    layer.clearLayers()
    markers.clear()
    props.points.forEach((p) =>
        markers.set(
            p.id,
            L.circleMarker([p.lat, p.lng], { radius: 5, className: 'lamp' })
                .bindTooltip(
                    `<b>${p.code}</b><span>${p.rated_power_w} W ${p.lamp_type}, fase L${p.line}</span>`,
                    { className: 'lamp-tip', direction: 'top', offset: [0, -8] },
                )
                .on('click', () => (query.value = p))
                .addTo(layer),
        ),
    )
    overview()
}

onMounted(() => {
    map = L.map(el.value, {
        zoomControl: false,
        scrollWheelZoom: false,
        doubleClickZoom: false,
        touchZoom: false,
        boxZoom: false,
        keyboard: false,
    }).setView([45.4102, 9.1284], 14)
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap',
    }).addTo(map)
    layer = L.featureGroup().addTo(map)
    draw()
})

watch(() => props.points, draw)
watch(query, (q) => (selected.value = q?.id ?? null))
watch(selected, (id, old) => {
    const p = props.points.find((p) => p.id === id)
    if (p && query.value?.id !== id) query.value = p
    markers.get(old)?.setRadius(5).closeTooltip().getElement().classList.remove('found')
    const m = markers.get(id)
    if (m) {
        map.setView(m.getLatLng(), 18)
        m.setRadius(8).bringToFront().openTooltip().getElement().classList.add('found')
    } else {
        overview()
    }
})
onBeforeUnmount(() => map?.remove())
</script>

<template>
    <div class="flex flex-col gap-3">
        <AutoComplete
            v-model="query"
            :suggestions="matches"
            option-label="code"
            placeholder="Cerca un palo, es. PL-000951 o 951"
            fluid
            @complete="search"
        />
        <div ref="el" class="isolate h-56 rounded-lg" />
    </div>
</template>
