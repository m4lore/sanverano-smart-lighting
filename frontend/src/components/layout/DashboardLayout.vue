<script setup>
import AppDock from './AppDock.vue'

const user = { name: 'Operatore' }
</script>

<template>
    <div class="relative flex h-dvh flex-col">
        <header class="flex items-baseline gap-3 px-6 pt-5">
            <h1 class="text-xl font-semibold">Sanverano</h1>
            <p class="text-(--p-text-muted-color)">Lorem ipsum dolor sit amet</p>
        </header>
        <RouterView class="min-h-0 flex-1 pb-24" />
        <AppDock :user="user" />
    </div>
</template>
