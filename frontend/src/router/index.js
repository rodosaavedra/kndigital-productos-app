import { createRouter, createWebHistory } from 'vue-router'
import { useAuth } from '../stores/auth'

import LoginView from '../views/LoginView.vue'
import ProductosListView from '../views/ProductosListView.vue'
import ProductoFormView from '../views/ProductoFormView.vue'
import CategoriasView from '../views/CategoriasView.vue'
import ProveedoresView from '../views/ProveedoresView.vue'
import InventarioView from '../views/InventarioView.vue'

const routes = [
  { path: '/login', name: 'login', component: LoginView },
  { path: '/', name: 'productos', component: ProductosListView, meta: { auth: true } },
  { path: '/productos/nuevo', name: 'producto-nuevo', component: ProductoFormView, meta: { auth: true } },
  { path: '/productos/:id/editar', name: 'producto-editar', component: ProductoFormView, meta: { auth: true }, props: true },
  { path: '/categorias', name: 'categorias', component: CategoriasView, meta: { auth: true } },
  { path: '/proveedores', name: 'proveedores', component: ProveedoresView, meta: { auth: true } },
  { path: '/inventario', name: 'inventario', component: InventarioView, meta: { auth: true } },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

router.beforeEach((to) => {
  const { isAuthenticated } = useAuth()
  if (to.meta.auth && !isAuthenticated()) {
    return { name: 'login' }
  }
})

export default router
