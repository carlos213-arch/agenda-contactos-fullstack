<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { getApiUrl } from '@/config/api'

const router = useRouter()

const nombreUsuario = ref('')
const password = ref('')
const confirmarPassword = ref('')
const fotoFile = ref(null)
const previewUrl = ref('')
const error = ref('')
const exito = ref('')
const cargando = ref(false)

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
    error.value = 'Formato no permitido. Solo imágenes JPG, PNG o WEBP.'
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

async function registrarUsuario() {
  error.value = ''
  exito.value = ''

  if (nombreUsuario.value.trim().length < 3) {
    error.value = 'El nombre de usuario debe tener al menos 3 caracteres.'
    return
  }

  if (password.value.length < 4) {
    error.value = 'La contraseña debe tener al menos 4 caracteres.'
    return
  }

  if (password.value !== confirmarPassword.value) {
    error.value = 'Las contraseñas no coinciden.'
    return
  }

  cargando.value = true
  try {
    const API_URL = await getApiUrl()
    const formData = new FormData()
    formData.append('nombre_de_usuario', nombreUsuario.value.trim())
    formData.append('password', password.value)
    if (fotoFile.value) {
      formData.append('foto', fotoFile.value)
    }

    const response = await fetch(`${API_URL}/auth/registrar.php`, {
      method: 'POST',
      body: formData
    })
    const data = await response.json()

    if (!data.success) {
      error.value = data.message || 'No se pudo completar el registro.'
      return
    }

    exito.value = data.message || 'Usuario registrado correctamente.'
    setTimeout(() => {
      router.push({ name: 'login' })
    }, 1200)
  } catch (err) {
    error.value = err.message || 'Error de conexión con el servidor.'
  } finally {
    cargando.value = false
  }
}
</script>

<template>
  <section class="card auth-card">
    <h1 class="page-title" style="margin-bottom: 0.35rem;">Crear cuenta</h1>
    <p class="subtitle" style="margin-bottom: 1.25rem;">
      Regístrate para administrar tus propios contactos.
    </p>

    <div v-if="error" class="alert alert-error">{{ error }}</div>
    <div v-if="exito" class="alert alert-success">{{ exito }}</div>

    <form @submit.prevent="registrarUsuario" novalidate>
      <div class="form-group">
        <label for="reg-usuario">Nombre de usuario *</label>
        <input
          id="reg-usuario"
          v-model="nombreUsuario"
          type="text"
          maxlength="50"
          placeholder="Mínimo 3 caracteres"
          required
        />
      </div>

      <div class="form-group">
        <label for="reg-password">Contraseña *</label>
        <input
          id="reg-password"
          v-model="password"
          type="password"
          placeholder="Mínimo 4 caracteres"
          required
        />
      </div>

      <div class="form-group">
        <label for="reg-confirm">Confirmar contraseña *</label>
        <input
          id="reg-confirm"
          v-model="confirmarPassword"
          type="password"
          placeholder="Repite tu contraseña"
          required
        />
      </div>

      <div class="form-group">
        <label for="reg-foto">Foto de perfil (opcional: JPG, PNG, WEBP)</label>
        <input
          id="reg-foto"
          type="file"
          accept="image/jpeg,image/png,image/webp"
          @change="onFileChange"
        />
        <img v-if="previewUrl" :src="previewUrl" alt="Vista previa" class="preview-img" />
      </div>

      <button type="submit" class="btn btn-primary btn-block" :disabled="cargando">
        {{ cargando ? 'Registrando...' : 'Registrarse' }}
      </button>
    </form>

    <p class="subtitle" style="margin-top: 1.25rem; text-align: center;">
      ¿Ya tienes cuenta?
      <RouterLink to="/login"><strong>Inicia sesión</strong></RouterLink>
    </p>
  </section>
</template>