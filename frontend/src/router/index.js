import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../store/auth.js'

const routes = [
  {
    path: '/login',
    name: 'Login',
    component: () => import('../views/LoginView.vue'),
    meta: { guest: true },
  },
  {
    path: '/register',
    name: 'Register',
    component: () => import('../views/RegisterView.vue'),
    meta: { guest: true },
  },
  {
    path: '/',
    name: 'Dashboard',
    component: () => import('../views/DashboardView.vue'),
    meta: { requiresAuth: true },
  },
  {
    path: '/contractors',
    name: 'Contractors',
    component: () => import('../views/ContractorsView.vue'),
    meta: { requiresAuth: true },
  },
  {
    path: '/contractors/new',
    name: 'ContractorNew',
    component: () => import('../views/ContractorFormView.vue'),
    meta: { requiresAuth: true },
  },
  {
    path: '/contractors/:id/edit',
    name: 'ContractorEdit',
    component: () => import('../views/ContractorFormView.vue'),
    meta: { requiresAuth: true },
  },
  {
    path: '/documents',
    name: 'Documents',
    component: () => import('../views/DocumentsView.vue'),
    meta: { requiresAuth: true },
  },
  {
    path: '/documents/new',
    name: 'DocumentNew',
    component: () => import('../views/DocumentFormView.vue'),
    meta: { requiresAuth: true },
  },
  {
    path: '/documents/:id/edit',
    name: 'DocumentEdit',
    component: () => import('../views/DocumentFormView.vue'),
    meta: { requiresAuth: true },
  },
  {
    path: '/documents/:id',
    name: 'DocumentShow',
    component: () => import('../views/DocumentShowView.vue'),
    meta: { requiresAuth: true },
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

router.beforeEach((to, from, next) => {
  const auth = useAuthStore()

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    next({ name: 'Login' })
  } else if (to.meta.guest && auth.isAuthenticated) {
    next({ name: 'Dashboard' })
  } else {
    next()
  }
})

export default router
