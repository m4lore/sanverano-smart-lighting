<script setup>
import AppDock from './AppDock.vue'

const user = { name: 'Operatore' }
</script>

<template>
    <div class="relative flex h-dvh flex-col">
        <RouterView class="min-h-0 flex-1 pb-24" />
        <AppDock :user="user" />
    </div>
</template>
