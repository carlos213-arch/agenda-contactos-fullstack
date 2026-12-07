<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { getApiUrl } from '@/config/api'

const auth = useAuthStore()
const router = useRouter()

const nombreUsuario = ref('')
const password = ref('')
const fotoActual = ref('')
const fotoFile = ref(null)
const previewUrl = ref('')

const cargando = ref(true)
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
    error.value = 'Formato de imagen no válido. Solo JPG, PNG o WEBP.'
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

async function cargarPerfil() {
  cargando.value = true
  error.value = ''

  try {
    const perfil = await auth.fetchPerfil()
    if (perfil) {
      nombreUsuario.value = perfil.nombre_de_usuario || ''
      fotoActual.value = perfil.foto || ''
    }
  } catch (err) {
    if (!auth.isAuthenticated) {
      router.push({ name: 'login' })
      return
    }
    error.value = err.message || 'Error al cargar tu perfil.'
  } finally {
    cargando.value = false
  }
}

async function actualizarPerfil() {
  error.value = ''
  exito.value = ''

  if (nombreUsuario.value.trim().length < 3) {
    error.value = 'El nombre de usuario debe tener al menos 3 caracteres.'
    return
  }

  if (password.value && password.value.length < 4) {
    error.value = 'La nueva contraseña debe tener al menos 4 caracteres.'
    return
  }

  guardando.value = true
  try {
    const API_URL = await getApiUrl()
    const formData = new FormData()
    formData.append('nombre_de_usuario', nombreUsuario.value.trim())

    if (password.value) {
      formData.append('password', password.value)
    }
    if (fotoFile.value) {
      formData.append('foto', fotoFile.value)
    }

    const response = await fetch(`${API_URL}/auth/editar.php`, {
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
      error.value = data.message || 'No se pudo actualizar el perfil.'
      return
    }

    // Refrescamos desde perfil.php para garantizar compatibilidad con cualquier backend
    const actualizado = await auth.fetchPerfil()
    if (actualizado) {
      nombreUsuario.value = actualizado.nombre_de_usuario || nombreUsuario.value
      fotoActual.value = actualizado.foto || ''
    }

    password.value = ''
    fotoFile.value = null
    previewUrl.value = ''
    exito.value = data.message || 'Perfil actualizado correctamente.'
  } catch (err) {
    error.value = err.message || 'Error al conectar con el servidor.'
  } finally {
    guardando.value = false
  }
}

onMounted(cargarPerfil)
</script>

<template>
  <section class="card form-card">
    <div class="page-header" style="margin-bottom: 1rem;">
      <div>
        <h1 class="page-title">Mi Perfil</h1>
        <p class="subtitle">Actualiza tu nombre de usuario, contraseña o foto de perfil.</p>
      </div>
      <RouterLink to="/contactos" class="btn btn-secondary btn-sm">Volver</RouterLink>
    </div>

    <div v-if="error" class="alert alert-error">{{ error }}</div>
    <div v-if="exito" class="alert alert-success">{{ exito }}</div>

    <div v-if="cargando" class="empty-state">Cargando perfil...</div>

    <form v-else @submit.prevent="actualizarPerfil" novalidate>
      <div class="form-group">
        <label for="p-usuario">Nombre de usuario *</label>
        <input id="p-usuario" v-model="nombreUsuario" type="text" maxlength="50" required />
      </div>

      <div class="form-group">
        <label for="p-password">Nueva contraseña (dejar vacío para no cambiar)</label>
        <input
          id="p-password"
          v-model="password"
          type="password"
          placeholder="Solo si deseas cambiarla"
        />
      </div>

      <div class="form-group">
        <label for="p-foto">Foto de perfil (JPG, PNG o WEBP)</label>
        <input
          id="p-foto"
          type="file"
          accept="image/jpeg,image/png,image/webp"
          @change="onFileChange"
        />
        <img
          v-if="previewUrl || fotoActual"
          :src="previewUrl || fotoActual"
          alt="Foto de perfil"
          class="preview-img"
        />
      </div>

      <div class="actions-row">
        <button type="submit" class="btn btn-primary" :disabled="guardando">
          {{ guardando ? 'Guardando...' : 'Guardar cambios' }}
        </button>
      </div>
    </form>
  </section>
</template>