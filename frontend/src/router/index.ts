import { createRouter, createWebHistory } from 'vue-router'
import HomeView from '../views/HomeView.vue'
import LoginView from '../views/LoginView.vue'
import RegisterView from '../views/RegisterView.vue'
import SpeakerDashboardView from '../views/SpeakerDashboardView.vue'
import ReviewerDashboardView from '../views/ReviewerDashboardView.vue'
import AdminDashboardView from '../views/AdminDashboardView.vue'
import { useAuthStore } from '../stores/auth'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      redirect: '/login'
    },
    {
      path: '/home',
      name: 'home',
      component: HomeView
    },
    {
      path: '/login',
      name: 'Login',
      component: LoginView,
      meta: { requiresGuest: true }
    },
    {
      path: '/register',
      name: 'Register',
      component: RegisterView,
      meta: { requiresGuest: true }
    },
    {
      path: '/speaker-dashboard',
      name: 'SpeakerDashboard',
      component: SpeakerDashboardView,
      meta: { requiresAuth: true, role: 'Speaker' }
    },
    {
      path: '/reviewer-dashboard',
      name: 'ReviewerDashboard',
      component: ReviewerDashboardView,
      meta: { requiresAuth: true, role: 'Reviewer' }
    },
    {
      path: '/admin-dashboard',
      name: 'AdminDashboard',
      component: AdminDashboardView,
      meta: { requiresAuth: true, role: 'Administrator' }
    }
  ]
})

router.beforeEach(async (to, from, next) => {
  const authStore = useAuthStore() 

  if (!authStore.user && localStorage.getItem('access_token')) {
    await authStore.checkAuth()
  }

  const requiresAuth = to.matched.some((record) => record.meta.requiresAuth)
  const requiresGuest = to.matched.some((record) => record.meta.requiresGuest)
  const requiredRole = to.meta.role as string | undefined


  if (requiresGuest && authStore.isLoggedIn) {

    if (authStore.user?.role?.name === 'Speaker') {
      next('/speaker-dashboard')
    } else if (authStore.user?.role?.name === 'Reviewer') {
      next('/reviewer-dashboard')
    } else if (authStore.user?.role?.name === 'Administrator') {
      next('/admin-dashboard')
    } else {
      next('/home')
    }
  }

  else if (requiresAuth && !authStore.isLoggedIn) {
    next('/login')
  }

  else if (authStore.isLoggedIn && requiredRole) {
    if (authStore.user?.role?.name === requiredRole) {
      next()
    } else {
      next('/home')
    }
  }

  else {
    next()
  }
})

export default router
