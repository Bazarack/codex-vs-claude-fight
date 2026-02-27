<template>
  <div class="login-page">
    <div class="card login-card">
      <h1>Paragonator PL</h1>
      <p>Utwórz nowe konto</p>

      <div v-if="error" class="alert alert-error">{{ error }}</div>
      <div v-if="success" class="alert alert-success">{{ success }}</div>

      <form @submit.prevent="handleRegister">
        <div class="form-group">
          <label>Imię i nazwisko</label>
          <input v-model="name" type="text" required placeholder="Jan Kowalski" />
        </div>
        <div class="form-group">
          <label>Email</label>
          <input v-model="email" type="email" required placeholder="jan@example.com" />
        </div>
        <div class="form-group">
          <label>Hasło</label>
          <input v-model="password" type="password" required placeholder="Min. 8 znaków" minlength="8" />
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%" :disabled="loading">
          {{ loading ? 'Rejestracja...' : 'Zarejestruj' }}
        </button>
      </form>

      <p class="mt-4">
        Masz konto?
        <router-link to="/login">Zaloguj się</router-link>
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

const name = ref('')
const email = ref('')
const password = ref('')
const error = ref('')
const success = ref('')
const loading = ref(false)

async function handleRegister() {
  error.value = ''
  success.value = ''
  loading.value = true
  try {
    await auth.register({ name: name.value, email: email.value, password: password.value })
    success.value = 'Konto utworzone! Możesz się zalogować.'
    setTimeout(() => router.push('/login'), 1500)
  } catch (e) {
    error.value = e.response?.data?.error || 'Błąd rejestracji.'
  } finally {
    loading.value = false
  }
}
</script>
