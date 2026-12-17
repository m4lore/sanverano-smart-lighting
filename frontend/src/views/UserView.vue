<script setup>
import { ref, watch } from 'vue'
import Button from 'primevue/button'
import ToggleSwitch from 'primevue/toggleswitch'
import { usePlantStore } from '@/stores/plant'
import { usePolling } from '@/composables/usePolling'
import PageFrame from '@/components/layout/PageFrame.vue'

const user = { name: 'Operatore' }
const plant = usePlantStore()
const html = document.documentElement
const dark = ref(html.classList.contains('app-dark'))

watch(dark, (on) => {
    html.classList.toggle('app-dark', on)
    localStorage.setItem('theme', on ? 'dark' : 'light')
})
usePolling(plant.load)
</script>

<template>
    <PageFrame
        :title="user.name"
        description="Le impostazioni del tuo profilo."
        :kpis="plant.kpis"
        :updated-at="plant.updatedAt"
        :failed="plant.failed"
    >
        <section
            class="flex max-w-xl flex-col divide-y divide-(--p-content-border-color) rounded-xl border border-(--p-content-border-color) bg-(--p-content-background)"
        >
            <label class="flex cursor-pointer items-center justify-between gap-4 p-5">
                Tema scuro
                <ToggleSwitch v-model="dark" />
            </label>
            <div class="p-5">
                <Button
                    label="Esci"
                    icon="pi pi-sign-out"
                    severity="secondary"
                    outlined
                    rounded
                    disabled
                />
            </div>
        </section>
    </PageFrame>
</template>
