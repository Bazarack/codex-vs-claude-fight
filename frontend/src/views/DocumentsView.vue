<template>
  <div>
    <div class="page-header">
      <h2>Dokumenty</h2>
      <div class="actions">
        <label class="btn btn-outline">
          Import CSV
          <input type="file" accept=".csv" @change="importCsv" style="display:none" />
        </label>
        <button class="btn btn-outline" @click="exportXlsx">Eksport XLSX</button>
        <router-link to="/documents/new" class="btn btn-primary">Nowy dokument</router-link>
      </div>
    </div>

    <div v-if="message" :class="'alert alert-' + messageType">{{ message }}</div>

    <div class="filters">
      <div class="form-group">
        <label>Status</label>
        <select v-model="filters.status" @change="load">
          <option value="">Wszystkie</option>
          <option value="draft">Szkic</option>
          <option value="confirmed">Zatwierdzone</option>
        </select>
      </div>
      <div class="form-group">
        <label>Kategoria</label>
        <select v-model="filters.category" @change="load">
          <option value="">Wszystkie</option>
          <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
        </select>
      </div>
      <div class="form-group">
        <label>Sortuj</label>
        <select v-model="filters.sortBy" @change="load">
          <option value="date">Data</option>
          <option value="amountGross">Kwota brutto</option>
          <option value="createdAt">Utworzono</option>
        </select>
      </div>
      <div class="form-group">
        <label>Kierunek</label>
        <select v-model="filters.sortDir" @change="load">
          <option value="DESC">Malejąco</option>
          <option value="ASC">Rosnąco</option>
        </select>
      </div>
    </div>

    <div class="card">
      <table>
        <thead>
          <tr>
            <th>Nr</th>
            <th>Data</th>
            <th>Kontrahent</th>
            <th>Kategoria</th>
            <th class="text-right">Netto</th>
            <th class="text-right">Brutto</th>
            <th>Waluta</th>
            <th>Status</th>
            <th>Akcje</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="doc in documents" :key="doc.id">
            <td>{{ doc.documentNumber || '-' }}</td>
            <td>{{ doc.date }}</td>
            <td>{{ doc.contractorName || '-' }}</td>
            <td>{{ doc.category }}</td>
            <td class="text-right">{{ formatMoney(doc.amountNet) }}</td>
            <td class="text-right">{{ formatMoney(doc.amountGross) }}</td>
            <td>{{ doc.currency }}</td>
            <td>
              <span :class="'badge badge-' + doc.status">
                {{ doc.status === 'draft' ? 'Szkic' : 'Zatwierdzony' }}
              </span>
            </td>
            <td>
              <div class="actions">
                <router-link :to="`/documents/${doc.id}`" class="btn btn-sm btn-outline">Podgląd</router-link>
                <button
                  v-if="doc.status === 'draft'"
                  class="btn btn-sm btn-success"
                  @click="confirm(doc)"
                >Zatwierdź</button>
                <router-link
                  v-if="doc.status === 'draft'"
                  :to="`/documents/${doc.id}/edit`"
                  class="btn btn-sm btn-outline"
                >Edytuj</router-link>
                <button
                  v-if="doc.status === 'draft'"
                  class="btn btn-sm btn-danger"
                  @click="remove(doc)"
                >Usuń</button>
              </div>
            </td>
          </tr>
          <tr v-if="documents.length === 0">
            <td colspan="9" class="text-center">Brak dokumentów</td>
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

const documents = ref([])
const page = ref(1)
const totalPages = ref(1)
const message = ref('')
const messageType = ref('success')

const categories = ['usługi', 'materiały', 'sprzęt', 'transport', 'wyżywienie', 'biuro', 'inne']

const filters = ref({
  status: '',
  category: '',
  sortBy: 'date',
  sortDir: 'DESC',
})

function formatMoney(val) {
  return parseFloat(val || 0).toLocaleString('pl-PL', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

async function load() {
  try {
    const params = { page: page.value, limit: 20, ...filters.value }
    Object.keys(params).forEach((k) => { if (!params[k]) delete params[k] })
    const res = await api.getDocuments(params)
    documents.value = res.data.data || []
    totalPages.value = Math.ceil((res.data.meta?.total || 0) / (res.data.meta?.limit || 20))
  } catch {
    message.value = 'Błąd ładowania dokumentów'
    messageType.value = 'error'
  }
}

function changePage(p) {
  page.value = p
  load()
}

async function confirm(doc) {
  try {
    await api.confirmDocument(doc.id)
    doc.status = 'confirmed'
  } catch {
    alert('Błąd zatwierdzania')
  }
}

async function remove(doc) {
  if (!window.confirm(`Usunąć dokument "${doc.documentNumber || doc.id}"?`)) return
  try {
    await api.deleteDocument(doc.id)
    load()
  } catch {
    alert('Błąd usuwania')
  }
}

async function importCsv(event) {
  const file = event.target.files[0]
  if (!file) return
  message.value = ''
  try {
    const res = await api.importCsv(file)
    const d = res.data
    message.value = `Import zakończony: ${d.imported || 0} zaimportowanych, ${d.skipped || 0} pominiętych`
    messageType.value = 'success'
    load()
  } catch (e) {
    message.value = e.response?.data?.error || 'Błąd importu'
    messageType.value = 'error'
  }
  event.target.value = ''
}

async function exportXlsx() {
  try {
    const res = await api.exportDocuments(filters.value)
    const url = window.URL.createObjectURL(new Blob([res.data]))
    const a = document.createElement('a')
    a.href = url
    a.download = 'dokumenty.xlsx'
    a.click()
    window.URL.revokeObjectURL(url)
  } catch {
    alert('Błąd eksportu')
  }
}

onMounted(load)
</script>
