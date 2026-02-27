import axios from 'axios'

const api = axios.create({
  baseURL: '/api',
  headers: {
    'Content-Type': 'application/json',
  },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      localStorage.removeItem('token')
      localStorage.removeItem('user')
      window.location.href = '/login'
    }
    return Promise.reject(error)
  }
)

export default {
  // Auth
  login(email, password) {
    return api.post('/login', { username: email, password })
  },
  register(data) {
    return api.post('/register', data)
  },

  // Contractors
  getContractors(page = 1) {
    return api.get('/contractors', { params: { page } })
  },
  getContractor(id) {
    return api.get(`/contractors/${id}`)
  },
  createContractor(data) {
    return api.post('/contractors', data)
  },
  updateContractor(id, data) {
    return api.put(`/contractors/${id}`, data)
  },
  deleteContractor(id) {
    return api.delete(`/contractors/${id}`)
  },
  fetchGus(nip) {
    return api.post('/contractors/fetch-gus', { nip })
  },
  verifyVat(id) {
    return api.post(`/contractors/${id}/verify-vat`)
  },

  // Documents
  getDocuments(params = {}) {
    return api.get('/documents', { params })
  },
  getDocument(id) {
    return api.get(`/documents/${id}`)
  },
  createDocument(data) {
    return api.post('/documents', data)
  },
  updateDocument(id, data) {
    return api.put(`/documents/${id}`, data)
  },
  deleteDocument(id) {
    return api.delete(`/documents/${id}`)
  },
  confirmDocument(id) {
    return api.patch(`/documents/${id}/confirm`)
  },
  importCsv(file) {
    const formData = new FormData()
    formData.append('file', file)
    return api.post('/documents/import-csv', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
  },
  exportDocuments(params = {}) {
    return api.get('/documents/export/xlsx', {
      params,
      responseType: 'blob',
    })
  },
  exportMonthlyReport(year, month) {
    return api.get('/documents/export/monthly-report', {
      params: { year, month },
      responseType: 'blob',
    })
  },

  // Dashboard
  getMonthlySummary(year) {
    return api.get('/dashboard/monthly-summary', { params: { year } })
  },
  getCategorySummary(year, month) {
    return api.get('/dashboard/category-summary', { params: { year, month } })
  },
}
