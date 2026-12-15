<script setup>
import { computed, onMounted, ref } from 'vue'
import { usePlantStore } from '@/stores/plant'
import { usePolling } from '@/composables/usePolling'
import PageFrame from '@/components/layout/PageFrame.vue'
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
    <PageFrame
        title="Quadri"
        description="Lorem ipsum dolor sit amet, consectetur adipiscing elit."
        :kpis="plant.kpis"
        :updated-at="plant.updatedAt"
        :failed="plant.failed"
    >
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
    </PageFrame>
</template>
