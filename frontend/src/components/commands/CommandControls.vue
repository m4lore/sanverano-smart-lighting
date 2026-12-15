<script setup>
import { computed, ref, useTemplateRef } from 'vue'
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'
import Message from 'primevue/message'
import Popover from 'primevue/popover'
import Slider from 'primevue/slider'
import CommandStatus from './CommandStatus.vue'
import { kw } from '@/utils/format'

const props = defineProps({ control: { type: Object, required: true } })
const emit = defineEmits(['send'])
const pop = useTemplateRef('pop')
const level = ref(100)
const toConfirm = ref(null)

const canDim = computed(() => props.control.device.actions.includes('dim'))
const state = computed(() => {
    if (props.control.device.status === 'offline') return 'Offline'
    return props.control.shown.on ? 'Acceso' : 'Spento'
})
const power = computed(() => {
    const w = props.control.device.power_w
    if (w == null) return null
    return w < 1000 ? `${Math.round(w)} W` : `${kw(w)} kW`
})

function request(cmd) {
    const { device, shown } = props.control
    if (!device.lit && !shown.on) toConfirm.value = cmd
    else emit('send', cmd)
}

function confirm() {
    emit('send', toConfirm.value)
    toConfirm.value = null
}

function openDim(e) {
    level.value = props.control.shown.dim ?? 100
    pop.value.toggle(e)
}

function sendDim() {
    pop.value.hide()
    request({ action: 'dim', value: level.value })
}
</script>

<template>
    <section class="flex flex-col gap-3 rounded-lg border border-(--p-content-border-color) p-3">
        <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
            <h4 class="font-semibold">
                {{ control.label }} <span class="font-mono font-normal">{{ control.code }}</span>
            </h4>
            <p class="flex gap-3 text-sm">
                {{ state }}
                <span v-if="power" class="font-mono">{{ power }}</span>
                <span v-if="canDim && control.shown.dim != null">
                    Dim <span class="font-mono">{{ control.shown.dim }}%</span>
                </span>
            </p>
        </div>
        <CommandStatus v-if="control.device.command" :command="control.device.command" />
        <div class="flex flex-wrap gap-2">
            <Button
                label="Accendi"
                severity="secondary"
                size="small"
                :disabled="control.pending"
                @click="request({ action: 'on' })"
            />
            <Button
                label="Spegni"
                severity="secondary"
                size="small"
                :disabled="control.pending"
                @click="request({ action: 'off' })"
            />
            <Button
                v-if="canDim"
                label="Dim"
                severity="secondary"
                size="small"
                :disabled="control.pending"
                @click="openDim"
            />
        </div>
        <Message v-if="control.error" severity="error" size="small">{{ control.error }}</Message>
        <Popover ref="pop">
            <div class="flex w-56 flex-col gap-4">
                <p class="text-sm">
                    Dim <span class="font-mono">{{ level }}%</span>
                </p>
                <Slider v-model="level" />
                <Button label="Invia" size="small" :disabled="control.pending" @click="sendDim" />
            </div>
        </Popover>
        <Dialog
            :visible="!!toConfirm"
            modal
            header="Conferma comando"
            class="w-96"
            @update:visible="toConfirm = null"
        >
            <p>
                È giorno: l'orologio astronomico tiene spenti i lampioni. Inviare comunque il
                comando?
            </p>
            <template #footer>
                <Button label="Annulla" severity="secondary" text @click="toConfirm = null" />
                <Button label="Invia" @click="confirm" />
            </template>
        </Dialog>
    </section>
</template>
