import { defineStore } from 'pinia'
import api from '../services/api.js'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    token: localStorage.getItem('token') || null,
    user: JSON.parse(localStorage.getItem('user') || 'null'),
  }),

  getters: {
    isAuthenticated: (state) => !!state.token,
    isAdmin: (state) => state.user?.roles?.includes('ROLE_ADMIN') || false,
    userName: (state) => state.user?.name || '',
  },

  actions: {
    async login(email, password) {
      const response = await api.login(email, password)
      this.token = response.data.token
      localStorage.setItem('token', this.token)

      // Decode JWT to get user info
      const payload = JSON.parse(atob(this.token.split('.')[1]))
      this.user = {
        email: payload.username || email,
        roles: payload.roles || ['ROLE_USER'],
        name: payload.name || email,
      }
      localStorage.setItem('user', JSON.stringify(this.user))
    },

    async register(data) {
      const response = await api.register(data)
      return response.data
    },

    logout() {
      this.token = null
      this.user = null
      localStorage.removeItem('token')
      localStorage.removeItem('user')
    },
  },
})
