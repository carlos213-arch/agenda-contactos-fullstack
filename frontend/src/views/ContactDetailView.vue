<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { getApiUrl } from '@/config/api'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

const contacto = ref(null)
const cargando = ref(true)
const error = ref('')
const confirmarBorrar = ref(false)
const eliminando = ref(false)

async function cargarDetalle() {
  cargando.value = true
  error.value = ''

  try {
    const API_URL = await getApiUrl()
    const response = await fetch(`${API_URL}/contactos/detalle.php?id=${route.params.id}`, {
      method: 'GET',
      headers: {
        Authorization: `Bearer ${auth.token}`
      }
    })
    const data = await response.json()

    if (response.status === 401) {
      auth.clearSession()
      router.push({ name: 'login' })
      return
    }

    if (!data.success || !data.data) {
      error.value = data.message || 'No se encontró el contacto solicitado.'
      return
    }

    contacto.value = data.data
  } catch (err) {
    error.value = err.message || 'Error al cargar el detalle del contacto.'
  } finally {
    cargando.value = false
  }
}

async function eliminarContacto() {
  eliminando.value = true
  error.value = ''

  try {
    const API_URL = await getApiUrl()
    const response = await fetch(`${API_URL}/contactos/eliminar.php`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Authorization: `Bearer ${auth.token}`
      },
      body: JSON.stringify({ id: contacto.value.id })
    })
    const data = await response.json()

    if (response.status === 401) {
      auth.clearSession()
      router.push({ name: 'login' })
      return
    }

    if (!data.success) {
      error.value = data.message || 'No se pudo eliminar el contacto.'
      return
    }

    router.push({ name: 'contactos' })
  } catch (err) {
    error.value = err.message || 'Error al eliminar el contacto.'
  } finally {
    eliminando.value = false
  }
}

onMounted(cargarDetalle)
</script>

<template>
  <section class="card form-card">
    <div class="page-header" style="margin-bottom: 1.25rem;">
      <h1 class="page-title">Detalle del contacto</h1>
      <RouterLink to="/contactos" class="btn btn-secondary btn-sm">Volver a la lista</RouterLink>
    </div>

    <div v-if="error" class="alert alert-error">{{ error }}</div>

    <div v-if="cargando" class="empty-state">Cargando información...</div>

    <div v-else-if="contacto">
      <div class="detail-layout">
        <div>
          <img
            v-if="contacto.foto"
            :src="contacto.foto"
            :alt="contacto.nombre"
            class="detail-photo"
          />
          <div v-else class="detail-photo" style="display:flex;align-items:center;justify-content:center;color:#64748b;background:#f1f5f9;">
            Sin foto
          </div>
        </div>

        <div class="detail-list">
          <div class="detail-item">
            <strong>Nombre completo</strong>
            <span>{{ contacto.nombre }} {{ contacto.apellido }}</span>
          </div>
          <div class="detail-item">
            <strong>Teléfono</strong>
            <span>{{ contacto.telefono }}</span>
          </div>
          <div class="detail-item">
            <strong>Correo electrónico</strong>
            <span>{{ contacto.email || 'No especificado' }}</span>
          </div>
          <div class="detail-item">
            <strong>Dirección</strong>
            <span>{{ contacto.direccion || 'No especificada' }}</span>
          </div>
          <div class="detail-item">
            <strong>Notas</strong>
            <span>{{ contacto.notas || 'Sin notas' }}</span>
          </div>
        </div>
      </div>

      <div
        v-if="confirmarBorrar"
        class="alert alert-error"
        style="margin-top: 1.25rem;"
      >
        <p style="margin-bottom: 0.65rem;">
          ¿Confirmas que deseas eliminar permanentemente este contacto?
        </p>
        <div style="display: flex; gap: 0.5rem;">
          <button type="button" class="btn btn-danger btn-sm" :disabled="eliminando" @click="eliminarContacto">
            {{ eliminando ? 'Eliminando...' : 'Sí, eliminar' }}
          </button>
          <button type="button" class="btn btn-secondary btn-sm" @click="confirmarBorrar = false">
            Cancelar
          </button>
        </div>
      </div>

      <div class="actions-row">
        <RouterLink :to="`/contactos/${contacto.id}/editar`" class="btn btn-primary">
          Editar contacto
        </RouterLink>
        <button type="button" class="btn btn-danger" @click="confirmarBorrar = true">
          Eliminar contacto
        </button>
      </div>
    </div>
  </section>
</template>