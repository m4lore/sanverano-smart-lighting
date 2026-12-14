import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { getCabinets } from '@/api/cabinets'
import { getPoints } from '@/api/points'

export const usePlantStore = defineStore('plant', () => {
    const cabinets = ref([])
    const points = ref([])
    const updatedAt = ref(null)
    const failed = ref(false)

    const sum = (k) => cabinets.value.reduce((t, c) => t + c[k], 0)
    const kpis = computed(() => ({
        points: sum('points'),
        online: sum('online'),
        offline: sum('offline'),
        powerW: sum('power_w'),
        alarms: sum('alarms'),
    }))

    async function load() {
        try {
            cabinets.value = await getCabinets()
            updatedAt.value = new Date()
            failed.value = false
        } catch {
            failed.value = true
        }
    }

    async function loadPoints() {
        if (!points.value.length) points.value = await getPoints()
    }

    return { cabinets, points, updatedAt, failed, kpis, load, loadPoints }
})
