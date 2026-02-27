<template>
  <div class="page">
    <header class="header">
      <div>
        <h1>Paragonator PL</h1>
        <p>Zarzadzanie paragony/faktury + API PL</p>
      </div>
      <button v-if="auth.user" class="btn outline" @click="logout">Wyloguj</button>
    </header>

    <section v-if="!auth.user" class="card auth-grid">
      <div>
        <h2>Logowanie</h2>
        <input v-model="loginForm.email" placeholder="email" />
        <input v-model="loginForm.password" type="password" placeholder="haslo" />
        <button class="btn" @click="login">Zaloguj</button>
      </div>
      <div>
        <h2>Rejestracja</h2>
        <input v-model="registerForm.email" placeholder="email" />
        <input v-model="registerForm.password" type="password" placeholder="haslo (min 8)" />
        <button class="btn" @click="register">Utworz konto</button>
      </div>
    </section>

    <template v-else>
      <section class="card kpi-grid">
        <div>
          <h3>Dashboard ({{ dashboard.month }})</h3>
          <strong>{{ dashboard.totalGross }} PLN</strong>
        </div>
        <div>
          <h3>Kategorie</h3>
          <ul>
            <li v-for="row in dashboard.categories" :key="row.category">
              {{ row.category }}: {{ row.value }} PLN
            </li>
          </ul>
        </div>
      </section>

      <section class="grid-2">
        <div class="card">
          <h2>Kontrahenci</h2>
          <div class="row">
            <input v-model="contractorForm.nip" placeholder="NIP" />
            <button class="btn outline" @click="lookupNip">Uzupelnij z API</button>
          </div>
          <input v-model="contractorForm.name" placeholder="Nazwa" />
          <input v-model="contractorForm.regon" placeholder="REGON" />
          <input v-model="contractorForm.address" placeholder="Adres" />
          <button class="btn" @click="createContractor">Dodaj kontrahenta</button>

          <ul class="list">
            <li v-for="c in contractors" :key="c.id">
              <div>
                <strong>{{ c.name }}</strong>
                <div>{{ c.nip }} | VAT: {{ c.vatStatus || 'brak' }}</div>
              </div>
            </li>
          </ul>
        </div>

        <div class="card">
          <h2>Dokumenty</h2>
          <input v-model="documentForm.documentDate" type="date" />
          <select v-model="documentForm.contractorId">
            <option disabled value="">Wybierz kontrahenta</option>
            <option v-for="c in contractors" :key="c.id" :value="c.id">{{ c.name }}</option>
          </select>
          <div class="row-3">
            <input v-model="documentForm.currency" placeholder="Waluta" />
            <input v-model="documentForm.category" placeholder="Kategoria" />
            <select v-model="documentForm.status">
              <option value="draft">draft</option>
              <option value="confirmed">confirmed</option>
            </select>
          </div>
          <div class="row-3">
            <input v-model="documentForm.item.name" placeholder="Pozycja" />
            <input v-model.number="documentForm.item.quantity" type="number" step="0.01" placeholder="Ilosc" />
            <input v-model.number="documentForm.item.unitPriceNet" type="number" step="0.01" placeholder="Cena netto" />
          </div>
          <input v-model.number="documentForm.item.vatRate" type="number" step="0.01" placeholder="VAT %" />
          <button class="btn" @click="createDocument">Dodaj dokument</button>

          <div class="row">
            <button class="btn outline" @click="downloadDocumentsXlsx">Eksport XLSX</button>
            <button class="btn outline" @click="downloadMonthlyXlsx">Raport miesieczny XLSX</button>
          </div>
          <div class="row">
            <input type="file" @change="onFileChange" accept=".csv" />
            <button class="btn outline" @click="importCsv">Import CSV</button>
          </div>

          <ul class="list">
            <li v-for="d in documents" :key="d.id">
              <div>
                <strong>{{ d.documentDate }} | {{ d.category }}</strong>
                <div>{{ d.contractor.name }} | {{ d.grossAmount }} {{ d.currency }} ({{ d.plnGrossAmount }} PLN)</div>
              </div>
            </li>
          </ul>
        </div>
      </section>
    </template>

    <p v-if="error" class="error">{{ error }}</p>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import api from './services/api'

const auth = reactive({ user: null })
const error = ref('')
const contractors = ref([])
const documents = ref([])
const dashboard = reactive({ month: '', totalGross: '0.00', categories: [] })
const csvFile = ref(null)

const loginForm = reactive({ email: '', password: '' })
const registerForm = reactive({ email: '', password: '' })

const contractorForm = reactive({ nip: '', regon: '', name: '', address: '' })
const documentForm = reactive({
  documentDate: new Date().toISOString().slice(0, 10),
  contractorId: '',
  currency: 'PLN',
  category: 'inne',
  status: 'draft',
  item: { name: 'Pozycja', quantity: 1, unitPriceNet: 0, vatRate: 23 }
})

const loadAll = async () => {
  try {
    const [cRes, dRes, dashRes] = await Promise.all([
      api.get('/api/contractors?limit=100'),
      api.get('/api/documents?limit=100'),
      api.get('/api/dashboard/summary')
    ])

    contractors.value = cRes.data.data
    documents.value = dRes.data.data
    Object.assign(dashboard, dashRes.data.data)
    error.value = ''
  } catch (e) {
    error.value = e.response?.data?.error || e.message
  }
}

const me = async () => {
  if (!localStorage.getItem('token')) return
  try {
    const res = await api.get('/api/auth/me')
    auth.user = res.data.user
    await loadAll()
  } catch {
    localStorage.removeItem('token')
  }
}

const login = async () => {
  try {
    const res = await api.post('/api/auth/login', loginForm)
    localStorage.setItem('token', res.data.token)
    auth.user = res.data.user
    await loadAll()
  } catch (e) {
    error.value = e.response?.data?.error || 'Logowanie nieudane'
  }
}

const register = async () => {
  try {
    await api.post('/api/auth/register', registerForm)
    loginForm.email = registerForm.email
    loginForm.password = registerForm.password
    await login()
  } catch (e) {
    error.value = e.response?.data?.error || 'Rejestracja nieudana'
  }
}

const logout = async () => {
  try {
    await api.post('/api/auth/logout')
  } catch {}
  localStorage.removeItem('token')
  auth.user = null
}

const lookupNip = async () => {
  try {
    const res = await api.get(`/api/contractors/lookup/${contractorForm.nip}`)
    Object.assign(contractorForm, {
      ...contractorForm,
      name: res.data.data.name || contractorForm.name,
      regon: res.data.data.regon || contractorForm.regon,
      address: res.data.data.address || contractorForm.address
    })
  } catch (e) {
    error.value = e.response?.data?.error || 'Lookup NIP nieudany'
  }
}

const createContractor = async () => {
  try {
    await api.post('/api/contractors', contractorForm)
    contractorForm.nip = ''
    contractorForm.regon = ''
    contractorForm.name = ''
    contractorForm.address = ''
    await loadAll()
  } catch (e) {
    error.value = e.response?.data?.error || 'Nie mozna dodac kontrahenta'
  }
}

const createDocument = async () => {
  try {
    await api.post('/api/documents', {
      documentDate: documentForm.documentDate,
      contractorId: Number(documentForm.contractorId),
      currency: documentForm.currency,
      category: documentForm.category,
      status: documentForm.status,
      items: [documentForm.item]
    })
    await loadAll()
  } catch (e) {
    error.value = e.response?.data?.error || 'Nie mozna dodac dokumentu'
  }
}

const onFileChange = (event) => {
  csvFile.value = event.target.files[0] || null
}

const importCsv = async () => {
  if (!csvFile.value) return
  const formData = new FormData()
  formData.append('file', csvFile.value)

  try {
    await api.post('/api/import/csv', formData, {
      headers: { 'Content-Type': 'multipart/form-data' }
    })
    await loadAll()
  } catch (e) {
    error.value = e.response?.data?.error || 'Import CSV nieudany'
  }
}

const download = async (url, fileName) => {
  const res = await api.get(url, { responseType: 'blob' })
  const href = URL.createObjectURL(res.data)
  const link = document.createElement('a')
  link.href = href
  link.download = fileName
  document.body.appendChild(link)
  link.click()
  link.remove()
  URL.revokeObjectURL(href)
}

const downloadDocumentsXlsx = async () => {
  try {
    await download('/api/export/documents.xlsx', 'documents.xlsx')
  } catch (e) {
    error.value = e.response?.data?.error || 'Eksport nieudany'
  }
}

const downloadMonthlyXlsx = async () => {
  try {
    await download('/api/export/monthly-report.xlsx', 'monthly-report.xlsx')
  } catch (e) {
    error.value = e.response?.data?.error || 'Eksport raportu nieudany'
  }
}

onMounted(me)
</script>

<style>
:root {
  --bg: linear-gradient(120deg, #f4f2ec, #d8e0d9);
  --card: #ffffffcc;
  --ink: #1a1f26;
  --brand: #1f6e5a;
  --brand-2: #d18f2c;
  --danger: #b3261e;
}

* {
  box-sizing: border-box;
  font-family: 'IBM Plex Sans', 'Segoe UI', sans-serif;
}

body {
  margin: 0;
  color: var(--ink);
  background: var(--bg);
}

.page {
  max-width: 1200px;
  margin: 0 auto;
  padding: 1rem;
}

.header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1rem;
}

.card {
  background: var(--card);
  border: 1px solid #ccd4cf;
  border-radius: 14px;
  padding: 1rem;
  backdrop-filter: blur(6px);
}

.grid-2 {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem;
}

.kpi-grid {
  display: grid;
  grid-template-columns: 1fr 2fr;
  gap: 1rem;
  margin-bottom: 1rem;
}

.auth-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem;
}

.list {
  list-style: none;
  padding: 0;
  margin: 1rem 0 0;
  display: grid;
  gap: 0.5rem;
}

.list li {
  background: #f7f9f8;
  border: 1px solid #dde4e0;
  border-radius: 8px;
  padding: 0.5rem;
}

input,
select {
  width: 100%;
  margin-bottom: 0.5rem;
  padding: 0.55rem;
  border: 1px solid #c2cbc6;
  border-radius: 8px;
  background: #fff;
}

.row {
  display: flex;
  gap: 0.5rem;
  align-items: center;
}

.row-3 {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.5rem;
}

.btn {
  padding: 0.55rem 0.8rem;
  border: 0;
  border-radius: 8px;
  background: var(--brand);
  color: #fff;
  cursor: pointer;
}

.btn.outline {
  border: 1px solid var(--brand);
  background: #fff;
  color: var(--brand);
}

.error {
  margin-top: 1rem;
  padding: 0.75rem;
  border-radius: 8px;
  background: #fde8e6;
  color: var(--danger);
}

@media (max-width: 900px) {
  .grid-2,
  .kpi-grid,
  .auth-grid {
    grid-template-columns: 1fr;
  }
}
</style>
