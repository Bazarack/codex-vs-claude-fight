<template>
  <div v-if="!auth.isAuthenticated">
    <router-view />
  </div>
  <div v-else class="app-container">
    <aside class="sidebar">
      <h1>Paragonator PL</h1>
      <nav>
        <router-link to="/">Dashboard</router-link>
        <router-link to="/documents">Dokumenty</router-link>
        <router-link to="/contractors">Kontrahenci</router-link>
      </nav>
      <div class="user-info">
        {{ auth.userName }}<br />
        <button class="logout-btn" @click="logout">Wyloguj</button>
      </div>
    </aside>
    <main class="main-content">
      <router-view />
    </main>
  </div>
</template>

<script setup>
import { useAuthStore } from './store/auth.js'
import { useRouter } from 'vue-router'

const auth = useAuthStore()
const router = useRouter()

function logout() {
  auth.logout()
  router.push('/login')
}
</script>
