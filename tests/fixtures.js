const { execFileSync } = require('node:child_process');
const { randomUUID } = require('node:crypto');
const { test: base, expect } = require('@playwright/test');

function db(command, ...args) {
  return execFileSync('php', ['tests/db.php', command, ...args], {
    encoding: 'utf8',
    env: { ...process.env, CODA_QA: '1' },
  });
}

const test = base.extend({
  tituloTemporal: async ({}, use) => {
    const title = 'QA Coda ' + randomUUID();
    try {
      await use(title);
    } finally {
      db('cleanup', title);
    }
  },
});

const catalogo = () => JSON.parse(db('catalog'));

async function formulario(page, titulo, { precio = '120.50', anio, tienda = false } = {}) {
  await page.goto('/views/titulos/crear.php');
  await page.getByLabel(/^Título/).fill(titulo);
  await page.getByLabel(/^Autor/).fill('Autor de prueba');
  await page.getByLabel(/^Precio/).fill(precio);
  await page.getByLabel(/^Editorial/).selectOption({ label: 'Edición por confirmar' });
  if (anio) await page.getByLabel(/Año de publicación/).fill(anio);
  if (tienda) await page.getByRole('checkbox', { name: 'Cuesta Libros - Santo Domingo', exact: true }).check();
}

async function buscar(page, texto) {
  const buscador = page.getByRole('searchbox', { name: 'Buscar por título o autor' });
  await buscador.fill(texto);
  await page.getByRole('button', { name: 'Buscar', exact: true }).click();
}

async function evidencia(page, info, nombre) {
  await info.attach(nombre, { body: await page.screenshot(), contentType: 'image/png' });
}

module.exports = { test, expect, formulario, buscar, evidencia, catalogo };
