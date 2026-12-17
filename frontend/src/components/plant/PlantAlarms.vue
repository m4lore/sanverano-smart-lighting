<script setup>
import { computed } from 'vue'
import { alarmLabel, since } from '@/utils/format'
import CabinetStatus from '@/components/cabinets/CabinetStatus.vue'

const props = defineProps({
    cabinets: { type: Array, required: true },
    points: { type: Array, required: true },
})

const rows = computed(() =>
    props.cabinets
        .filter((c) => c.alarm_list.length)
        .map((c) => ({
            ...c,
            whole: c.alarm_list.some((a) => a.point_id === null),
            since: since(c.alarm_list[0].started_at),
            lines: c.alarm_list.map((a) => ({
                id: a.id,
                where: a.point_id ? props.points.find((p) => p.id === a.point_id)?.code : null,
                label: alarmLabel(a.code),
                raw: a.raw_code,
            })),
        }))
        .sort((a, b) => b.whole - a.whole || b.alarm_list.length - a.alarm_list.length),
)
const title = computed(() =>
    rows.value.length === 1
        ? 'Allarmi aperti in 1 quadro'
        : `Allarmi aperti in ${rows.value.length} quadri`,
)
</script>

<template>
    <section class="p-5">
        <h2 class="font-semibold">{{ title }}</h2>
        <p class="text-sm text-(--p-text-muted-color)">
            Prima i guasti del quadro intero, poi per numero di lampioni
        </p>
        <p v-if="!rows.length" class="mt-4 text-sm text-(--p-text-muted-color)">
            Nessun allarme aperto.
        </p>
        <ul v-else class="mt-3">
            <li
                v-for="c in rows"
                :key="c.id"
                class="grid items-center gap-2 border-t sm:grid-cols-[7rem_1fr_auto] sm:gap-4 border-(--p-content-border-color) py-3"
            >
                <CabinetStatus :cabinet="c" class="justify-self-start" />
                <div>
                    <p class="flex gap-2">
                        <span class="font-mono">{{ c.code }}</span>
                        <span class="font-semibold">{{ c.name }}</span>
                    </p>
                    <p v-for="l in c.lines" :key="l.id" class="text-sm text-(--p-text-muted-color)">
                        <span v-if="l.where" class="font-mono">{{ l.where }} </span>
                        <span v-else>Quadro intero: </span>
                        {{ l.label }} · <span class="font-mono">{{ l.raw }}</span>
                    </p>
                </div>
                <p class="text-sm whitespace-nowrap text-(--p-text-muted-color)">{{ c.since }}</p>
            </li>
        </ul>
    </section>
</template>
