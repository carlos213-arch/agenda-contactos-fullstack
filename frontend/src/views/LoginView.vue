<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

const nombreUsuario = ref('')
const password = ref('')
const error = ref('')
const cargando = ref(false)

async function iniciarSesion() {
  error.value = ''

  if (!nombreUsuario.value.trim() || !password.value.trim()) {
    error.value = 'Ingresa tu nombre de usuario y contraseña.'
    return
  }

  cargando.value = true
  try {
    await auth.login(nombreUsuario.value.trim(), password.value)
    router.push({ name: 'contactos' })
  } catch (err) {
    error.value = err.message || 'No se pudo iniciar sesión.'
  } finally {
    cargando.value = false
  }
}
</script>

<template>
  <section class="card auth-card">
    <h1 class="page-title" style="margin-bottom: 0.35rem;">Iniciar sesión</h1>
    <p class="subtitle" style="margin-bottom: 1.25rem;">
      Accede a tu agenda personal de contactos.
    </p>

    <div v-if="error" class="alert alert-error">{{ error }}</div>

    <form @submit.prevent="iniciarSesion" novalidate>
      <div class="form-group">
        <label for="usuario">Nombre de usuario</label>
        <input
          id="usuario"
          v-model="nombreUsuario"
          type="text"
          autocomplete="username"
          placeholder="Ej. carlos213"
          required
        />
      </div>

      <div class="form-group">
        <label for="password">Contraseña</label>
        <input
          id="password"
          v-model="password"
          type="password"
          autocomplete="current-password"
          placeholder="••••••••"
          required
        />
      </div>

      <button type="submit" class="btn btn-primary btn-block" :disabled="cargando">
        {{ cargando ? 'Validando...' : 'Entrar' }}
      </button>
    </form>

    <p class="subtitle" style="margin-top: 1.25rem; text-align: center;">
      ¿No tienes cuenta?
      <RouterLink to="/registro"><strong>Regístrate aquí</strong></RouterLink>
    </p>
  </section>
</template>
