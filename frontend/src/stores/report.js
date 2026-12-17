import { ref } from 'vue'
import { defineStore } from 'pinia'
import { getEnergyReport } from '@/api/report'

export const useReportStore = defineStore('report', () => {
    const cabinets = ref([])
    const tolerance = ref(null)

    async function load() {
        if (cabinets.value.length) return
        const r = await getEnergyReport().catch(() => null)
        if (!r) return
        cabinets.value = r.cabinets
        tolerance.value = r.tolerance
    }

    return { cabinets, tolerance, load }
})
