<template>
  <div>
    <div class="page-header">
      <h2>Dokument {{ doc?.documentNumber || '' }}</h2>
      <div class="actions" v-if="doc">
        <router-link v-if="doc.status === 'draft'" :to="`/documents/${doc.id}/edit`" class="btn btn-outline">Edytuj</router-link>
        <button v-if="doc.status === 'draft'" class="btn btn-success" @click="confirmDoc">Zatwierdź</button>
        <router-link to="/documents" class="btn btn-outline">Powrót</router-link>
      </div>
    </div>

    <div v-if="error" class="alert alert-error">{{ error }}</div>

    <div class="grid-2" v-if="doc">
      <div class="card">
        <h3 class="mb-2">Informacje</h3>
        <table>
          <tr><td><strong>Nr dokumentu</strong></td><td>{{ doc.documentNumber || '-' }}</td></tr>
          <tr><td><strong>Data</strong></td><td>{{ doc.date }}</td></tr>
          <tr><td><strong>Kontrahent</strong></td><td>{{ doc.contractorName || '-' }}</td></tr>
          <tr><td><strong>Kategoria</strong></td><td>{{ doc.category }}</td></tr>
          <tr><td><strong>Waluta</strong></td><td>{{ doc.currency }}</td></tr>
          <tr>
            <td><strong>Status</strong></td>
            <td>
              <span :class="'badge badge-' + doc.status">
                {{ doc.status === 'draft' ? 'Szkic' : 'Zatwierdzony' }}
              </span>
            </td>
          </tr>
        </table>
      </div>
      <div class="card">
        <h3 class="mb-2">Kwoty</h3>
        <table>
          <tr><td><strong>Netto</strong></td><td class="text-right">{{ formatMoney(doc.amountNet) }} {{ doc.currency }}</td></tr>
          <tr><td><strong>VAT</strong></td><td class="text-right">{{ formatMoney(doc.amountVat) }} {{ doc.currency }}</td></tr>
          <tr><td><strong>Brutto</strong></td><td class="text-right">{{ formatMoney(doc.amountGross) }} {{ doc.currency }}</td></tr>
          <tr v-if="doc.exchangeRate">
            <td><strong>Kurs NBP</strong></td>
            <td class="text-right">{{ doc.exchangeRate }}</td>
          </tr>
          <tr v-if="doc.amountPln && doc.currency !== 'PLN'">
            <td><strong>Kwota w PLN</strong></td>
            <td class="text-right">{{ formatMoney(doc.amountPln) }} PLN</td>
          </tr>
        </table>
      </div>
    </div>

    <div class="card mt-4" v-if="doc?.items?.length">
      <h3 class="mb-2">Pozycje</h3>
      <table>
        <thead>
          <tr>
            <th>Lp.</th>
            <th>Nazwa</th>
            <th class="text-right">Ilość</th>
            <th class="text-right">Cena jedn.</th>
            <th class="text-right">VAT %</th>
            <th class="text-right">Netto</th>
            <th class="text-right">Brutto</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(item, idx) in doc.items" :key="idx">
            <td>{{ idx + 1 }}</td>
            <td>{{ item.name }}</td>
            <td class="text-right">{{ item.quantity }}</td>
            <td class="text-right">{{ formatMoney(item.unitPrice) }}</td>
            <td class="text-right">{{ item.vatRate }}%</td>
            <td class="text-right">{{ formatMoney(item.netAmount || (item.quantity * item.unitPrice)) }}</td>
            <td class="text-right">{{ formatMoney(item.grossAmount || calcGross(item)) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '../services/api.js'

const route = useRoute()
const router = useRouter()
const doc = ref(null)
const error = ref('')

function formatMoney(val) {
  return parseFloat(val || 0).toLocaleString('pl-PL', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

function calcGross(item) {
  const net = parseFloat(item.quantity) * parseFloat(item.unitPrice)
  return net + net * parseFloat(item.vatRate) / 100
}

onMounted(async () => {
  try {
    const res = await api.getDocument(route.params.id)
    doc.value = res.data.data || res.data
  } catch {
    error.value = 'Błąd ładowania dokumentu'
  }
})

async function confirmDoc() {
  try {
    await api.confirmDocument(doc.value.id)
    doc.value.status = 'confirmed'
  } catch {
    alert('Błąd zatwierdzania')
  }
}
</script>
