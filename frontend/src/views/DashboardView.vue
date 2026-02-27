<template>
  <div>
    <div class="page-header">
      <h2>Dashboard</h2>
      <div class="filters">
        <div class="form-group">
          <label>Rok</label>
          <select v-model="year" @change="loadData">
            <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
          </select>
        </div>
        <div class="form-group">
          <label>Miesiąc (kategorie)</label>
          <select v-model="month" @change="loadCategories">
            <option v-for="m in 12" :key="m" :value="m">{{ monthName(m) }}</option>
          </select>
        </div>
        <button class="btn btn-outline" @click="exportReport">Eksport XLSX</button>
      </div>
    </div>

    <div class="grid-3 mb-4">
      <div class="card stat-card">
        <div class="value">{{ formatMoney(totalYear) }}</div>
        <div class="label">Wydatki w {{ year }} roku</div>
      </div>
      <div class="card stat-card">
        <div class="value">{{ formatMoney(totalMonth) }}</div>
        <div class="label">Wydatki w {{ monthName(month) }}</div>
      </div>
      <div class="card stat-card">
        <div class="value">{{ categorySummary.length }}</div>
        <div class="label">Kategorie w miesiącu</div>
      </div>
    </div>

    <div class="grid-2">
      <div class="card">
        <h3 class="mb-2">Wydatki miesięczne</h3>
        <table>
          <thead>
            <tr>
              <th>Miesiąc</th>
              <th class="text-right">Kwota brutto</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in monthlySummary" :key="item.month">
              <td>{{ monthName(item.month) }}</td>
              <td class="text-right">{{ formatMoney(item.totalGross || item.total) }} PLN</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="card">
        <h3 class="mb-2">Kategorie - {{ monthName(month) }}</h3>
        <table>
          <thead>
            <tr>
              <th>Kategoria</th>
              <th class="text-right">Kwota brutto</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in categorySummary" :key="item.category">
              <td>{{ item.category }}</td>
              <td class="text-right">{{ formatMoney(item.totalGross || item.total) }} PLN</td>
            </tr>
            <tr v-if="categorySummary.length === 0">
              <td colspan="2" class="text-center">Brak danych</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import api from '../services/api.js'

const currentYear = new Date().getFullYear()
const year = ref(currentYear)
const month = ref(new Date().getMonth() + 1)

const years = Array.from({ length: 5 }, (_, i) => currentYear - i)

const monthlySummary = ref([])
const categorySummary = ref([])

const totalYear = computed(() =>
  monthlySummary.value.reduce((sum, m) => sum + parseFloat(m.totalGross || m.total || 0), 0)
)

const totalMonth = computed(() => {
  const m = monthlySummary.value.find((i) => i.month === month.value)
  return m ? parseFloat(m.totalGross || m.total || 0) : 0
})

const monthNames = [
  '', 'Styczeń', 'Luty', 'Marzec', 'Kwiecień', 'Maj', 'Czerwiec',
  'Lipiec', 'Sierpień', 'Wrzesień', 'Październik', 'Listopad', 'Grudzień',
]

function monthName(m) {
  return monthNames[m] || m
}

function formatMoney(val) {
  return parseFloat(val || 0).toLocaleString('pl-PL', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })
}

async function loadData() {
  try {
    const res = await api.getMonthlySummary(year.value)
    monthlySummary.value = res.data.data || res.data || []
  } catch {
    monthlySummary.value = []
  }
  loadCategories()
}

async function loadCategories() {
  try {
    const res = await api.getCategorySummary(year.value, month.value)
    categorySummary.value = res.data.data || res.data || []
  } catch {
    categorySummary.value = []
  }
}

async function exportReport() {
  try {
    const res = await api.exportMonthlyReport(year.value, month.value)
    const url = window.URL.createObjectURL(new Blob([res.data]))
    const a = document.createElement('a')
    a.href = url
    a.download = `raport_${year.value}_${month.value}.xlsx`
    a.click()
    window.URL.revokeObjectURL(url)
  } catch {
    alert('Błąd eksportu')
  }
}

onMounted(loadData)
</script>
