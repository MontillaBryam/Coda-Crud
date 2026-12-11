const { defineConfig } = require('@playwright/test');

module.exports = defineConfig({
  testDir: './tests',
  workers: 1,
  timeout: 45000,
  outputDir: 'output/playwright/resultados',
  reporter: [['list'], ['html', {
    outputFolder: process.env.CODA_REPORT || 'output/playwright/reporte',
    open: 'never',
  }]],
  use: {
    baseURL: 'http://127.0.0.1:8015',
    channel: 'msedge',
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
  },
  webServer: {
    command: 'php -S 127.0.0.1:8015 -t public',
    env: { CODA_QA: '1' },
    url: 'http://127.0.0.1:8015/index.php',
    reuseExistingServer: false,
  },
});
