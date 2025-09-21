<script setup lang="ts">
import { watchEffect } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from './stores/auth'

const authStore = useAuthStore()
const router = useRouter()

watchEffect(() => {
  authStore.isLoggedIn
  authStore.user
})
</script>

<template>
  <div id="app">
    <nav class="navbar">
      <router-link to="/home" class="nav-brand">Talk Proposals</router-link>
      <div class="nav-links">
        <router-link to="/login" v-if="!authStore.isLoggedIn" class="nav-item">Login</router-link>
        <router-link to="/register" v-if="!authStore.isLoggedIn" class="nav-item"
          >Register</router-link
        >
        <router-link to="/speaker-dashboard" v-if="authStore.isLoggedIn && authStore.user && authStore.user.role?.name === 'Speaker'" class="nav-item"
          >My Proposals</router-link
        >
        <router-link to="/reviewer-dashboard" v-if="authStore.isLoggedIn && authStore.user && authStore.user.role?.name === 'Reviewer'" class="nav-item"
          >Review Proposals</router-link
        >
        <router-link to="/admin-dashboard" v-if="authStore.isLoggedIn && authStore.user && authStore.user.role?.name === 'Administrator'" class="nav-item"
          >Admin Dashboard</router-link
        >
        <button @click="authStore.logout()" v-if="authStore.isLoggedIn" class="nav-item logout-button">Logout</button>
      </div>
    </nav>
    <router-view />
  </div>
</template>

<style>

body {
  font-family: Arial, sans-serif;
  margin: 0;
  padding: 0;
  background-color: #f4f4f4;
}

.navbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  background-color: #333;
  padding: 10px 20px;
  color: white;
}

.nav-brand {
  color: white;
  text-decoration: none;
  font-size: 1.5em;
  font-weight: bold;
}

.nav-links {
  display: flex;
  gap: 15px;
}

.nav-item {
  color: white;
  text-decoration: none;
  padding: 8px 12px;
  border-radius: 4px;
  transition: background-color 0.3s ease;
}

.nav-item:hover {
  background-color: #555;
}

.logout-button {
  background-color: #dc3545;
  border: none;
  cursor: pointer;
}

.logout-button:hover {
  background-color: #c82333;
}

@media (max-width: 768px) {
  .navbar {
    flex-direction: column;
    align-items: flex-start;
  }

  .nav-links {
    flex-direction: column;
    width: 100%;
    margin-top: 10px;
  }

  .nav-item {
    text-align: left;
    width: 100%;
    padding: 10px;
  }

  .nav-brand {
    margin-bottom: 10px;
  }
}
</style>
