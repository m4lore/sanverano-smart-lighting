import { ref } from 'vue'
import { defineStore } from 'pinia'
import { getPower } from '@/api/cabinets'

const WINDOW_MS = 6 * 60 * 60 * 1000

export const usePowerStore = defineStore('power', () => {
    const points = ref([])
    let target = null

    async function load(id) {
        if (id !== target) {
            target = id
            points.value = []
        }
        if (!id) return
        const fresh = await getPower({ cabinetId: id, since: points.value.at(-1)?.t }).catch(
            () => null,
        )
        if (!fresh?.length || id !== target) return
        const from = Date.now() - WINDOW_MS
        points.value = [...points.value.filter((p) => p.t < fresh[0].t), ...fresh].filter(
            (p) => Date.parse(p.t) >= from,
        )
    }

    return { points, load }
})
