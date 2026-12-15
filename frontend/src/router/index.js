import { createRouter, createWebHistory } from 'vue-router'
import DashboardLayout from '@/components/layout/DashboardLayout.vue'

const router = createRouter({
    history: createWebHistory(import.meta.env.BASE_URL),
    routes: [
        {
            path: '/',
            component: DashboardLayout,
            children: [
                { path: '', name: 'home', component: () => import('@/views/HomeView.vue') },
                {
                    path: 'cabinets',
                    name: 'cabinets',
                    component: () => import('@/views/CabinetsView.vue'),
                },
                {
                    path: 'report',
                    name: 'report',
                    component: () => import('@/views/ReportView.vue'),
                },
                { path: 'user', name: 'user', component: () => import('@/views/UserView.vue') },
            ],
        },
    ],
})

export default router
