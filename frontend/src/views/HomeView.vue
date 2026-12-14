<script setup>
import { usePlantStore } from '@/stores/plant'
import { usePolling } from '@/composables/usePolling'
import PlantKpis from '@/components/plant/PlantKpis.vue'
import PlantStatus from '@/components/plant/PlantStatus.vue'

const plant = usePlantStore()
usePolling(plant.load)
</script>

<template>
    <main class="mx-auto flex w-full max-w-5xl flex-col gap-8 px-6 pt-12">
        <section>
            <h2 class="text-3xl font-semibold">Benvenuto</h2>
            <p class="mt-2 text-(--p-text-muted-color)">
                Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor
                incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam.
            </p>
        </section>
        <section class="flex flex-col gap-3">
            <PlantStatus :updated-at="plant.updatedAt" :failed="plant.failed" class="self-end" />
            <PlantKpis :kpis="plant.kpis" />
        </section>
    </main>
</template>
