<script setup>
import { computed } from 'vue'
import { kw } from '@/utils/format'

const props = defineProps({ kpis: { type: Object, required: true } })

const n = (v) => v.toLocaleString('it-IT', { useGrouping: 'always' })
const cards = computed(() => [
    { label: 'Punti online', value: n(props.kpis.online), icon: 'pi pi-check-circle' },
    { label: 'Punti offline', value: n(props.kpis.offline), icon: 'pi pi-times-circle' },
    { label: 'Potenza istantanea', value: `${kw(props.kpis.powerW)} kW`, icon: 'pi pi-bolt' },
    { label: 'Allarmi attivi', value: n(props.kpis.alarms), icon: 'pi pi-exclamation-triangle' },
])
</script>

<template>
    <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div
            v-for="c in cards"
            :key="c.label"
            class="rounded-xl border border-(--p-content-border-color) bg-(--p-content-background) p-5"
        >
            <dt class="flex items-center gap-2 text-sm text-(--p-text-muted-color)">
                <i :class="c.icon" />{{ c.label }}
            </dt>
            <dd class="mt-2 font-mono text-4xl">{{ c.value }}</dd>
        </div>
    </dl>
</template>
