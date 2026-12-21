<template>
  <div class="contenedor">
    <form class="tarjeta" @submit.prevent="crear">
      <div class="campo">
        <label>Nombre del proveedor</label>
        <input v-model="form.nombre" required />
      </div>
      <div class="campo">
        <label>Teléfono</label>
        <input v-model="form.telefono" />
      </div>
      <div class="campo">
        <label>Email</label>
        <input v-model="form.email" type="email" />
      </div>
      <div class="campo">
        <label>Dirección</label>
        <input v-model="form.direccion" />
      </div>
      <button class="btn btn-primario">Agregar proveedor</button>
    </form>

    <div v-for="p in proveedores" :key="p.id" class="tarjeta">
      <div style="font-weight:600;">{{ p.nombre }}</div>
      <div style="font-size:13px; color:#6b7280;">{{ p.telefono || 'Sin teléfono' }} · {{ p.email || 'Sin email' }}</div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import api from '../services/api'

const proveedores = ref([])
const form = reactive({ nombre: '', telefono: '', email: '', direccion: '' })

async function cargar() {
  const { data } = await api.get('/proveedores')
  proveedores.value = data
}

async function crear() {
  await api.post('/proveedores', { ...form })
  Object.assign(form, { nombre: '', telefono: '', email: '', direccion: '' })
  await cargar()
}

onMounted(cargar)
</script>
