<template>
  <div v-if="$route.name !== 'login'" class="barra-superior">
    <span>{{ tituloRuta }}</span>
    <a href="#" @click.prevent="cerrarSesion">Salir</a>
  </div>

  <router-view />

  <nav v-if="$route.name !== 'login'" class="nav-inferior">
    <router-link to="/" :class="{ activo: $route.name?.startsWith('producto') || $route.name === 'productos' }">Productos</router-link>
    <router-link to="/categorias" :class="{ activo: $route.name === 'categorias' }">Categorías</router-link>
    <router-link to="/proveedores" :class="{ activo: $route.name === 'proveedores' }">Proveedores</router-link>
    <router-link to="/inventario" :class="{ activo: $route.name === 'inventario' }">Inventario</router-link>
  </nav>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { useAuth } from './stores/auth'

const $route = useRoute()
const { logout } = useAuth()

const tituloRuta = computed(() => {
  const titulos = {
    productos: 'Productos',
    'producto-nuevo': 'Nuevo producto',
    'producto-editar': 'Editar producto',
    categorias: 'Categorías',
    proveedores: 'Proveedores',
    inventario: 'Inventario',
  }
  return titulos[$route.name] || 'KN Digital'
})

function cerrarSesion() {
  logout()
  window.location.href = '/login'
}
</script>
