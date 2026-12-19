import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

export default defineConfig(({ isSsrBuild }) => ({
  base: '/',
  plugins: [react()],
  build: {
    manifest: true,
    cssMinify: true,
    // Without this the SSR pass copies the whole 102MB public/ into dist-ssr
    // (very slow on an exFAT drive) for no reason.
    copyPublicDir: !isSsrBuild,
  },
  server: {
    proxy: {
      '/contact.php': {
        target: 'http://127.0.0.1:8000',
        changeOrigin: true,
      },
    },
  },
}));
