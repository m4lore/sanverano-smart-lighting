<script setup>
import { usePlantStore } from '@/stores/plant'
import { usePolling } from '@/composables/usePolling'
import PageFrame from '@/components/layout/PageFrame.vue'

const plant = usePlantStore()
usePolling(plant.load)
</script>

<template>
    <PageFrame
        title="Benvenuto"
        description="Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua."
        :kpis="plant.kpis"
        :updated-at="plant.updatedAt"
        :failed="plant.failed"
    >
        <section
            class="rounded-xl border border-(--p-content-border-color) bg-(--p-content-background) p-6"
        >
            <p class="max-w-prose text-(--p-text-muted-color)">
                Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor
                incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam.
            </p>
        </section>
    </PageFrame>
</template>
