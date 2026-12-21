<template>
  <div class="contenedor">
    <div class="tarjeta selector-almacen">
      <select v-model="idAlmacenSeleccionado" @change="cambiarAlmacen">
        <option value="" disabled>Selecciona un almacén</option>
        <option v-for="almacen in almacenes" :key="almacen.id" :value="almacen.id">
          {{ almacen.nombre }}
        </option>
      </select>
    </div>

    <div v-if="idAlmacenSeleccionado" class="buscador">
      <input
        v-model="buscar"
        placeholder="Buscar por código o descripción..."
        @input="buscarConDebounce"
      />
    </div>

    <p v-if="!idAlmacenSeleccionado" style="text-align:center; color:#6b7280;">
      Selecciona un almacén para ver su inventario.
    </p>

    <p v-else-if="cargando" style="text-align:center; color:#6b7280;">
      Cargando...
    </p>

    <p v-else-if="productos.length === 0" style="text-align:center; color:#6b7280;">
      No hay productos en este almacén.
    </p>

    <div
      v-for="item in productos"
      :key="item.id"
      class="tarjeta fila-producto"
    >
      <img
        v-if="item.producto?.imagen_url"
        :src="item.producto.imagen_url"
        alt=""
      />
      <div v-else class="miniatura-vacia"></div>

      <div style="flex:1;">
        <div style="font-weight:600;">
          {{ item.descripcion }}
        </div>

        <div style="font-size:13px; color:#6b7280;">
          {{ item.cod_producto }}
        </div>

        <div style="margin-top:4px;">
          <span class="badge" :class="{ 'badge-alerta': item.stock <= item.stock_minimo }">
            Stock: {{ item.stock }}
          </span>
        </div>
      </div>
    </div>

    <div
      v-if="idAlmacenSeleccionado && paginacion.last_page > 1"
      class="tarjeta"
      style="display:flex; align-items:center; justify-content:space-between; gap:8px;"
    >
      <button
        type="button"
        class="btn btn-secundario"
        style="width:auto; padding:8px 14px;"
        :disabled="paginacion.current_page <= 1 || cargando"
        @click="irAPagina(paginacion.current_page - 1)"
      >
        ← Anterior
      </button>

      <span style="font-size:13px; color:#6b7280; white-space:nowrap; text-align:center;">
        Página {{ paginacion.current_page }} de {{ paginacion.last_page }}
        <br />
        <small>{{ paginacion.total }} productos</small>
      </span>

      <button
        type="button"
        class="btn btn-secundario"
        style="width:auto; padding:8px 14px;"
        :disabled="paginacion.current_page >= paginacion.last_page || cargando"
        @click="irAPagina(paginacion.current_page + 1)"
      >
        Siguiente →
      </button>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '../services/api'

const almacenes = ref([])
const idAlmacenSeleccionado = ref('')
const productos = ref([])
const buscar = ref('')
const cargando = ref(false)

const paginacion = ref({
  current_page: 1,
  last_page: 1,
  per_page: 20,
  total: 0,
})

let temporizador = null

async function cargarAlmacenes() {
  const { data } = await api.get('/almacenes')
  almacenes.value = data
}

async function cargarInventario(page = 1) {
  if (!idAlmacenSeleccionado.value) {
    productos.value = []
    return
  }

  cargando.value = true
  try {
    const { data } = await api.get('/inventario', {
      params: {
        id_almacen: idAlmacenSeleccionado.value,
        buscar: buscar.value,
        page,
        per_page: 20,
      },
    })

    productos.value = data.data || []
    paginacion.value = {
      current_page: data.current_page || 1,
      last_page: data.last_page || 1,
      per_page: data.per_page || 20,
      total: data.total || 0,
    }
  } catch (error) {
    console.error('Error al cargar inventario:', error)
    productos.value = []
  } finally {
    cargando.value = false
  }
}

function cambiarAlmacen() {
  buscar.value = ''
  cargarInventario(1)
}

function buscarConDebounce() {
  clearTimeout(temporizador)
  temporizador = setTimeout(() => {
    cargarInventario(1)
  }, 350)
}

function irAPagina(page) {
  if (cargando.value) return
  if (page < 1 || page > paginacion.value.last_page) return
  cargarInventario(page)
}

onMounted(cargarAlmacenes)
</script>

<style scoped>
.selector-almacen select {
  width: 100%;
  padding: 8px;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  font-size: 14px;
}

.badge-alerta {
  background-color: #fee2e2;
  color: #c0392b;
}
</style>