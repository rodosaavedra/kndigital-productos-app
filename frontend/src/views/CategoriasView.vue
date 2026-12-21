<template>
  <div class="contenedor">
    <form class="tarjeta" @submit.prevent="crear">
      <div class="campo">
        <label>Nueva categoría</label>
        <input v-model="nueva" placeholder="Ej: Frenos, Embragues..." required />
      </div>
      <button class="btn btn-primario">Agregar</button>
    </form>

    <div v-for="c in categorias" :key="c.id" class="tarjeta" style="display:flex; justify-content:space-between; align-items:center;">
      <span>{{ c.categoria }}</span>
      <button type="button" class="btn btn-peligro" style="width:auto; padding:8px 14px;" @click="eliminar(c)">Eliminar</button>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '../services/api'

const categorias = ref([])
const nueva = ref('')

async function cargar() {
  const { data } = await api.get('/categorias')
  categorias.value = data
}

async function crear() {
  await api.post('/categorias', { categoria: nueva.value })
  nueva.value = ''
  await cargar()
}

async function eliminar(c) {
  if (!confirm(`¿Eliminar la categoría "${c.categoria}"?`)) return
  await api.delete(`/categorias/${c.id}`)
  await cargar()
}

onMounted(cargar)
</script>
