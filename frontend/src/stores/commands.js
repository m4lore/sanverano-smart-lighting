import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { getDevice } from '@/api/devices'
import { getCommands, sendCommand } from '@/api/commands'

export const useCommandStore = defineStore('commands', () => {
    const device = ref(null)
    const recent = ref([])
    const error = ref(null)
    let sending = false
    let target = null
    let sends = 0

    const pending = computed(() => device.value?.command?.status === 'sent')
    const shown = computed(() => {
        const d = device.value
        const real = { on: d?.status === 'online', dim: d?.values?.meas?.dim ?? null }
        if (!pending.value) return real
        const { action, value } = d.command
        return action === 'dim' ? { ...real, dim: value } : { ...real, on: action === 'on' }
    })

    const isLoaded = (id) => device.value?.id === id

    async function load(id) {
        if (!isLoaded(id)) error.value = null
        target = id
        if (!id) {
            device.value = null
            return
        }
        const n = sends
        const d = await getDevice(id).catch(() => null)
        if (!d || id !== target || n !== sends) return
        if (sending && isLoaded(id)) d.command = device.value.command
        device.value = d
    }

    async function send({ action, value }) {
        const { id, command } = device.value
        device.value.command = { action, value, status: 'sent', sent_at: new Date().toISOString() }
        error.value = null
        sending = true
        sends++
        try {
            const c = await sendCommand({ deviceId: id, action, value })
            if (isLoaded(id)) device.value.command = c
        } catch (e) {
            if (isLoaded(id)) {
                device.value.command = command
                error.value = e.response?.data?.message ?? 'Comando non inviato'
            }
        }
        sending = false
    }

    async function loadRecent() {
        recent.value = (await getCommands().catch(() => null)) ?? recent.value
    }

    return { device, recent, error, pending, shown, load, send, loadRecent }
})
