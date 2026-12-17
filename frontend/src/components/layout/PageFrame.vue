<script setup>
import PlantKpis from '@/components/plant/PlantKpis.vue'
import PlantStatus from '@/components/plant/PlantStatus.vue'

defineProps({
    title: { type: String, required: true },
    description: { type: String, required: true },
    kpis: { type: Object, required: true },
    updatedAt: { type: Date, default: null },
    failed: { type: Boolean, default: false },
})
</script>

<template>
    <div class="flex flex-col">
        <header
            class="flex flex-col gap-8 bg-(--band-background) px-6 pt-4 pb-19 text-(--band-text)"
        >
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div
                    class="flex h-10 min-w-0 items-center gap-2.5 rounded-full border border-(--band-border) pr-4 pl-1.25"
                >
                    <span
                        class="flex size-7.5 flex-none items-center justify-center rounded-full bg-(--p-highlight-background) text-(--p-highlight-color)"
                    >
                        <i class="pi pi-lightbulb" />
                    </span>
                    <p class="font-bold">Sanverano</p>
                    <p class="min-w-0 truncate text-sm text-(--band-muted)">
                        Telecontrollo dell'illuminazione pubblica
                    </p>
                </div>
                <PlantStatus :updated-at="updatedAt" :failed="failed" />
            </div>
            <div class="flex flex-wrap items-end justify-between gap-x-10 gap-y-6">
                <div class="max-w-xl">
                    <h1 class="text-3xl font-bold">{{ title }}</h1>
                    <p class="mt-1.5 text-sm text-(--band-muted)">{{ description }}</p>
                </div>
                <PlantKpis :kpis="kpis" />
            </div>
        </header>
        <main class="-mt-13 flex min-h-0 flex-1 flex-col px-6 max-lg:flex-none max-lg:pb-24">
            <slot />
        </main>
    </div>
</template>
