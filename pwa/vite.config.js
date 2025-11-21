import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

// https://vitejs.dev/config/
export default defineConfig({
    plugins: [react()],
    server: {
        host: '0.0.0.0',
        port: 5173,
        cors: true,
        hmr: {
            host: 'localhost'
        }
    },
    build: {
        manifest: true,
        rollupOptions: {
            input: './src/main.jsx',
        },
    },
})
