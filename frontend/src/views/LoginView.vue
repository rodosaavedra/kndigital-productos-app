<template>
  <div class="contenedor" style="padding-top: 60px;">
    <h1 style="text-align:center; color: var(--azul-oscuro);">KN Digital</h1>
    <p style="text-align:center; color:#6b7280; margin-bottom: 24px;">Gestión de productos</p>

    <form class="tarjeta" @submit.prevent="entrar">
      <div class="campo">
        <label>Usuario</label>
        <input v-model="usuario" autocomplete="username" required />
      </div>
      <div class="campo">
        <label>Contraseña</label>
        <input v-model="password" type="password" autocomplete="current-password" required />
      </div>
      <p v-if="error" class="error">{{ error }}</p>
      <button class="btn btn-primario" :disabled="cargando">
        {{ cargando ? 'Ingresando...' : 'Ingresar' }}
      </button>
    </form>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuth } from '../stores/auth'

const usuario = ref('')
const password = ref('')
const error = ref('')
const cargando = ref(false)
const router = useRouter()
const { login } = useAuth()

async function entrar() {
  error.value = ''
  cargando.value = true
  try {
    await login(usuario.value, password.value)
    router.push('/')
  } catch (e) {
    error.value = e.response?.data?.message || 'No se pudo iniciar sesión.'
  } finally {
    cargando.value = false
  }
}
</script>
