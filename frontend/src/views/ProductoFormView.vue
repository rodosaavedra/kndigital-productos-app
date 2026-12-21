<template>
  <div class="contenedor">
    <form class="tarjeta" @submit.prevent="guardar">

      <!-- Captura / vista previa de foto -->
      <div class="campo">
        <label>Foto del producto</label>
        <img v-if="previewFoto" :src="previewFoto" class="foto-preview" />
        <div v-else class="foto-placeholder">Sin foto todavía</div>

        <div style="display:flex; gap:8px; margin-top:8px;">
          <!-- capture="environment" abre directo la cámara trasera en celulares -->
          <button type="button" class="btn btn-secundario" style="flex:1;" @click="abrirCamara">
            📷 Tomar foto
          </button>
          <button type="button" class="btn btn-secundario" style="flex:1;" @click="abrirGaleria">
            🖼️ Galería
          </button>
        </div>
        <input ref="inputCamara" type="file" accept="image/*" capture="environment" class="oculto" @change="onFotoSeleccionada" />
        <input ref="inputGaleria" type="file" accept="image/*" class="oculto" @change="onFotoSeleccionada" />
      </div>

      <div class="campo">
        <label>Código</label>
        <input v-model="form.codigo" required />
      </div>

      <div class="campo">
        <label>Descripción</label>
        <input v-model="form.descripcion" required />
      </div>

      <div class="campo">
        <label>Marca</label>
        <input v-model="form.marca" />
      </div>

      <div class="campo">
        <label>Categoría</label>
        <select v-model="form.id_categoria" required>
          <option value="" disabled>Selecciona una categoría</option>
          <option v-for="c in categorias" :key="c.id" :value="c.id">{{ c.categoria }}</option>
        </select>
      </div>

      <div class="campo">
        <label>Proveedor</label>
        <select v-model="form.id_proveedor" required>
          <option value="" disabled>Selecciona un proveedor</option>
          <option v-for="pr in proveedores" :key="pr.id" :value="pr.id">{{ pr.nombre }}</option>
        </select>
      </div>

      <div style="display:flex; gap:12px;">
        <div class="campo" style="flex:1;">
          <label>Precio compra (Bs)</label>
          <input v-model="form.precio_compra" type="number" step="0.01" min="0" required />
        </div>
        <div class="campo" style="flex:1;">
          <label>Precio venta (Bs)</label>
          <input v-model="form.precio_venta" type="number" step="0.01" min="0" required />
        </div>
      </div>

      <!-- Solo al crear: define en qué almacén queda el inventario inicial -->
      <template v-if="!esEdicion">
        <div class="campo">
          <label>Almacén (inventario inicial)</label>
          <select v-model="form.id_almacen">
            <option value="">Sin asignar todavía</option>
            <option v-for="a in almacenes" :key="a.id" :value="a.id">{{ a.nombre }}</option>
          </select>
        </div>
        <div class="campo" v-if="form.id_almacen">
          <label>Stock inicial</label>
          <input v-model="form.stock_inicial" type="number" min="0" />
        </div>
      </template>

      <p v-if="error" class="error">{{ error }}</p>

      <button class="btn btn-primario" :disabled="guardando">
        {{ guardando ? 'Guardando...' : (esEdicion ? 'Guardar cambios' : 'Crear producto') }}
      </button>
      <button type="button" class="btn btn-secundario" style="margin-top:10px;" @click="$router.back()">
        Cancelar
      </button>
    </form>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '../services/api'

const props = defineProps({ id: { type: [String, Number], default: null } })
const router = useRouter()
const esEdicion = computed(() => !!props.id)

const categorias = ref([])
const proveedores = ref([])
const almacenes = ref([])
const previewFoto = ref(null)
const archivoFoto = ref(null)
const inputCamara = ref(null)
const inputGaleria = ref(null)
const error = ref('')
const guardando = ref(false)

const form = reactive({
  codigo: '',
  descripcion: '',
  marca: '',
  id_categoria: '',
  id_proveedor: '',
  precio_compra: '',
  precio_venta: '',
  id_almacen: '',
  stock_inicial: 0,
})

function abrirCamara() { inputCamara.value.click() }
function abrirGaleria() { inputGaleria.value.click() }

function onFotoSeleccionada(evento) {
  const archivo = evento.target.files[0]
  if (!archivo) return
  archivoFoto.value = archivo
  previewFoto.value = URL.createObjectURL(archivo)
}

async function cargarCombos() {
  const [c, p, a] = await Promise.all([
    api.get('/categorias'),
    api.get('/proveedores'),
    api.get('/almacenes'),
  ])
  categorias.value = c.data
  proveedores.value = p.data
  almacenes.value = a.data
}

async function cargarProducto() {
  const { data } = await api.get(`/productos/${props.id}`)
  form.codigo = data.codigo
  form.descripcion = data.descripcion
  form.marca = data.marca
  form.id_categoria = data.id_categoria
  form.id_proveedor = data.id_proveedor
  form.precio_compra = data.precio_compra
  form.precio_venta = data.precio_venta
  previewFoto.value = data.imagen_url
}

async function guardar() {
  error.value = ''
  guardando.value = true
  try {
    const fd = new FormData()
    fd.append('codigo', form.codigo)
    fd.append('descripcion', form.descripcion)
    fd.append('marca', form.marca || '')
    fd.append('id_categoria', form.id_categoria)
    fd.append('id_proveedor', form.id_proveedor)
    fd.append('precio_compra', form.precio_compra)
    fd.append('precio_venta', form.precio_venta)
    if (archivoFoto.value) fd.append('foto', archivoFoto.value)

    if (!esEdicion.value) {
      if (form.id_almacen) {
        fd.append('id_almacen', form.id_almacen)
        fd.append('stock_inicial', form.stock_inicial || 0)
      }
      await api.post('/productos', fd)
    } else {
      fd.append('_method', 'PUT') // Laravel: multipart + PUT
      await api.post(`/productos/${props.id}`, fd)
    }

    router.push('/')
  } catch (e) {
    error.value = e.response?.data?.message || 'No se pudo guardar el producto.'
  } finally {
    guardando.value = false
  }
}

onMounted(async () => {
  await cargarCombos()
  if (esEdicion.value) await cargarProducto()
})
</script>

<style scoped>
.oculto { display: none; }
</style>
