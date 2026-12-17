<script setup>
import { computed, onMounted, ref } from 'vue'
import { usePlantStore } from '@/stores/plant'
import { useReportStore } from '@/stores/report'
import { usePolling } from '@/composables/usePolling'
import PageFrame from '@/components/layout/PageFrame.vue'
import ReportList from '@/components/report/ReportList.vue'
import ReportPanel from '@/components/report/ReportPanel.vue'

const plant = usePlantStore()
const report = useReportStore()
const selectedId = ref(null)
const cabinet = computed(() => report.cabinets.find((c) => c.cabinet_id === selectedId.value))

usePolling(plant.load)
onMounted(report.load)
</script>

<template>
    <PageFrame
        title="Report 30 giorni"
        description="Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua."
        :kpis="plant.kpis"
        :updated-at="plant.updatedAt"
        :failed="plant.failed"
    >
        <div
            v-if="report.tolerance"
            class="grid min-h-0 flex-1 grid-cols-1 gap-4"
            :class="{ 'lg:grid-cols-[13fr_7fr]': cabinet }"
        >
            <ReportList
                v-model="selectedId"
                :cabinets="report.cabinets"
                :tolerance="report.tolerance"
                class="rounded-xl border border-(--p-content-border-color) bg-(--p-content-background)"
                :class="{ 'max-lg:hidden': cabinet }"
            />
            <ReportPanel
                v-if="cabinet"
                :cabinet="cabinet"
                :tolerance="report.tolerance"
                @close="selectedId = null"
            />
        </div>
    </PageFrame>
</template>
