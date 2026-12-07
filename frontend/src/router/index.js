import { createRouter, createWebHashHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const routes = [
  {
    path: '/',
    redirect: '/contactos'
  },
  {
    path: '/login',
    name: 'login',
    component: () => import('@/views/LoginView.vue'),
    meta: { guestOnly: true }
  },
  {
    path: '/registro',
    name: 'registro',
    component: () => import('@/views/RegisterView.vue'),
    meta: { guestOnly: true }
  },
  {
    path: '/contactos',
    name: 'contactos',
    component: () => import('@/views/ContactsView.vue'),
    meta: { requiresAuth: true }
  },
  {
    path: '/contactos/nuevo',
    name: 'contacto-nuevo',
    component: () => import('@/views/ContactFormView.vue'),
    meta: { requiresAuth: true }
  },
  {
    path: '/contactos/:id',
    name: 'contacto-detalle',
    component: () => import('@/views/ContactDetailView.vue'),
    meta: { requiresAuth: true }
  },
  {
    path: '/contactos/:id/editar',
    name: 'contacto-editar',
    component: () => import('@/views/ContactFormView.vue'),
    meta: { requiresAuth: true }
  },
  {
    path: '/perfil',
    name: 'perfil',
    component: () => import('@/views/ProfileView.vue'),
    meta: { requiresAuth: true }
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/contactos'
  }
]

const router = createRouter({
  history: createWebHashHistory(),
  routes
})

router.beforeEach((to) => {
  const auth = useAuthStore()

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login' }
  }

  if (to.meta.guestOnly && auth.isAuthenticated) {
    return { name: 'contactos' }
  }
})

export default router