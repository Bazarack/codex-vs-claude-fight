<template>
  <div>
    <div class="page-header">
      <h2>{{ isEdit ? 'Edycja kontrahenta' : 'Nowy kontrahent' }}</h2>
    </div>

    <div v-if="error" class="alert alert-error">{{ error }}</div>

    <div class="card">
      <form @submit.prevent="save">
        <div class="form-row">
          <div class="form-group">
            <label>NIP *</label>
            <div style="display:flex;gap:8px">
              <input v-model="form.nip" type="text" required maxlength="10" placeholder="1234567890" style="flex:1" />
              <button type="button" class="btn btn-outline" @click="fetchFromGus" :disabled="fetchingGus">
                {{ fetchingGus ? 'Pobieranie...' : 'Pobierz z GUS' }}
              </button>
            </div>
          </div>
          <div class="form-group">
            <label>REGON</label>
            <input v-model="form.regon" type="text" maxlength="14" placeholder="123456789" />
          </div>
        </div>

        <div class="form-group">
          <label>Nazwa firmy *</label>
          <input v-model="form.name" type="text" required placeholder="Firma Sp. z o.o." />
        </div>

        <div class="form-group">
          <label>Adres</label>
          <input v-model="form.address" type="text" placeholder="ul. Przykładowa 1, 00-001 Warszawa" />
        </div>

        <div style="display:flex;gap:8px;justify-content:flex-end">
          <router-link to="/contractors" class="btn btn-outline">Anuluj</router-link>
          <button type="submit" class="btn btn-primary" :disabled="saving">
            {{ saving ? 'Zapisywanie...' : 'Zapisz' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '../services/api.js'

const route = useRoute()
const router = useRouter()

const isEdit = computed(() => !!route.params.id)

const form = ref({ nip: '', regon: '', name: '', address: '' })
const error = ref('')
const saving = ref(false)
const fetchingGus = ref(false)

onMounted(async () => {
  if (isEdit.value) {
    try {
      const res = await api.getContractor(route.params.id)
      const c = res.data.data || res.data
      form.value = { nip: c.nip, regon: c.regon || '', name: c.name, address: c.address || '' }
    } catch {
      error.value = 'Błąd ładowania kontrahenta'
    }
  }
})

async function fetchFromGus() {
  if (!form.value.nip || form.value.nip.length < 10) {
    error.value = 'Podaj poprawny NIP (10 cyfr)'
    return
  }
  fetchingGus.value = true
  error.value = ''
  try {
    const res = await api.fetchGus(form.value.nip)
    const data = res.data.data || res.data
    if (data) {
      form.value.name = data.name || form.value.name
      form.value.regon = data.regon || form.value.regon
      form.value.address = data.address || form.value.address
    }
  } catch (e) {
    error.value = e.response?.data?.error || 'Nie udało się pobrać danych z GUS'
  } finally {
    fetchingGus.value = false
  }
}

async function save() {
  saving.value = true
  error.value = ''
  try {
    if (isEdit.value) {
      await api.updateContractor(route.params.id, form.value)
    } else {
      await api.createContractor(form.value)
    }
    router.push('/contractors')
  } catch (e) {
    error.value = e.response?.data?.error || e.response?.data?.errors?.join(', ') || 'Błąd zapisu'
  } finally {
    saving.value = false
  }
}
</script>
