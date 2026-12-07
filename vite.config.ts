import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

// O build vai direto pra public/ (a pasta que o servidor expõe) e é versionado,
// então a hospedagem não precisa de Node. Imagens-fonte ficam em static/.
export default defineConfig({
  plugins: [react()],
  publicDir: 'static',
  build: { outDir: 'public', emptyOutDir: false },
  server: { port: 5173, proxy: { '/api': { target: 'http://localhost:3000', headers: { host: 'localhost:5173' } } } },
});
