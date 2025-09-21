<template>
  <div class="register-container">
    <h2>Register</h2>
    <form @submit.prevent="register">
      <div class="form-group">
        <label for="name">Name:</label>
        <input type="text" id="name" v-model="name" required />
        <p v-if="registerErrors.name" class="error-message">{{ registerErrors.name[0] }}</p>
      </div>
      <div class="form-group">
        <label for="email">Email:</label>
        <input type="email" id="email" v-model="email" required />
        <p v-if="registerErrors.email" class="error-message">{{ registerErrors.email[0] }}</p>
      </div>
      <div class="form-group">
        <label for="password">Password:</label>
        <input type="password" id="password" v-model="password" required />
        <p v-if="registerErrors.password" class="error-message">{{ registerErrors.password[0] }}</p>
      </div>
      <div class="form-group">
        <label for="password_confirmation">Confirm Password:</label>
        <input
          type="password"
          id="password_confirmation"
          v-model="password_confirmation"
          required
        />
        <p v-if="registerErrors.password_confirmation" class="error-message">
          {{ registerErrors.password_confirmation[0] }}
        </p>
      </div>
      <div class="form-group">
        <label for="role">Register as:</label>
        <select id="role" v-model="role_name" required>
          <option value="Speaker">Speaker</option>
          <option value="Reviewer">Reviewer</option>
          <option value="Administrator">Administrator</option>
        </select>
        <p v-if="registerErrors.role_name" class="error-message">{{ registerErrors.role_name[0] }}</p>
      </div>
      <p v-if="registerErrors.general" class="error-message">{{ registerErrors.general }}</p>
      <button type="submit">Register</button>
    </form>
    <p>Already have an account? <router-link to="/login">Login here</router-link></p>
  </div>
</template>

<script lang="ts">
import { defineComponent, ref, reactive } from 'vue'
import { useRouter } from 'vue-router'
import axios from 'axios'
import { useAuthStore } from '../stores/auth'

export default defineComponent({
  name: 'RegisterView',
  setup() {
    const name = ref('')
    const email = ref('')
    const password = ref('')
    const password_confirmation = ref('')
    const role_name = ref('Speaker') 
    const registerErrors = reactive<{ [key: string]: string[] | string }>({})
    const router = useRouter()
    const authStore = useAuthStore()

    const register = async () => {
      registerErrors.name = []
      registerErrors.email = []
      registerErrors.password = []
      registerErrors.password_confirmation = []
      registerErrors.role_name = []
      registerErrors.general = ''
      try {
        const response = await axios.post(
          `${import.meta.env.VITE_API_BASE_URL}/register`,
          {
            name: name.value,
            email: email.value,
            password: password.value,
            password_confirmation: password_confirmation.value,
            role_name: role_name.value
          }
        )
        await authStore.login(response.data.access_token, response.data.user)
        router.push('/home')
      } catch (error: any) {
        console.error('Registration failed:', error)
        if (error.response && error.response.status === 422) {
          const errors = error.response.data.errors
          for (const key in errors) {
            if (errors.hasOwnProperty(key)) {
              registerErrors[key] = errors[key]
            }
          }
        } else if (error.response && error.response.data.message) {
          registerErrors.general = error.response.data.message
        } else {
          registerErrors.general = 'An unexpected error occurred.'
        }
      }
    }

    return {
      name,
      email,
      password,
      password_confirmation,
      role_name,
      registerErrors,
      register
    }
  }
})
</script>

<style scoped>
.register-container {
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

input[type="text"],
input[type="email"],
input[type="password"],
select {
  width: 100%;
  padding: 10px;
  border: 1px solid #ddd;
  border-radius: 4px;
  box-sizing: border-box;
}

button {
  width: 100%;
  padding: 10px;
  background-color: #28a745;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 16px;
}

button:hover {
  background-color: #218838;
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
  .register-container {
    margin: 20px;
    padding: 15px;
  }
}
</style>
