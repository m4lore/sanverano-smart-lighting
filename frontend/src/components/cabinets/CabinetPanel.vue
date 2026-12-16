<script setup>
import Button from 'primevue/button'
import CabinetAlarms from './CabinetAlarms.vue'
import CabinetMap from './CabinetMap.vue'
import CommandControls from '@/components/commands/CommandControls.vue'
import PowerChart from '@/components/plant/PowerChart.vue'
import { kw } from '@/utils/format'

defineProps({
    cabinet: { type: Object, required: true },
    points: { type: Array, required: true },
    power: { type: Array, required: true },
    control: { type: Object, default: null },
})
const pointId = defineModel('pointId', { type: Number, default: null })
defineEmits(['close', 'send'])
</script>

<template>
    <aside
        class="flex min-h-0 flex-col gap-4 overflow-y-auto rounded-xl border border-(--p-content-border-color) bg-(--p-content-background) p-4"
    >
        <div class="flex items-center justify-between">
            <div>
                <h3 class="text-lg font-semibold">
                    <span class="font-mono font-normal">{{ cabinet.code }}</span> ·
                    {{ cabinet.name }}
                </h3>
                <p class="mt-0.5 text-sm text-(--p-text-muted-color)">
                    Lotto {{ cabinet.lot }} ·
                    <span class="font-mono">{{ cabinet.points }}</span> punti ·
                    <span class="font-mono">{{ cabinet.online }}</span> online ·
                    <span class="font-mono">{{ cabinet.offline }}</span> offline ·
                    <span class="font-mono">{{ kw(cabinet.power_w) }} kW</span>
                </p>
            </div>
            <Button
                icon="pi pi-times"
                text
                rounded
                severity="secondary"
                aria-label="Chiudi"
                @click="$emit('close')"
            />
        </div>
        <CabinetAlarms v-model="pointId" :alarms="cabinet.alarm_list" :points="points" />
        <CabinetMap v-model:selected="pointId" :points="points" class="shrink-0" />
        <CommandControls v-if="control" :control="control" @send="$emit('send', $event)" />
        <p
            v-else-if="cabinet.lot === 'A' && !pointId"
            class="rounded-lg border border-(--p-content-border-color) p-3 text-sm text-(--p-text-muted-color)"
        >
            Scegli un lampione sulla mappa per comandarlo
        </p>
        <section>
            <h4 class="text-sm text-(--p-text-muted-color)">Potenza nelle ultime 6 ore, kW</h4>
            <PowerChart :measured="power" class="mt-2 h-48" />
        </section>
    </aside>
</template>
