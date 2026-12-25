import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vite'

// For development: "npm run dev" shows changes at once and passes /api to the running demo.
export default defineConfig({
  plugins: [vue()],
  server: { proxy: { '/api': 'http://127.0.0.1:8080' } },
  build: { target: 'es2023', chunkSizeWarningLimit: 1500 },
})
