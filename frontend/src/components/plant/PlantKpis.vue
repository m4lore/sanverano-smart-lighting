<script setup>
import { computed } from 'vue'
import { kw } from '@/utils/format'
import '@/assets/styles/status.css'

const props = defineProps({ kpis: { type: Object, required: true } })

const n = (v) => v.toLocaleString('it-IT', { useGrouping: 'always' })
const items = computed(() => [
    { label: 'Punti online', value: n(props.kpis.online) },
    { label: 'Punti offline', value: n(props.kpis.offline) },
    { label: 'Potenza istantanea', value: `${kw(props.kpis.powerW)} kW` },
    { label: 'Allarmi attivi', value: n(props.kpis.alarms), alert: props.kpis.alarms > 0 },
])
</script>

<template>
    <dl class="flex flex-wrap gap-x-10 gap-y-4">
        <div v-for="k in items" :key="k.label">
            <dt class="text-sm text-(--band-muted)">{{ k.label }}</dt>
            <dd class="font-mono text-3xl" :class="{ 'text-(--status-alarm)': k.alert }">
                {{ k.value }}
            </dd>
        </div>
    </dl>
</template>
