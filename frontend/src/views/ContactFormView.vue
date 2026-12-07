<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { getApiUrl } from '@/config/api'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

const esEdicion = computed(() => Boolean(route.params.id))

const nombre = ref('')
const apellido = ref('')
const telefono = ref('')
const email = ref('')
const direccion = ref('')
const notas = ref('')
const fotoFile = ref(null)
const fotoActual = ref('')
const previewUrl = ref('')

const cargandoDatos = ref(false)
const guardando = ref(false)
const error = ref('')
const exito = ref('')

const TIPOS_PERMITIDOS = ['image/jpeg', 'image/png', 'image/webp']

function onFileChange(event) {
  error.value = ''
  const file = event.target.files?.[0] || null

  if (!file) {
    fotoFile.value = null
    previewUrl.value = ''
    return
  }

  if (!TIPOS_PERMITIDOS.includes(file.type)) {
    error.value = 'Formato de imagen no válido. Solo se permite JPG, PNG o WEBP.'
    event.target.value = ''
    fotoFile.value = null
    previewUrl.value = ''
    return
  }

  if (file.size > 5 * 1024 * 1024) {
    error.value = 'La imagen no debe superar los 5 MB.'
    event.target.value = ''
    fotoFile.value = null
    previewUrl.value = ''
    return
  }

  fotoFile.value = file
  previewUrl.value = URL.createObjectURL(file)
}

async function cargarContactoParaEditar() {
  if (!esEdicion.value) return
  cargandoDatos.value = true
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
      error.value = data.message || 'No se pudo cargar el contacto.'
      return
    }

    const c = data.data
    nombre.value = c.nombre || ''
    apellido.value = c.apellido || ''
    telefono.value = c.telefono || ''
    email.value = c.email || ''
    direccion.value = c.direccion || ''
    notas.value = c.notas || ''
    fotoActual.value = c.foto || ''
  } catch (err) {
    error.value = err.message || 'Error al obtener los datos del contacto.'
  } finally {
    cargandoDatos.value = false
  }
}

function validarFormulario() {
  if (!nombre.value.trim()) {
    return 'El nombre es obligatorio.'
  }
  if (!telefono.value.trim()) {
    return 'El teléfono es obligatorio.'
  }
  if (!/^[0-9+\-\s()]{7,20}$/.test(telefono.value.trim())) {
    return 'El teléfono debe contener entre 7 y 20 caracteres numéricos válidos.'
  }
  if (email.value.trim() && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
    return 'El formato del correo electrónico no es válido.'
  }
  if (!esEdicion.value && !fotoFile.value) {
    return 'La fotografía del contacto es obligatoria al crear.'
  }
  return ''
}

async function guardarContacto() {
  error.value = ''
  exito.value = ''

  const mensajeError = validarFormulario()
  if (mensajeError) {
    error.value = mensajeError
    return
  }

  guardando.value = true
  try {
    const API_URL = await getApiUrl()
    const formData = new FormData()

    if (esEdicion.value) {
      formData.append('id', String(route.params.id))
    }

    formData.append('nombre', nombre.value.trim())
    formData.append('apellido', apellido.value.trim())
    formData.append('telefono', telefono.value.trim())
    formData.append('email', email.value.trim())
    formData.append('direccion', direccion.value.trim())
    formData.append('notas', notas.value.trim())

    if (fotoFile.value) {
      formData.append('foto', fotoFile.value)
    }

    const endpoint = esEdicion.value ? 'actualizar.php' : 'crear.php'
    const response = await fetch(`${API_URL}/contactos/${endpoint}`, {
      method: 'POST',
      headers: {
        Authorization: `Bearer ${auth.token}`
      },
      body: formData
    })
    const data = await response.json()

    if (response.status === 401) {
      auth.clearSession()
      router.push({ name: 'login' })
      return
    }

    if (!data.success) {
      error.value = data.message || 'No se pudo guardar el contacto.'
      return
    }

    exito.value = data.message || 'Operación realizada correctamente.'
    setTimeout(() => {
      router.push({ name: 'contactos' })
    }, 900)
  } catch (err) {
    error.value = err.message || 'Error al comunicarse con el servidor.'
  } finally {
    guardando.value = false
  }
}

onMounted(cargarContactoParaEditar)
</script>

<template>
  <section class="card form-card">
    <div class="page-header" style="margin-bottom: 1rem;">
      <div>
        <h1 class="page-title">{{ esEdicion ? 'Editar contacto' : 'Nuevo contacto' }}</h1>
        <p class="subtitle">
          {{ esEdicion ? 'Modifica los datos necesarios. Si no subes imagen, se conserva la anterior.' : 'Completa los campos obligatorios marcados con *.' }}
        </p>
      </div>
      <RouterLink to="/contactos" class="btn btn-secondary btn-sm">Volver</RouterLink>
    </div>

    <div v-if="error" class="alert alert-error">{{ error }}</div>
    <div v-if="exito" class="alert alert-success">{{ exito }}</div>

    <div v-if="cargandoDatos" class="empty-state">Cargando información del contacto...</div>

    <form v-else @submit.prevent="guardarContacto" novalidate>
      <div class="form-grid">
        <div class="form-group">
          <label for="c-nombre">Nombre *</label>
          <input id="c-nombre" v-model="nombre" type="text" maxlength="100" required />
        </div>

        <div class="form-group">
          <label for="c-apellido">Apellido</label>
          <input id="c-apellido" v-model="apellido" type="text" maxlength="100" />
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="c-telefono">Teléfono *</label>
          <input id="c-telefono" v-model="telefono" type="tel" maxlength="20" placeholder="Ej. 9611234567" required />
        </div>

        <div class="form-group">
          <label for="c-email">Correo electrónico</label>
          <input id="c-email" v-model="email" type="email" maxlength="120" placeholder="correo@ejemplo.com" />
        </div>
      </div>

      <div class="form-group">
        <label for="c-direccion">Dirección</label>
        <input id="c-direccion" v-model="direccion" type="text" maxlength="255" />
      </div>

      <div class="form-group">
        <label for="c-notas">Notas</label>
        <textarea id="c-notas" v-model="notas" rows="3" placeholder="Información adicional..."></textarea>
      </div>

      <div class="form-group">
        <label for="c-foto">
          Fotografía {{ esEdicion ? '(opcional — reemplaza la actual)' : '* (JPG, PNG o WEBP)' }}
        </label>
        <input
          id="c-foto"
          type="file"
          accept="image/jpeg,image/png,image/webp"
          @change="onFileChange"
        />
        <img
          v-if="previewUrl || fotoActual"
          :src="previewUrl || fotoActual"
          alt="Vista previa de contacto"
          class="preview-img"
        />
      </div>

      <div class="actions-row">
        <button type="submit" class="btn btn-primary" :disabled="guardando">
          {{ guardando ? 'Guardando...' : (esEdicion ? 'Actualizar contacto' : 'Guardar contacto') }}
        </button>
        <RouterLink to="/contactos" class="btn btn-secondary">Cancelar</RouterLink>
      </div>
    </form>
  </section>
</template>