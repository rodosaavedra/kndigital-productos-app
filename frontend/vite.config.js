import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

export default defineConfig({
  plugins: [vue()],
  server: {
    host: true, // permite abrir la app desde el celular en la misma red (npm run dev -- --host)
    port: 5173,
  },
})
