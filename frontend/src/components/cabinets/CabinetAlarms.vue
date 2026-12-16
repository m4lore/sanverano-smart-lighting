<script setup>
import { computed } from 'vue'
import { alarmLabel, since } from '@/utils/format'
import '@/assets/styles/status.css'

const props = defineProps({
    alarms: { type: Array, required: true },
    points: { type: Array, required: true },
})
const pointId = defineModel({ type: Number, default: null })

const rows = computed(() =>
    props.alarms.map((a) => ({
        ...a,
        point: props.points.find((p) => p.id === a.point_id),
        label: alarmLabel(a.code),
        detail: `${a.raw_code} · ${since(a.started_at)}`,
    })),
)
const title = computed(() =>
    props.alarms.length === 1 ? '1 allarme attivo' : `${props.alarms.length} allarmi attivi`,
)
</script>

<template>
    <section v-if="alarms.length" class="cabinet-alarms">
        <h4 class="flex items-center gap-2 font-semibold">
            <i class="pi pi-exclamation-triangle" />
            {{ title }}
        </h4>
        <ul class="mt-2 flex flex-col gap-1">
            <li v-for="a in rows" :key="a.id">
                <button
                    v-if="a.point"
                    type="button"
                    class="cabinet-alarm"
                    :class="{ current: a.point.id === pointId }"
                    @click="pointId = a.point.id"
                >
                    <span class="font-mono">{{ a.point.code }}</span>
                    <span>{{ a.label }}</span>
                    <span class="col-span-2 text-sm opacity-75">{{ a.detail }}</span>
                </button>
                <div v-else class="cabinet-alarm">
                    <span>Quadro</span>
                    <span>{{ a.label }}</span>
                    <span class="col-span-2 text-sm opacity-75">{{ a.detail }}</span>
                </div>
            </li>
        </ul>
    </section>
</template>
