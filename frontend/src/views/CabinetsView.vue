<script setup>
import { computed, onMounted, ref } from 'vue'
import { usePlantStore } from '@/stores/plant'
import { usePolling } from '@/composables/usePolling'
import PlantStatus from '@/components/plant/PlantStatus.vue'
import CabinetList from '@/components/cabinets/CabinetList.vue'
import CabinetPanel from '@/components/cabinets/CabinetPanel.vue'

const plant = usePlantStore()
const selectedId = ref(null)
const cabinet = computed(() => plant.cabinets.find((c) => c.id === selectedId.value))
const points = computed(() => plant.points.filter((p) => p.cabinet_id === selectedId.value))

usePolling(plant.load)
onMounted(plant.loadPoints)
</script>

<template>
    <main class="flex flex-col gap-3 px-6 pt-4">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold">Quadri</h2>
            <PlantStatus :updated-at="plant.updatedAt" :failed="plant.failed" />
        </div>
        <div
            class="grid min-h-0 flex-1 gap-4"
            :class="cabinet ? 'grid-cols-[13fr_7fr]' : 'grid-cols-1'"
        >
            <CabinetList
                v-model="selectedId"
                :cabinets="plant.cabinets"
                class="rounded-xl border border-(--p-content-border-color) bg-(--p-content-background)"
            />
            <CabinetPanel
                v-if="cabinet"
                :cabinet="cabinet"
                :points="points"
                @close="selectedId = null"
            />
        </div>
    </main>
</template>
