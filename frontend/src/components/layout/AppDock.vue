<script setup>
import { computed, useTemplateRef } from 'vue'
import Dock from 'primevue/dock'
import Avatar from 'primevue/avatar'
import Menu from 'primevue/menu'
import Tooltip from 'primevue/tooltip'
import '@/assets/styles/dock.css'

const props = defineProps({ user: { type: Object, required: true } })
const vTooltip = Tooltip
const menu = useTemplateRef('menu')

const items = computed(() => [
    { label: 'Home', icon: 'pi pi-home', route: { name: 'home' } },
    { label: 'Quadri', icon: 'pi pi-th-large', route: { name: 'cabinets' } },
    { label: 'Report 30 giorni', icon: 'pi pi-chart-bar', route: { name: 'report' } },
    { label: props.user.name },
])
const initials = computed(() =>
    props.user.name
        .split(' ')
        .map((w) => w[0])
        .join('')
        .slice(0, 2)
        .toUpperCase(),
)
const userMenu = computed(() => [
    { label: props.user.name, items: [{ label: 'Esci', icon: 'pi pi-sign-out', disabled: true }] },
])
</script>

<template>
    <Dock
        :model="items"
        position="bottom"
        class="pb-4"
        :pt="{ listContainer: { class: 'shadow-lg backdrop-blur' } }"
    >
        <template #item="{ item }">
            <RouterLink
                v-if="item.route"
                v-tooltip.top="item.label"
                :to="item.route"
                class="dock-link"
            >
                <i :class="item.icon" class="text-lg" />
            </RouterLink>
            <button
                v-else
                v-tooltip.top="item.label"
                type="button"
                class="dock-link"
                @click="menu.toggle($event)"
            >
                <Avatar :label="initials" shape="circle" />
            </button>
        </template>
    </Dock>
    <Menu ref="menu" :model="userMenu" popup />
</template>
