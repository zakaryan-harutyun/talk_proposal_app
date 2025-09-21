<template>
  <div class="login-container">
    <h2>Login</h2>
    <form @submit.prevent="login">
      <div class="form-group">
        <label for="email">Email:</label>
        <input type="email" id="email" v-model="email" required />
        <p v-if="loginErrors.email" class="error-message">{{ loginErrors.email[0] }}</p>
      </div>
      <div class="form-group">
        <label for="password">Password:</label>
        <input type="password" id="password" v-model="password" required />
        <p v-if="loginErrors.password" class="error-message">{{ loginErrors.password[0] }}</p>
      </div>
      <p v-if="loginErrors.general" class="error-message">{{ loginErrors.general }}</p>
      <button type="submit">Login</button>
    </form>
    <p>Don't have an account? <router-link to="/register">Register here</router-link></p>
  </div>
</template>

<script lang="ts">
import { defineComponent, ref, reactive } from 'vue'
import { useRouter } from 'vue-router'
import axios from 'axios'
import { useAuthStore } from '../stores/auth'

export default defineComponent({
  name: 'LoginView',
  setup() {
    const email = ref('')
    const password = ref('')
    const loginErrors = reactive<{ [key: string]: string[] | string }>({})
    const router = useRouter()
    const authStore = useAuthStore()

    const login = async () => {
      loginErrors.email = []
      loginErrors.password = []
      loginErrors.general = ''
      try {
        const response = await axios.post(`${import.meta.env.VITE_API_BASE_URL}/login`, {
          email: email.value,
          password: password.value
        })
        await authStore.login(response.data.data.access_token, response.data.data.user)

        await authStore.checkAuth()
        router.push('/home')
      } catch (error: any) {
        console.error('Login failed:', error)
        if (error.response && error.response.status === 422) {
          const errors = error.response.data.errors
          for (const key in errors) {
            if (errors.hasOwnProperty(key)) {
              loginErrors[key] = errors[key]
            }
          }
        } else if (error.response && error.response.data.message) {
          loginErrors.general = error.response.data.message
        } else {
          loginErrors.general = 'An unexpected error occurred.'
        }
      }
    }

    return {
      email,
      password,
      loginErrors,
      login
    }
  }
})
</script>

<style scoped>
.login-container {
  max-width: 400px;
  margin: 50px auto;
  padding: 20px;
  border: 1px solid #ccc;
  border-radius: 8px;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

h2 {
  text-align: center;
  margin-bottom: 20px;
}

.form-group {
  margin-bottom: 15px;
}

label {
  display: block;
  margin-bottom: 5px;
}

input[type="email"],
input[type="password"] {
  width: 100%;
  padding: 10px;
  border: 1px solid #ddd;
  border-radius: 4px;
  box-sizing: border-box;
}

button {
  width: 100%;
  padding: 10px;
  background-color: #007bff;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 16px;
}

button:hover {
  background-color: #0056b3;
}

p {
  text-align: center;
  margin-top: 20px;
}

.error-message {
  color: red;
  font-size: 0.85em;
  margin-top: 5px;
}

@media (max-width: 600px) {
  .login-container {
    margin: 20px;
    padding: 15px;
  }
}
</style>
