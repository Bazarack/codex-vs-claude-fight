<template>
  <div>
    <div class="page-header">
      <h2>{{ isEdit ? 'Edycja dokumentu' : 'Nowy dokument' }}</h2>
    </div>

    <div v-if="error" class="alert alert-error">{{ error }}</div>

    <div class="card">
      <form @submit.prevent="save">
        <div class="form-row">
          <div class="form-group">
            <label>Numer dokumentu</label>
            <input v-model="form.documentNumber" type="text" placeholder="FV/2024/001" />
          </div>
          <div class="form-group">
            <label>Data *</label>
            <input v-model="form.date" type="date" required />
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>Kontrahent *</label>
            <select v-model="form.contractorId" required>
              <option value="">Wybierz kontrahenta</option>
              <option v-for="c in contractors" :key="c.id" :value="c.id">
                {{ c.name }} ({{ c.nip }})
              </option>
            </select>
          </div>
          <div class="form-group">
            <label>Kategoria *</label>
            <select v-model="form.category" required>
              <option value="">Wybierz</option>
              <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>Waluta</label>
            <select v-model="form.currency">
              <option value="PLN">PLN</option>
              <option value="EUR">EUR</option>
              <option value="USD">USD</option>
              <option value="GBP">GBP</option>
              <option value="CHF">CHF</option>
            </select>
          </div>
        </div>

        <h3 class="mb-2 mt-4">Pozycje</h3>
        <table>
          <thead>
            <tr>
              <th>Nazwa</th>
              <th>Ilość</th>
              <th>Cena jedn.</th>
              <th>VAT %</th>
              <th>Netto</th>
              <th>Brutto</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(item, idx) in form.items" :key="idx">
              <td><input v-model="item.name" type="text" required placeholder="Nazwa" /></td>
              <td><input v-model="item.quantity" type="number" step="0.001" min="0.001" required style="width:80px" /></td>
              <td><input v-model="item.unitPrice" type="number" step="0.01" min="0" required style="width:100px" /></td>
              <td>
                <select v-model="item.vatRate" style="width:80px">
                  <option value="23">23%</option>
                  <option value="8">8%</option>
                  <option value="5">5%</option>
                  <option value="0">0%</option>
                </select>
              </td>
              <td class="text-right">{{ itemNet(item) }}</td>
              <td class="text-right">{{ itemGross(item) }}</td>
              <td>
                <button type="button" class="btn btn-sm btn-danger" @click="removeItem(idx)" v-if="form.items.length > 1">X</button>
              </td>
            </tr>
          </tbody>
          <tfoot>
            <tr>
              <td colspan="4" class="text-right"><strong>Suma:</strong></td>
              <td class="text-right"><strong>{{ totalNet }}</strong></td>
              <td class="text-right"><strong>{{ totalGross }}</strong></td>
              <td></td>
            </tr>
          </tfoot>
        </table>

        <button type="button" class="btn btn-outline btn-sm mt-2" @click="addItem">Dodaj pozycję</button>

        <div class="mt-4" style="display:flex;gap:8px;justify-content:flex-end">
          <router-link to="/documents" class="btn btn-outline">Anuluj</router-link>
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

const categories = ['usługi', 'materiały', 'sprzęt', 'transport', 'wyżywienie', 'biuro', 'inne']

const form = ref({
  documentNumber: '',
  date: new Date().toISOString().slice(0, 10),
  contractorId: '',
  category: '',
  currency: 'PLN',
  items: [{ name: '', quantity: '1', unitPrice: '0', vatRate: '23' }],
})

const contractors = ref([])
const error = ref('')
const saving = ref(false)

function itemNet(item) {
  return (parseFloat(item.quantity || 0) * parseFloat(item.unitPrice || 0)).toFixed(2)
}

function itemGross(item) {
  const net = parseFloat(itemNet(item))
  return (net + net * parseFloat(item.vatRate || 0) / 100).toFixed(2)
}

const totalNet = computed(() =>
  form.value.items.reduce((s, i) => s + parseFloat(itemNet(i)), 0).toFixed(2)
)

const totalGross = computed(() =>
  form.value.items.reduce((s, i) => s + parseFloat(itemGross(i)), 0).toFixed(2)
)

function addItem() {
  form.value.items.push({ name: '', quantity: '1', unitPrice: '0', vatRate: '23' })
}

function removeItem(idx) {
  form.value.items.splice(idx, 1)
}

onMounted(async () => {
  try {
    const res = await api.getContractors(1)
    contractors.value = res.data.data || []
  } catch {
    // ignore
  }

  if (isEdit.value) {
    try {
      const res = await api.getDocument(route.params.id)
      const doc = res.data.data || res.data
      form.value = {
        documentNumber: doc.documentNumber || '',
        date: doc.date,
        contractorId: doc.contractorId || doc.contractor?.id || '',
        category: doc.category,
        currency: doc.currency,
        items: (doc.items || []).map((i) => ({
          name: i.name,
          quantity: String(i.quantity),
          unitPrice: String(i.unitPrice),
          vatRate: String(i.vatRate),
        })),
      }
      if (form.value.items.length === 0) addItem()
    } catch {
      error.value = 'Błąd ładowania dokumentu'
    }
  }
})

async function save() {
  saving.value = true
  error.value = ''
  try {
    const payload = {
      ...form.value,
      amountNet: totalNet.value,
      amountVat: (parseFloat(totalGross.value) - parseFloat(totalNet.value)).toFixed(2),
      amountGross: totalGross.value,
    }
    if (isEdit.value) {
      await api.updateDocument(route.params.id, payload)
    } else {
      await api.createDocument(payload)
    }
    router.push('/documents')
  } catch (e) {
    error.value = e.response?.data?.error || e.response?.data?.errors?.join(', ') || 'Błąd zapisu'
  } finally {
    saving.value = false
  }
}
</script>
