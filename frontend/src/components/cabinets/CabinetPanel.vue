<script setup>
import { computed } from 'vue'
import Button from 'primevue/button'
import CabinetMap from './CabinetMap.vue'
import CommandControls from '@/components/commands/CommandControls.vue'
import { kw } from '@/utils/format'

const props = defineProps({
    cabinet: { type: Object, required: true },
    points: { type: Array, required: true },
    control: { type: Object, default: null },
})
const pointId = defineModel('pointId', { type: Number, default: null })
defineEmits(['close', 'send'])

const stats = computed(() => [
    { label: 'Lotto', value: props.cabinet.lot },
    { label: 'Punti', value: props.cabinet.points },
    { label: 'Online', value: props.cabinet.online },
    { label: 'Offline', value: props.cabinet.offline },
    { label: 'Potenza', value: `${kw(props.cabinet.power_w)} kW` },
    { label: 'Allarmi attivi', value: props.cabinet.alarms },
])
</script>

<template>
    <aside
        class="flex min-h-0 flex-col gap-4 overflow-y-auto rounded-xl border border-(--p-content-border-color) bg-(--p-content-background) p-4"
    >
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-semibold">
                <span class="font-mono font-normal">{{ cabinet.code }}</span> · {{ cabinet.name }}
            </h3>
            <Button
                icon="pi pi-times"
                text
                rounded
                severity="secondary"
                aria-label="Chiudi"
                @click="$emit('close')"
            />
        </div>
        <CabinetMap v-model:selected="pointId" :points="points" class="shrink-0" />
        <CommandControls v-if="control" :control="control" @send="$emit('send', $event)" />
        <p
            v-else-if="cabinet.lot === 'A' && !pointId"
            class="rounded-lg border border-(--p-content-border-color) p-3 text-sm text-(--p-text-muted-color)"
        >
            Scegli un lampione sulla mappa per comandarlo
        </p>
        <dl class="grid grid-cols-2 gap-3">
            <div
                v-for="s in stats"
                :key="s.label"
                class="rounded-lg border border-(--p-content-border-color) p-3"
            >
                <dt class="text-sm text-(--p-text-muted-color)">{{ s.label }}</dt>
                <dd class="font-mono text-2xl">{{ s.value }}</dd>
            </div>
        </dl>
    </aside>
</template>
