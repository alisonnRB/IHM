import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

// Em desenvolvimento o Vite faz o mesmo papel do nginx: encaminha a API, o chat e o login
// para os serviços, mantendo tudo na mesma origem (funciona também pelo IP da rede).
const API = process.env.API_PROXY_TARGET || 'http://localhost:8080';
const KEYCLOAK = process.env.KEYCLOAK_PROXY_TARGET || 'http://localhost:8081';

// Host original preservado: o Keycloak monta as URLs de login a partir dele
const manterHost = { changeOrigin: false, xfwd: true };

const proxy = {
  '/api': { target: API, ...manterHost },
  '/uploads': { target: API, ...manterHost },
  '/ws': { target: API, ws: true, ...manterHost },
  '/realms': { target: KEYCLOAK, ...manterHost },
  '/resources': { target: KEYCLOAK, ...manterHost },
};

export default defineConfig({
  plugins: [react()],
  server: {
    host: true,
    port: 3000,
    strictPort: true,
    proxy,
  },
  preview: {
    port: 3000,
    proxy,
  },
  build: {
    outDir: 'build',
    sourcemap: false,
  },
});
