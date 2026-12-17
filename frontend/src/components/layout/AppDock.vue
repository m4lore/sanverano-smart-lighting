<script setup>
import { computed } from 'vue'
import Dock from 'primevue/dock'
import Avatar from 'primevue/avatar'
import Tooltip from 'primevue/tooltip'
import '@/assets/styles/dock.css'

const props = defineProps({ user: { type: Object, required: true } })
const vTooltip = Tooltip

const items = computed(() => [
    { label: 'Home', icon: 'pi pi-home', route: { name: 'home' } },
    { label: 'Quadri', icon: 'pi pi-th-large', route: { name: 'cabinets' } },
    { label: 'Report 30 giorni', icon: 'pi pi-chart-bar', route: { name: 'report' } },
    { label: props.user.name, route: { name: 'user' } },
])
const initials = computed(() =>
    props.user.name
        .split(' ')
        .map((w) => w[0])
        .join('')
        .slice(0, 2)
        .toUpperCase(),
)
</script>

<template>
    <Dock
        :model="items"
        position="bottom"
        breakpoint="0rem"
        class="pb-8"
        :pt="{ listContainer: { class: 'shadow-lg backdrop-blur' } }"
    >
        <template #item="{ item }">
            <RouterLink v-tooltip.top="item.label" :to="item.route" class="dock-link">
                <i v-if="item.icon" :class="item.icon" class="text-lg" />
                <Avatar v-else :label="initials" shape="circle" />
            </RouterLink>
        </template>
    </Dock>
</template>
