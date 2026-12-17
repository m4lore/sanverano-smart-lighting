<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { usePlantStore } from '@/stores/plant'
import { useCommandStore } from '@/stores/commands'
import { usePowerStore } from '@/stores/power'
import { usePolling } from '@/composables/usePolling'
import PageFrame from '@/components/layout/PageFrame.vue'
import CabinetList from '@/components/cabinets/CabinetList.vue'
import CabinetPanel from '@/components/cabinets/CabinetPanel.vue'

const plant = usePlantStore()
const commands = useCommandStore()
const power = usePowerStore()
const selectedId = ref(null)
const pointId = ref(null)
const cabinet = computed(() => plant.cabinets.find((c) => c.id === selectedId.value))
const points = computed(() => plant.points.filter((p) => p.cabinet_id === selectedId.value))
const point = computed(() => points.value.find((p) => p.id === pointId.value))

const target = computed(() => {
    const c = cabinet.value
    if (c?.lot === 'C') return { id: c.device_id, label: 'Quadro', code: c.code }
    if (point.value) return { id: point.value.device_id, label: 'Lampione', code: point.value.code }
    return null
})
const targetId = computed(() => target.value?.id ?? null)

const control = computed(() =>
    commands.device?.id === targetId.value
        ? {
              label: target.value.label,
              code: target.value.code,
              device: commands.device,
              shown: commands.shown,
              pending: commands.pending,
              error: commands.error,
          }
        : null,
)

watch(selectedId, () => (pointId.value = null))
watch(targetId, commands.load, { immediate: true })
watch(selectedId, power.load)

usePolling(plant.load)
usePolling(() => commands.load(targetId.value))
usePolling(() => power.load(selectedId.value))
onMounted(plant.loadPoints)
</script>

<template>
    <PageFrame
        title="Quadri"
        description="Lo stato dei quadri in tempo reale. Apri un quadro per vederne allarmi, mappa, comandi e potenza."
        :kpis="plant.kpis"
        :updated-at="plant.updatedAt"
        :failed="plant.failed"
    >
        <div
            class="grid min-h-0 flex-1 grid-cols-1 gap-4"
            :class="{ 'lg:grid-cols-[13fr_7fr]': cabinet }"
        >
            <CabinetList
                v-model="selectedId"
                :cabinets="plant.cabinets"
                class="rounded-xl border border-(--p-content-border-color) bg-(--p-content-background)"
                :class="{ 'max-lg:hidden': cabinet }"
            />
            <CabinetPanel
                v-if="cabinet"
                v-model:point-id="pointId"
                :cabinet="cabinet"
                :points="points"
                :power="power.points"
                :control="control"
                @send="commands.send"
                @close="selectedId = null"
            />
        </div>
    </PageFrame>
</template>
