<script setup>
import { computed } from 'vue'
import DataTable from 'primevue/datatable'
import Column from 'primevue/column'
import CabinetStatus from './CabinetStatus.vue'
import { kw } from '@/utils/format'

const props = defineProps({ cabinets: { type: Array, required: true } })
const selectedId = defineModel({ type: Number, default: null })

const selected = computed({
    get: () => props.cabinets.find((c) => c.id === selectedId.value) ?? null,
    set: (c) => (selectedId.value = c?.id ?? null),
})
</script>

<template>
    <DataTable
        v-model:selection="selected"
        :value="cabinets"
        data-key="id"
        selection-mode="single"
        row-hover
        scrollable
        scroll-height="flex"
        size="small"
        class="min-h-0 p-2"
        :pt="{ tableContainer: { class: 'pb-20' } }"
    >
        <Column field="code" header="Quadro" body-class="font-mono" />
        <Column header="Stato">
            <template #body="{ data }"><CabinetStatus :cabinet="data" /></template>
        </Column>
        <Column field="name" header="Nome" />
        <Column
            field="lot"
            header="Lotto"
            header-class="max-md:hidden"
            body-class="max-md:hidden"
        />
        <Column
            field="points"
            header="Punti"
            header-class="max-md:hidden"
            body-class="font-mono max-md:hidden"
        />
        <Column
            field="online"
            header="Online"
            header-class="max-md:hidden"
            body-class="font-mono max-md:hidden"
        />
        <Column
            field="offline"
            header="Offline"
            header-class="max-md:hidden"
            body-class="font-mono max-md:hidden"
        />
        <Column field="power_w" header="Potenza (kW)" body-class="font-mono">
            <template #body="{ data }">{{ kw(data.power_w) }}</template>
        </Column>
        <Column
            field="alarms"
            header="Allarmi"
            header-class="max-md:hidden"
            body-class="font-mono max-md:hidden"
        />
    </DataTable>
</template>
