<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { getApiUrl } from '@/config/api'

const auth = useAuthStore()
const router = useRouter()

const contactos = ref([])
const busqueda = ref('')
const cargando = ref(true)
const error = ref('')
const exito = ref('')
const contactoAEliminar = ref(null)
const eliminando = ref(false)

const contactosFiltrados = computed(() => {
  const q = busqueda.value.trim().toLowerCase()
  if (!q) return contactos.value
  return contactos.value.filter((c) => {
    const texto = `${c.nombre} ${c.apellido || ''} ${c.telefono} ${c.email || ''}`.toLowerCase()
    return texto.includes(q)
  })
})

async function cargarContactos() {
  cargando.value = true
  error.value = ''

  try {
    const API_URL = await getApiUrl()
    const response = await fetch(`${API_URL}/contactos/listar.php`, {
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

    if (!data.success) {
      error.value = data.message || 'No se pudieron obtener los contactos.'
      return
    }

    contactos.value = Array.isArray(data.data) ? data.data : []
  } catch (err) {
    error.value = err.message || 'Error al conectar con el API.'
  } finally {
    cargando.value = false
  }
}

function pedirConfirmacionEliminar(contacto) {
  contactoAEliminar.value = contacto
  error.value = ''
  exito.value = ''
}

function cancelarEliminacion() {
  contactoAEliminar.value = null
}

async function confirmarEliminacion() {
  if (!contactoAEliminar.value) return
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
      body: JSON.stringify({ id: contactoAEliminar.value.id })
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

    contactos.value = contactos.value.filter((c) => c.id !== contactoAEliminar.value.id)
    exito.value = data.message || 'Contacto eliminado correctamente.'
    contactoAEliminar.value = null
  } catch (err) {
    error.value = err.message || 'Error al eliminar el contacto.'
  } finally {
    eliminando.value = false
  }
}

onMounted(cargarContactos)
</script>

<template>
  <section>
    <div class="page-header">
      <div>
        <h1 class="page-title">Mis Contactos</h1>
        <p class="subtitle">
          Mostrando contactos privados de <strong>{{ auth.usuario?.nombre_de_usuario }}</strong>
        </p>
      </div>
      <RouterLink to="/contactos/nuevo" class="btn btn-primary">
        + Nuevo contacto
      </RouterLink>
    </div>

    <div v-if="error" class="alert alert-error">{{ error }}</div>
    <div v-if="exito" class="alert alert-success">{{ exito }}</div>

    <!-- Cuadro de confirmación antes de eliminar -->
    <div
      v-if="contactoAEliminar"
      class="card"
      style="margin-bottom: 1.25rem; border-color: #fca5a5; background: #fef2f2;"
    >
      <p style="font-weight: 600; color: #991b1b; margin-bottom: 0.75rem;">
        ¿Seguro que deseas eliminar a
        "{{ contactoAEliminar.nombre }} {{ contactoAEliminar.apellido }}"? Esta acción no se puede deshacer.
      </p>
      <div style="display: flex; gap: 0.6rem; flex-wrap: wrap;">
        <button
          type="button"
          class="btn btn-danger btn-sm"
          :disabled="eliminando"
          @click="confirmarEliminacion"
        >
          {{ eliminando ? 'Eliminando...' : 'Sí, eliminar contacto' }}
        </button>
        <button
          type="button"
          class="btn btn-secondary btn-sm"
          :disabled="eliminando"
          @click="cancelarEliminacion"
        >
          Cancelar
        </button>
      </div>
    </div>

    <div class="toolbar">
      <input
        v-model="busqueda"
        type="search"
        placeholder="Buscar por nombre, teléfono o correo..."
      />
    </div>

    <div v-if="cargando" class="card empty-state">
      Cargando contactos...
    </div>

    <div v-else-if="contactosFiltrados.length === 0" class="card empty-state">
      <p style="margin-bottom: 0.75rem;">
        {{ contactos.length === 0 ? 'Aún no tienes contactos registrados.' : 'No hay resultados para tu búsqueda.' }}
      </p>
      <RouterLink v-if="contactos.length === 0" to="/contactos/nuevo" class="btn btn-primary btn-sm">
        Crear mi primer contacto
      </RouterLink>
    </div>

    <div v-else class="contacts-grid">
      <article v-for="contacto in contactosFiltrados" :key="contacto.id" class="contact-card">
        <img
          v-if="contacto.foto"
          :src="contacto.foto"
          :alt="contacto.nombre"
          class="contact-photo"
        />
        <div v-else class="contact-photo" style="display:flex;align-items:center;justify-content:center;color:#64748b;">
          Sin foto
        </div>

        <div class="contact-body">
          <h2 class="contact-name">
            {{ contacto.nombre }} {{ contacto.apellido }}
          </h2>
          <p class="contact-meta"><strong>Tel:</strong> {{ contacto.telefono }}</p>
          <p v-if="contacto.email" class="contact-meta"><strong>Email:</strong> {{ contacto.email }}</p>
        </div>

        <div class="contact-actions">
          <RouterLink :to="`/contactos/${contacto.id}`" class="btn btn-secondary btn-sm">
            Ver detalle
          </RouterLink>
          <RouterLink :to="`/contactos/${contacto.id}/editar`" class="btn btn-primary btn-sm">
            Editar
          </RouterLink>
          <button
            type="button"
            class="btn btn-danger btn-sm"
            @click="pedirConfirmacionEliminar(contacto)"
          >
            Eliminar
          </button>
        </div>
      </article>
    </div>
  </section>
</template>