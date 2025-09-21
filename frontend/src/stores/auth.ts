import { defineStore } from 'pinia'
import { ref } from 'vue'
import axios from 'axios'
import router from '../router'


axios.interceptors.request.use(
  (config) => {
    const token = localStorage.getItem('access_token')
    if (token && token !== 'undefined' && !config.url?.includes('/login') && !config.url?.includes('/register')) {
      config.headers.Authorization = `Bearer ${token}`
    }
    return config
  },
  (error) => {
    return Promise.reject(error)
  }
)

interface User {
  id: number
  name: string
  email: string
  role: { name: string }
}

export const useAuthStore = defineStore('auth', () => {
  const isLoggedIn = ref(false)
  const user = ref<User | null>(null)

  const checkAuth = async () => {
    const token = localStorage.getItem('access_token')
    if (token) {
      try {
        const response = await axios.get(`${import.meta.env.VITE_API_BASE_URL}/user`)
        isLoggedIn.value = true
        user.value = response.data.data || response.data
      } catch (error) {
        console.error('Failed to fetch user data for auth check:', error)
        localStorage.removeItem('access_token')
        isLoggedIn.value = false
        user.value = null
      }
    } else {
      isLoggedIn.value = false
      user.value = null
    }
  }

  const login = async (token: string, userData: User) => {
    localStorage.setItem('access_token', token)
    isLoggedIn.value = true
    user.value = userData
  }

  const logout = async () => {
    const token = localStorage.getItem('access_token')
    if (token) {
      try {
        await axios.post(`${import.meta.env.VITE_API_BASE_URL}/logout`)
      } catch (error) {
        console.error('Logout failed on backend:', error)
      }
    }
    localStorage.removeItem('access_token')
    isLoggedIn.value = false
    user.value = null
    router.push('/login')
  }

  return { isLoggedIn, user, checkAuth, login, logout }
})
