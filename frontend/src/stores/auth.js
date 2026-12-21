import { reactive } from 'vue'
import api from '../services/api'

const state = reactive({
  usuario: JSON.parse(localStorage.getItem('usuario') || 'null'),
})

export function useAuth() {
  async function login(usuario, password) {
    const { data } = await api.post('/login', { usuario, password })
    localStorage.setItem('token', data.token)
    localStorage.setItem('usuario', JSON.stringify(data.usuario))
    state.usuario = data.usuario
  }

  function logout() {
    api.post('/logout').catch(() => {})
    localStorage.removeItem('token')
    localStorage.removeItem('usuario')
    state.usuario = null
  }

  function isAuthenticated() {
    return !!localStorage.getItem('token')
  }

  return { state, login, logout, isAuthenticated }
}
