<script setup>
import { onMounted } from 'vue'
import { usePlantStore } from '@/stores/plant'
import { useCommandStore } from '@/stores/commands'
import { useNightStore } from '@/stores/night'
import { usePolling } from '@/composables/usePolling'
import PageFrame from '@/components/layout/PageFrame.vue'
import PlantAlarms from '@/components/plant/PlantAlarms.vue'
import PlantNight from '@/components/plant/PlantNight.vue'
import CommandList from '@/components/commands/CommandList.vue'

const plant = usePlantStore()
const commands = useCommandStore()
const night = useNightStore()

usePolling(plant.load)
usePolling(commands.loadRecent)
usePolling(night.load)
onMounted(plant.loadPoints)
</script>

<template>
    <PageFrame
        title="Home"
        description="Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua."
        :kpis="plant.kpis"
        :updated-at="plant.updatedAt"
        :failed="plant.failed"
    >
        <div class="grid grid-cols-1 items-start gap-4 pb-24 lg:grid-cols-[13fr_7fr]">
            <div class="flex flex-col gap-4">
                <PlantAlarms
                    :cabinets="plant.cabinets"
                    :points="plant.points"
                    class="rounded-xl border border-(--p-content-border-color) bg-(--p-content-background)"
                />
                <PlantNight
                    :night="night.night"
                    :points="night.points"
                    :cabinets="plant.cabinets"
                    class="rounded-xl border border-(--p-content-border-color) bg-(--p-content-background)"
                />
            </div>
            <CommandList
                :commands="commands.recent"
                class="rounded-xl border border-(--p-content-border-color) bg-(--p-content-background)"
            />
        </div>
    </PageFrame>
</template>
