<script setup>
import CommandStatus from '@/components/commands/CommandStatus.vue'

defineProps({ commands: { type: Array, required: true } })

const kinds = { cabinet: 'Quadro', point: 'Lampione' }
</script>

<template>
    <section class="p-5">
        <h2 class="font-semibold">Comandi recenti</h2>
        <p class="text-sm text-(--p-text-muted-color)">Gli ultimi inviati, dal più recente</p>
        <p v-if="!commands.length" class="mt-4 text-sm text-(--p-text-muted-color)">
            Nessun comando inviato.
        </p>
        <ul v-else class="mt-3">
            <li
                v-for="c in commands"
                :key="c.id"
                class="flex flex-col gap-1 border-t border-(--p-content-border-color) py-3"
            >
                <p>
                    {{ kinds[c.target.type] }}
                    <span class="font-mono">{{ c.target.code }}</span>
                </p>
                <CommandStatus :command="c" />
            </li>
        </ul>
    </section>
</template>
