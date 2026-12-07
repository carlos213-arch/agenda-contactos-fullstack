import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { getApiUrl } from '@/config/api'

export const useAuthStore = defineStore('auth', () => {
  const token = ref(localStorage.getItem('agenda_token') || '')
  const usuario = ref(
    (() => {
      try {
        const saved = localStorage.getItem('agenda_usuario')
        return saved ? JSON.parse(saved) : null
      } catch {
        return null
      }
    })()
  )

  const isAuthenticated = computed(() => Boolean(token.value))

  function setSession(newToken, userData) {
    token.value = newToken
    usuario.value = userData
    localStorage.setItem('agenda_token', newToken)
    localStorage.setItem('agenda_usuario', JSON.stringify(userData))
  }

  function updateUser(userData) {
    usuario.value = { ...(usuario.value || {}), ...userData }
    localStorage.setItem('agenda_usuario', JSON.stringify(usuario.value))
  }

  function clearSession() {
    token.value = ''
    usuario.value = null
    localStorage.removeItem('agenda_token')
    localStorage.removeItem('agenda_usuario')
  }

  async function login(nombre_de_usuario, password) {
    const API_URL = await getApiUrl()
    const response = await fetch(`${API_URL}/auth/login.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ nombre_de_usuario, password })
    })
    const data = await response.json()
    if (!data.success) {
      throw new Error(data.message || 'Usuario o clave incorrectos.')
    }
    setSession(data.token, data.usuario)
    return data
  }

  async function fetchPerfil() {
    if (!token.value) return null
    const API_URL = await getApiUrl()
    const response = await fetch(`${API_URL}/auth/perfil.php`, {
      method: 'GET',
      headers: { Authorization: `Bearer ${token.value}` }
    })
    const data = await response.json()
    if (response.status === 401 || !data.success) {
      if (response.status === 401) clearSession()
      throw new Error(data.message || 'No se pudo obtener el perfil.')
    }
    updateUser(data.data)
    return data.data
  }

  async function logout() {
    if (token.value) {
      try {
        const API_URL = await getApiUrl()
        await fetch(`${API_URL}/auth/logout.php`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Authorization: `Bearer ${token.value}`
          },
          body: JSON.stringify({})
        })
      } catch {
        // Si falla la red, igual se limpia la sesión local
      }
    }
    clearSession()
  }

  return {
    token,
    usuario,
    isAuthenticated,
    setSession,
    updateUser,
    clearSession,
    login,
    fetchPerfil,
    logout
  }
})