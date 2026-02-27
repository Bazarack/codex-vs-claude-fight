<template>
  <div class="login-page">
    <div class="card login-card">
      <h1>Paragonator PL</h1>
      <p>Zaloguj się do systemu</p>

      <div v-if="error" class="alert alert-error">{{ error }}</div>

      <form @submit.prevent="handleLogin">
        <div class="form-group">
          <label>Email</label>
          <input v-model="email" type="email" required placeholder="jan@example.com" />
        </div>
        <div class="form-group">
          <label>Hasło</label>
          <input v-model="password" type="password" required placeholder="********" />
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%" :disabled="loading">
          {{ loading ? 'Logowanie...' : 'Zaloguj' }}
        </button>
      </form>

      <p class="mt-4">
        Nie masz konta?
        <router-link to="/register">Zarejestruj się</router-link>
      </p>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../store/auth.js'

const auth = useAuthStore()
const router = useRouter()

const email = ref('')
const password = ref('')
const error = ref('')
const loading = ref(false)

async function handleLogin() {
  error.value = ''
  loading.value = true
  try {
    await auth.login(email.value, password.value)
    router.push('/')
  } catch (e) {
    error.value = e.response?.data?.message || 'Błąd logowania. Sprawdź dane.'
  } finally {
    loading.value = false
  }
}
</script>
