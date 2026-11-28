import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

// base './' permite publicar el build en GitHub Pages (cualquier subcarpeta).
export default defineConfig({
  base: './',
  plugins: [react()],
  server: { port: 5173 },
});
