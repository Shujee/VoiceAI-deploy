import { fileURLToPath, URL } from 'node:url'
import Vue from '@vitejs/plugin-vue'
import Fonts from 'unplugin-fonts/vite'
import { defineConfig } from 'vite'
import Vuetify, { transformAssetUrls } from 'vite-plugin-vuetify'

// https://vitejs.dev/config/
export default defineConfig({
  plugins: [
    Vue({
      template: { transformAssetUrls },
    }),
    // https://github.com/vuetifyjs/vuetify-loader/tree/master/packages/vite-plugin#readme
    Vuetify({
      autoImport: true,
      styles: {
        configFile: 'src/styles/settings.scss',
      },
    }),
    Fonts({
      fontsource: {
        families: [
          {
            name: 'Roboto',
            weights: [100, 300, 400, 500, 700, 900],
            styles: ['normal', 'italic'],
          },
          // Heading/display font for the 2026-09 brand facelift (see
          // styles/global.scss's `.v-application` font-family override) -
          // Roboto stays as the fallback/body font, this covers the
          // brand's headings and wordmark.
          {
            name: 'Plus Jakarta Sans',
            weights: [500, 600, 700, 800],
            styles: ['normal'],
          },
        ],
      },
    }),
  ],
  define: { 'process.env': {} },
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('src', import.meta.url)),
    },
    extensions: [
      '.js',
      '.json',
      '.jsx',
      '.mjs',
      '.ts',
      '.tsx',
      '.vue',
    ],
  },
  server: {
    port: 3041,
    // Behind the HTTPS proxy (docker-compose `proxy` service) the browser
    // reaches Vite as https://APP_DOMAIN; Vite rejects unknown Host headers
    // and would point hot-reload at :3041, so allow that host and use 443.
    // APP_DOMAIN is empty locally, which keeps the defaults.
    ...(process.env.APP_DOMAIN
      ? {
          allowedHosts: [process.env.APP_DOMAIN],
          hmr: { clientPort: 443 },
        }
      : {}),
  },
})
