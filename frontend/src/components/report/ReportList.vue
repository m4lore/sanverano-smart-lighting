<script setup>
import { computed } from 'vue'
import DataTable from 'primevue/datatable'
import Column from 'primevue/column'
import NightBars from './NightBars.vue'
import { count, day, deviationLabel, percent } from '@/utils/format'

const props = defineProps({
    cabinets: { type: Array, required: true },
    tolerance: { type: Number, required: true },
})
const selectedId = defineModel({ type: Number, default: null })

const rows = computed(() =>
    props.cabinets.map((c) => ({
        ...c,
        label: deviationLabel(c),
        resets: c.counter_resets.map((t) => `contatore azzerato il ${day(t)}`).join(' · '),
    })),
)
const right = { columnHeaderContent: { class: 'justify-end' } }
const outCount = computed(() => props.cabinets.filter((c) => c.out).length)
const selected = computed({
    get: () => rows.value.find((c) => c.cabinet_id === selectedId.value) ?? null,
    set: (c) => (selectedId.value = c?.cabinet_id ?? null),
})
</script>

<template>
    <section class="flex min-h-0 flex-col">
        <div class="px-4 pt-4 pb-2">
            <h2 class="font-semibold">
                {{ outCount }} quadri su {{ cabinets.length }} fuori tolleranza
            </h2>
            <p class="text-sm text-(--p-text-muted-color)">
                Lotto C, {{ cabinets[0]?.nights.length }} notti · in cima i fuori tolleranza, poi
                gli altri per scarto · ogni barretta è una notte, piena se lo scarto supera ±{{
                    tolerance
                }}%, in su sopra l'atteso, in giù sotto
            </p>
        </div>
        <DataTable
            v-model:selection="selected"
            :value="rows"
            data-key="cabinet_id"
            selection-mode="single"
            row-hover
            scrollable
            scroll-height="flex"
            size="small"
            class="min-h-0 p-2"
            :pt="{ tableContainer: { class: 'pb-20' } }"
        >
            <Column field="code" header="Quadro" body-class="font-mono" />
            <Column
                field="name"
                header="Nome"
                header-class="max-md:hidden"
                body-class="max-md:hidden"
            />
            <Column
                header="Misurata, kWh"
                header-class="max-md:hidden"
                body-class="font-mono text-right max-md:hidden"
                :pt="right"
            >
                <template #body="{ data }">{{ count(data.measured_kwh) }}</template>
            </Column>
            <Column
                header="Attesa, kWh"
                header-class="max-md:hidden"
                body-class="font-mono text-right max-md:hidden"
                :pt="right"
            >
                <template #body="{ data }">{{ count(data.expected_kwh) }}</template>
            </Column>
            <Column
                header="Scarto"
                header-class="max-md:hidden"
                body-class="font-mono text-right max-md:hidden"
                :pt="right"
            >
                <template #body="{ data }">
                    <span :class="{ 'font-semibold': data.out }">{{
                        percent(data.deviation)
                    }}</span>
                </template>
            </Column>
            <Column header="Notte per notte" class="w-1/5">
                <template #body="{ data }">
                    <NightBars :nights="data.nights" :tolerance="tolerance" class="h-8" />
                </template>
            </Column>
            <Column header="Classe" body-class="lg:whitespace-nowrap">
                <template #body="{ data }">
                    <p v-if="data.label" class="font-semibold">{{ data.label }}</p>
                    <p v-else class="text-(--p-text-muted-color)">nella norma</p>
                    <p v-if="data.resets" class="text-sm text-(--p-text-muted-color)">
                        {{ data.resets }}
                    </p>
                </template>
            </Column>
        </DataTable>
    </section>
</template>
