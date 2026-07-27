import { defineConfig } from 'astro/config';

export default defineConfig({
  outDir: '../_static',
  srcDir: './src',
  publicDir: './public',
  build: {
    format: 'file',
  },
  vite: {
    server: {
      proxy: {
        '/api': 'http://localhost:8080',
        '/oauth2': 'http://localhost:8080',
        '/data': 'http://localhost:8080',
      },
    },
  },
});
