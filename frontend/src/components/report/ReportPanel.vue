<script setup>
import { computed } from 'vue'
import Button from 'primevue/button'
import NightBars from './NightBars.vue'
import { count, day, deviationLabel, percent } from '@/utils/format'

const props = defineProps({
    cabinet: { type: Object, required: true },
    tolerance: { type: Number, required: true },
})
defineEmits(['close'])

const facts = computed(() => {
    const c = props.cabinet
    const out = c.nights.filter((n) => Math.abs(n.deviation) > props.tolerance)
    return [
        ['Prima notte oltre la tolleranza', out.length ? day(out[0].date) : 'nessuna'],
        ['Notti oltre la tolleranza', `${out.length} su ${c.nights.length}`],
        ['Scarto medio, prima settimana', percent(c.first_week)],
        ['Scarto medio, ultima settimana', percent(c.last_week)],
        [
            'Salto più grande tra due notti',
            c.jump ? `${count(c.jump.points)} punti, il ${day(c.jump.date)}` : 'nessuno',
        ],
        ...c.counter_resets.map((t) => ['Contatore azzerato', day(t)]),
    ]
})
</script>

<template>
    <aside
        class="flex min-h-0 flex-col gap-5 overflow-y-auto rounded-xl border border-(--p-content-border-color) bg-(--p-content-background) p-4 pb-24"
    >
        <div class="flex items-center justify-between">
            <div>
                <h3 class="text-lg font-semibold">
                    <span class="font-mono font-normal">{{ cabinet.code }}</span> ·
                    {{ cabinet.name }}
                </h3>
                <p class="mt-0.5 text-sm text-(--p-text-muted-color)">
                    Lotto C · tolleranza ±<span class="font-mono">{{ tolerance }}</span
                    >%
                </p>
            </div>
            <Button
                icon="pi pi-times"
                text
                rounded
                severity="secondary"
                aria-label="Chiudi"
                @click="$emit('close')"
            />
        </div>
        <dl class="flex flex-wrap gap-x-7 gap-y-3">
            <div>
                <dt class="text-sm text-(--p-text-muted-color)">Misurata</dt>
                <dd class="font-mono text-xl">{{ count(cabinet.measured_kwh) }} kWh</dd>
            </div>
            <div>
                <dt class="text-sm text-(--p-text-muted-color)">Attesa</dt>
                <dd class="font-mono text-xl">{{ count(cabinet.expected_kwh) }} kWh</dd>
            </div>
            <div>
                <dt class="text-sm text-(--p-text-muted-color)">Scarto</dt>
                <dd class="font-mono text-xl">{{ percent(cabinet.deviation) }}</dd>
            </div>
        </dl>
        <p class="font-semibold">{{ deviationLabel(cabinet) ?? 'Nella norma' }}</p>
        <section>
            <h4 class="text-sm text-(--p-text-muted-color)">Scarto per notte</h4>
            <NightBars :nights="cabinet.nights" :tolerance="tolerance" class="mt-2 h-32" />
            <p class="mt-1 flex justify-between font-mono text-xs text-(--p-text-muted-color)">
                <span>{{ day(cabinet.nights[0].date) }}</span>
                <span>{{ day(cabinet.nights.at(-1).date) }}</span>
            </p>
        </section>
        <dl
            class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 rounded-lg bg-(--p-content-hover-background) p-4 text-sm"
        >
            <template v-for="[k, v] in facts" :key="k">
                <dt class="text-(--p-text-muted-color)">{{ k }}</dt>
                <dd class="font-mono">{{ v }}</dd>
            </template>
        </dl>
    </aside>
</template>
