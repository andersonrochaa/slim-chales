// @ts-check
import { defineConfig, envField } from 'astro/config';
import tailwindcss from '@tailwindcss/vite';
import { loadEnv } from 'vite';

const { SITE_URL, BASE_PATH } = {
  ...loadEnv(process.env.NODE_ENV ?? 'production', process.cwd(), ''),
  ...process.env,
};

// Site 100% estático. O formulário envia para public/enviar.php, que roda na hospedagem (PHP).
// O e-mail sai por SMTP; a configuração vem dos secrets do deploy (ver README).
export default defineConfig({
  // URL pública, usada no canonical, no Open Graph e no sitemap. Defina SITE_URL no build de produção.
  site: SITE_URL || 'http://localhost:4321',
  base: BASE_PATH || undefined,
  output: 'static',
  env: {
    schema: {
      PUBLIC_TURNSTILE_SITE_KEY: envField.string({ context: 'client', access: 'public', optional: true }),
      PUBLIC_GOOGLE_SITE_VERIFICATION: envField.string({ context: 'client', access: 'public', optional: true }),
      PUBLIC_BING_SITE_VERIFICATION: envField.string({ context: 'client', access: 'public', optional: true }),
    },
  },
  vite: {
    plugins: [tailwindcss()],
  },
});
