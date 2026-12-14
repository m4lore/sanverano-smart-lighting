import { onMounted, onUnmounted } from 'vue'

export function usePolling(fn, ms = 5000) {
    let t
    let active = true

    const tick = async () => {
        try {
            await fn()
        } finally {
            if (active) t = setTimeout(tick, ms)
        }
    }

    onMounted(tick)
    onUnmounted(() => {
        active = false
        clearTimeout(t)
    })
}
