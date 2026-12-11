const { test, expect, buscar, formulario, evidencia } = require('./fixtures');

const tarjetas = page => page.getByRole('article');
const titulos = page => tarjetas(page).getByRole('heading').allTextContents();
const detalle = page => page.getByRole('dialog');
const selva = 'Cuentos de la selva';

test('HU-01 recorre dos páginas de doce títulos sin repetirlos', async ({ page }, info) => {
  await page.goto('/');
  await expect(tarjetas(page)).toHaveCount(12);
  const primera = await titulos(page);
  await page.getByRole('link', { name: 'Mostrar más' }).click();
  await expect(tarjetas(page)).toHaveCount(12);
  expect(new Set([...primera, ...await titulos(page)]).size).toBe(24);
  await evidencia(page, info, 'Segunda página');
  await page.getByRole('link', { name: 'Anterior' }).click();
  expect(await titulos(page)).toEqual(primera);
});

test('HU-02 encuentra títulos y autores', async ({ page }) => {
  await page.goto('/');
  await buscar(page, 'Camino real');
  await expect(tarjetas(page).getByRole('heading', { name: 'Camino real', exact: true })).toBeVisible();
  await buscar(page, 'Juan Bosch');
  const resultados = await tarjetas(page).allTextContents();
  expect(resultados.length).toBeGreaterThan(0);
  expect(resultados.every(texto => /Juan Bosch/i.test(texto))).toBe(true);
});

test('HU-03 recupera el catálogo después de una búsqueda vacía', async ({ page }) => {
  await page.goto('/');
  const primera = await titulos(page);
  await buscar(page, 'Sin coincidencias QA');
  await expect(page.getByText('No se encontraron libros con ese título o autor.')).toBeVisible();
  await expect(tarjetas(page)).toHaveCount(0);
  await page.getByRole('link', { name: 'Limpiar búsqueda' }).click();
  await expect(page.getByRole('searchbox')).toHaveValue('');
  expect(await titulos(page)).toEqual(primera);
});

test('HU-04 consulta los datos de la ficha y los dos estados de disponibilidad', async ({ page, tituloTemporal }, info) => {
  await formulario(page, tituloTemporal, { tienda: true });
  await page.getByRole('button', { name: 'Crear registro' }).click();
  await expect(page.getByText('Registro creado.', { exact: true })).toBeVisible();
  await page.goto('/');
  await buscar(page, tituloTemporal);
  await expect(tarjetas(page).getByText('Autor de prueba')).toBeVisible();
  await expect(tarjetas(page).getByText(/120[.]50/)).toBeVisible();
  await page.getByRole('button', { name: 'Ver libro: ' + tituloTemporal }).click();
  await expect(detalle(page).getByRole('heading', { name: tituloTemporal })).toBeVisible();
  await expect(detalle(page).getByText('Autor de prueba', { exact: true })).toBeVisible();
  await expect(detalle(page).getByText('120.50', { exact: true })).toBeVisible();
  await expect(detalle(page).locator('#tiendas-del-libro')).toContainText('Cuesta Libros - Santo Domingo');
  await evidencia(page, info, 'Ficha con tienda asociada');
  await detalle(page).getByRole('button', { name: 'Cerrar' }).click();
  await buscar(page, 'Camino real');
  await page.getByRole('button', { name: 'Ver libro: Camino real' }).click();
  await expect(detalle(page).getByText(/Ninguna tienda tiene disponibilidad registrada/)).toBeVisible();
});

test('HU-09 muestra la cubierta de 1918 con texto alternativo', async ({ page }, info) => {
  await page.goto('/');
  await buscar(page, selva);
  await expect(tarjetas(page).getByRole('heading', { name: selva, exact: true })).toBeVisible();
  const imagen = tarjetas(page).getByRole('img', { name: 'Portada de referencia de ' + selva });
  await expect(imagen).toHaveAttribute('src', /selva-1918[.]jpg$/);
  await expect.poll(() => imagen.evaluate(img => img.naturalWidth)).toBeGreaterThan(0);
  await page.getByRole('button', { name: 'Ver libro: ' + selva }).click();
  await expect(detalle(page).getByText(/Cooperativa Editorial Buenos Aires, 1918/)).toBeVisible();
  await evidencia(page, info, 'Cubierta de 1918 y edición indicada');
});

test('HU-10 ofrece portada alternativa sin archivo y ante un error de carga', async ({ page }, info) => {
  await page.goto('/');
  await buscar(page, 'Camino real');
  await expect(tarjetas(page).getByRole('img')).toHaveCount(0);
  await expect(tarjetas(page).locator('.book-jacket')).toBeVisible();
  await expect(tarjetas(page).getByRole('heading', { name: 'Camino real' })).toBeVisible();
  await expect(tarjetas(page).getByText('Juan Bosch', { exact: true })).toBeVisible();
  await page.route('**/selva-1918.jpg', route => route.abort());
  await buscar(page, selva);
  await expect(tarjetas(page).locator('img')).toBeHidden();
  await expect(tarjetas(page).locator('.book-jacket')).toBeVisible();
  await page.getByRole('button', { name: 'Ver libro: ' + selva }).click();
  await expect(detalle(page)).toBeVisible();
  await evidencia(page, info, 'Ficha tras el fallo de carga');
});

for (const width of [360, 1280]) {
  test('HU-11 busca y usa la ficha por teclado a ' + width + ' px', async ({ page }, info) => {
    await page.setViewportSize({ width, height: 820 });
    await page.goto('/');
    await buscar(page, selva);
    await expect(tarjetas(page).getByRole('heading', { name: selva, exact: true })).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(width);
    const boton = page.getByRole('button', { name: 'Ver libro: ' + selva });
    await boton.press('Enter');
    await expect(detalle(page)).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(width);
    await evidencia(page, info, 'Ficha a ' + width + ' px');
    await expect(detalle(page)).toBeFocused();
    await page.keyboard.press('Escape');
    await expect(detalle(page)).toBeHidden();
    await expect(boton).toBeFocused();
  });
}
