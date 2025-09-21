<template>
  <div class="home-container">
    <h1>Welcome to the Talk Proposal Review Application!</h1>
    <p v-if="!authStore.isLoggedIn">Please log in or register to continue.</p>
    <p v-else>Redirecting to your dashboard...</p>
  </div>
</template>

<script lang="ts">
import { defineComponent, onMounted, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'

export default defineComponent({
  name: 'HomeView',
  setup() {
    const authStore = useAuthStore()
    const router = useRouter()
    
    const redirectBasedOnRole = () => {
      if (authStore.isLoggedIn && authStore.user && authStore.user.role?.name) {
        const userRole = authStore.user.role.name
        if (userRole === 'Speaker') {
          router.push('/speaker-dashboard')
        } else if (userRole === 'Reviewer') {
          router.push('/reviewer-dashboard')
        } else if (userRole === 'Administrator') {
          router.push('/admin-dashboard')
        }
      }
    }

    onMounted(() => {
      redirectBasedOnRole()
    })

    watch(
      () => authStore.user,
      (newUser) => {
        if (newUser && newUser.role?.name) {
          redirectBasedOnRole()
        }
      },
      { immediate: true } 
    )

    return {
      authStore
    }
  }
})
</script>

<style scoped>
.home-container {
  text-align: center;
  margin-top: 50px;
}

h1 {
  color: #333;
}

p {
  color: #666;
}
</style>
