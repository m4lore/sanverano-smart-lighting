import './assets/styles/main.css'
import '@fontsource-variable/inter'
import '@fontsource/jetbrains-mono'
import 'primeicons/primeicons.css'

import { createApp } from 'vue'
import { createPinia } from 'pinia'
import PrimeVue from 'primevue/config'

import App from './App.vue'
import router from './router'
import Segnaletica from './theme'

document.documentElement.classList.toggle('app-dark', localStorage.getItem('theme') === 'dark')

const app = createApp(App)

app.use(createPinia())
app.use(router)
app.use(PrimeVue, {
    theme: {
        preset: Segnaletica,
        options: {
            darkModeSelector: '.app-dark',
            cssLayer: { name: 'primevue', order: 'theme, base, primevue' },
        },
    },
})

app.mount('#app')
