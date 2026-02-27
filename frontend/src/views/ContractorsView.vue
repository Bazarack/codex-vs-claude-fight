<template>
  <div>
    <div class="page-header">
      <h2>Kontrahenci</h2>
      <router-link to="/contractors/new" class="btn btn-primary">Dodaj kontrahenta</router-link>
    </div>

    <div v-if="error" class="alert alert-error">{{ error }}</div>

    <div class="card">
      <table>
        <thead>
          <tr>
            <th>NIP</th>
            <th>Nazwa</th>
            <th>Adres</th>
            <th>REGON</th>
            <th>Status VAT</th>
            <th>Akcje</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="c in contractors" :key="c.id">
            <td>{{ c.nip }}</td>
            <td>{{ c.name }}</td>
            <td>{{ c.address || '-' }}</td>
            <td>{{ c.regon || '-' }}</td>
            <td>
              <span v-if="c.vatStatus" :class="'badge badge-' + (c.vatStatus === 'active' ? 'active' : 'inactive')">
                {{ c.vatStatus }}
              </span>
              <span v-else>-</span>
            </td>
            <td>
              <div class="actions">
                <button class="btn btn-sm btn-outline" @click="verifyVat(c)" :disabled="c.verifying">
                  {{ c.verifying ? '...' : 'Sprawdź VAT' }}
                </button>
                <router-link :to="`/contractors/${c.id}/edit`" class="btn btn-sm btn-outline">Edytuj</router-link>
                <button class="btn btn-sm btn-danger" @click="remove(c)">Usuń</button>
              </div>
            </td>
          </tr>
          <tr v-if="contractors.length === 0">
            <td colspan="6" class="text-center">Brak kontrahentów</td>
          </tr>
        </tbody>
      </table>

      <div class="pagination" v-if="totalPages > 1">
        <button class="btn btn-sm btn-outline" :disabled="page <= 1" @click="changePage(page - 1)">Poprzednia</button>
        <span>{{ page }} / {{ totalPages }}</span>
        <button class="btn btn-sm btn-outline" :disabled="page >= totalPages" @click="changePage(page + 1)">Następna</button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '../services/api.js'

const contractors = ref([])
const page = ref(1)
const totalPages = ref(1)
const error = ref('')

async function load() {
  try {
    const res = await api.getContractors(page.value)
    contractors.value = (res.data.data || []).map((c) => ({ ...c, verifying: false }))
    totalPages.value = Math.ceil((res.data.meta?.total || 0) / (res.data.meta?.limit || 20))
  } catch {
    error.value = 'Błąd ładowania kontrahentów'
  }
}

function changePage(p) {
  page.value = p
  load()
}

async function verifyVat(c) {
  c.verifying = true
  try {
    const res = await api.verifyVat(c.id)
    c.vatStatus = res.data.status || res.data.vatStatus
  } catch {
    alert('Błąd weryfikacji VAT')
  } finally {
    c.verifying = false
  }
}

async function remove(c) {
  if (!confirm(`Usunąć kontrahenta "${c.name}"?`)) return
  try {
    await api.deleteContractor(c.id)
    load()
  } catch {
    alert('Błąd usuwania')
  }
}

onMounted(load)
</script>
