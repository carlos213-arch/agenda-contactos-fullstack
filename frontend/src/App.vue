<script setup>
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

const inicialUsuario = computed(() => {
  const nombre = auth.usuario?.nombre_de_usuario || 'U'
  return nombre.charAt(0).toUpperCase()
})

async function cerrarSesion() {
  await auth.logout()
  router.push({ name: 'login' })
}
</script>

<template>
  <header class="navbar">
    <div class="navbar-inner">
      <RouterLink to="/contactos" class="brand">
        Agenda de Contactos
      </RouterLink>

      <nav v-if="auth.isAuthenticated" class="nav-links">
        <RouterLink to="/contactos" class="nav-link">Contactos</RouterLink>
        <RouterLink to="/contactos/nuevo" class="nav-link">Nuevo contacto</RouterLink>
        <RouterLink to="/perfil" class="nav-user">
          <img
            v-if="auth.usuario?.foto"
            :src="auth.usuario.foto"
            alt="Foto de perfil"
            class="avatar-sm"
          />
          <span v-else class="avatar-sm">{{ inicialUsuario }}</span>
          <span>{{ auth.usuario?.nombre_de_usuario || 'Perfil' }}</span>
        </RouterLink>
        <button type="button" class="btn btn-secondary btn-sm" @click="cerrarSesion">
          Salir
        </button>
      </nav>

      <nav v-else class="nav-links">
        <RouterLink to="/login" class="nav-link">Iniciar sesión</RouterLink>
        <RouterLink to="/registro" class="btn btn-primary btn-sm">Registrarse</RouterLink>
      </nav>
    </div>
  </header>

  <main class="container">
    <RouterView />
  </main>
</template>