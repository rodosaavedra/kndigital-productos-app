
<template>
  <div class="contenedor">
    <div class="buscador">
      <input
        v-model="buscar"
        placeholder="Buscar por código, descripción o marca..."
        @input="buscarConDebounce"
      />
    </div>

    <p
      v-if="cargando"
      style="text-align:center; color:#6b7280;"
    >
      Cargando...
    </p>

    <p
      v-else-if="productos.length === 0"
      style="text-align:center; color:#6b7280;"
    >
      No hay productos.
    </p>

    <div
      v-for="p in productos"
      :key="p.id"
      class="tarjeta fila-producto"
      @click="irAEditar(p.id)"
    >
      <img
        v-if="p.imagen_url"
        :src="p.imagen_url"
        alt=""
      />

      <div
        v-else
        class="miniatura-vacia"
      ></div>

      <div style="flex:1;">
        <div style="font-weight:600;">
          {{ p.descripcion }}
        </div>

        <div style="font-size:13px; color:#6b7280;">
          {{ p.codigo }} · {{ p.marca || 'Sin marca' }}
        </div>

        <div style="margin-top:4px;">
          <span class="badge">
            Bs {{ Number(p.precio_venta).toFixed(2) }}
          </span>
        </div>
      </div>
    </div>

    <div
      v-if="paginacion.last_page > 1"
      class="tarjeta"
      style="
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:8px;
      "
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

      <span
        style="
          font-size:13px;
          color:#6b7280;
          white-space:nowrap;
          text-align:center;
        "
      >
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

    <button
      class="fab"
      @click="$router.push('/productos/nuevo')"
    >
      +
    </button>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '../services/api'

const productos = ref([])
const buscar = ref('')
const cargando = ref(false)

const paginacion = ref({
  current_page: 1,
  last_page: 1,
  per_page: 20,
  total: 0,
  from: 0,
  to: 0,
  prev_page_url: null,
  next_page_url: null
})

const router = useRouter()

let temporizador = null

async function cargar(page = 1) {
  cargando.value = true

  try {
    const { data } = await api.get('/productos', {
      params: {
        buscar: buscar.value,
        page: page,
        per_page: 20
      }
    })

    productos.value = data.data || []

    paginacion.value = {
      current_page: data.current_page || 1,
      last_page: data.last_page || 1,
      per_page: data.per_page || 20,
      total: data.total || 0,
      from: data.from || 0,
      to: data.to || 0,
      prev_page_url: data.prev_page_url || null,
      next_page_url: data.next_page_url || null
    }
  } catch (error) {
    console.error('Error al cargar productos:', error)
    productos.value = []
  } finally {
    cargando.value = false
  }
}

function buscarConDebounce() {
  clearTimeout(temporizador)

  temporizador = setTimeout(() => {
    cargar(1)
  }, 350)
}

function irAPagina(page) {
  if (cargando.value) {
    return
  }

  if (page < 1 || page > paginacion.value.last_page) {
    return
  }

  cargar(page)
}

function irAEditar(id) {
  router.push(`/productos/${id}/editar`)
}

onMounted(() => {
  cargar(1)
})
</script>
