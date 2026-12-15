<script setup>
import { computed } from 'vue'
import '@/assets/styles/status.css'

const props = defineProps({ cabinet: { type: Object, required: true } })

const status = computed(() => {
    const { online, alarms } = props.cabinet
    if (online === 0) return { state: 'offline', icon: 'pi pi-power-off', label: 'Offline' }
    if (alarms > 0) {
        const label = alarms === 1 ? '1 allarme' : `${alarms} allarmi`
        return { state: 'alarm', icon: 'pi pi-exclamation-triangle', label }
    }
    return { state: 'online', label: 'Online' }
})
</script>

<template>
    <span class="cabinet-status" :class="status.state">
        <i v-if="status.icon" :class="status.icon" />{{ status.label }}
    </span>
</template>
