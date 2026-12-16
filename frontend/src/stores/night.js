import { ref } from 'vue'
import { defineStore } from 'pinia'
import { getPlantPower } from '@/api/power'

export const useNightStore = defineStore('night', () => {
    const night = ref(null)
    const points = ref([])

    async function load() {
        const r = await getPlantPower({ since: points.value.at(-1)?.t }).catch(() => null)
        if (!r) return
        if (r.night.on !== night.value?.on) points.value = []
        night.value = r.night
        if (!r.points.length) return
        points.value = [...points.value.filter((p) => p.t < r.points[0].t), ...r.points]
    }

    return { night, points, load }
})
