import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

const api = 'http://127.0.0.1:8000'

// https://vite.dev/config/
export default defineConfig({
  plugins: [react()],
  server: {
    port: 5173,
    // Sanctum solo acepta la sesión desde este puerto: mejor fallar que cambiarlo.
    strictPort: true,
    proxy: {
      '/api': api,
      '/sanctum': api,
    },
  },
})
