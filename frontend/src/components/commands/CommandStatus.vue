<script setup>
import { computed } from 'vue'
import { day } from '@/utils/format'
import '@/assets/styles/status.css'

const props = defineProps({ command: { type: Object, required: true } })

const statuses = {
    sent: { icon: 'pi pi-spin pi-spinner', label: 'In attesa di conferma' },
    confirmed: { icon: 'pi pi-check', label: 'Confermato' },
    failed: { icon: 'pi pi-times', label: 'Fallito' },
    expired: { icon: 'pi pi-clock', label: 'Scaduto: nessuna risposta in 30 s' },
    unconfirmed: { icon: 'pi pi-question', label: 'Non confermato dalla telemetria' },
}
const reasons = {
    0: 'risposta di errore',
    1: 'dispositivo occupato, riprova',
    2: 'parametro non valido',
    3: 'guasto hardware',
    4: 'comando non supportato',
}
const actions = { on: 'Accendi', off: 'Spegni', dim: 'Dim' }

const status = computed(() => {
    const { icon, label } = statuses[props.command.status]
    const reason = props.command.status === 'failed' && reasons[props.command.ack_code]
    return { icon, label: reason ? `${label}: ${reason}` : label }
})
const sent = computed(() => new Date(props.command.sent_at))
const time = computed(() => sent.value.toLocaleTimeString('it-IT'))
const date = computed(() =>
    sent.value.toDateString() === new Date().toDateString() ? null : day(sent.value),
)
</script>

<template>
    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
        <span class="command-status" :class="command.status">
            <i :class="status.icon" />{{ status.label }}
        </span>
        <p class="text-(--p-text-muted-color)">
            {{ actions[command.action] }}
            <span v-if="command.action === 'dim'" class="font-mono">{{ command.value }}%</span>
            · inviato
            <template v-if="date">
                il <span class="font-mono">{{ date }}</span>
            </template>
            alle <span class="font-mono">{{ time }}</span>
        </p>
    </div>
</template>
