const { test, expect, formulario, evidencia, catalogo } = require('./fixtures');

const fila = (page, title) => page.getByRole('row').filter({
  has: page.getByRole('cell', { name: title, exact: true }),
});
const crear = page => page.getByRole('button', { name: 'Crear registro' });

async function alta(page, title, conTienda = false) {
  await formulario(page, title, { tienda: conTienda });
  await crear(page).click();
  await expect(page.getByText('Registro creado.', { exact: true })).toBeVisible();
}

test('HU-06 edita y conserva el ID, la tienda y el total', async ({ page, tituloTemporal }) => {
  await alta(page, tituloTemporal, true);
  const total = catalogo().length;
  const enlace = fila(page, tituloTemporal).getByRole('link', { name: 'Editar' });
  const ruta = await enlace.getAttribute('href');
  await enlace.click();
  await page.getByLabel(/^Título/).fill(tituloTemporal + ' editado');
  await page.getByLabel(/^Precio/).fill('135.25');
  await page.getByRole('button', { name: 'Guardar cambios' }).click();
  await expect(page.getByText('Cambios guardados.', { exact: true })).toBeVisible();
  await page.reload();
  const editado = fila(page, tituloTemporal + ' editado');
  await expect(editado.getByRole('cell', { name: '135.25' })).toBeVisible();
  await expect(editado.getByRole('link', { name: 'Editar' })).toHaveAttribute('href', ruta);
  await editado.getByRole('link', { name: 'Editar' }).click();
  await expect(page.getByRole('checkbox', { name: 'Cuesta Libros - Santo Domingo', exact: true })).toBeChecked();
  expect(catalogo()).toHaveLength(total);
});

test('HU-08 cancela y después elimina únicamente el título de prueba', async ({ page, tituloTemporal }) => {
  const antes = catalogo();
  await alta(page, tituloTemporal);
  const enlace = fila(page, tituloTemporal).getByRole('link', { name: 'Eliminar' });
  const ruta = await enlace.getAttribute('href');
  await enlace.click();
  await expect(page.getByText(tituloTemporal, { exact: true })).toBeVisible();
  await page.getByRole('link', { name: 'Cancelar' }).click();
  await expect(enlace).toHaveAttribute('href', ruta);
  await enlace.click();
  await page.getByRole('button', { name: 'Eliminar registro' }).click();
  await expect(page.getByText('Registro eliminado.', { exact: true })).toBeVisible();
  await expect(fila(page, tituloTemporal)).toHaveCount(0);
  expect(catalogo()).toEqual(antes);
});

const futuro = String(new Date().getFullYear() + 1);
for (const caso of [
  { nombre: 'título vacío', campo: /^Título/, opciones: {}, vacio: true },
  { nombre: 'precio negativo', campo: /^Precio/, opciones: { precio: '-1' } },
  { nombre: 'año futuro', campo: /Año de publicación/, opciones: { anio: futuro } },
]) {
  test('HU-07 rechaza ' + caso.nombre + ' y conserva los datos válidos', async ({ page, tituloTemporal }, info) => {
    const antes = catalogo();
    const title = caso.vacio ? '' : tituloTemporal;
    await formulario(page, title, caso.opciones);
    await crear(page).click();
    if (caso.vacio) {
      expect(await page.getByLabel(/^Título/).evaluate(input => input.validity.valueMissing)).toBe(true);
      await expect(page.getByLabel(/^Título/)).toBeFocused();
    } else {
      await expect(page.getByLabel(caso.campo)).toHaveAttribute('aria-invalid', 'true');
      const ayuda = await page.getByLabel(caso.campo).getAttribute('aria-describedby');
      await expect(page.locator('#' + ayuda)).toBeVisible();
    }
    await expect(page.getByLabel(/^Autor/)).toHaveValue('Autor de prueba');
    await expect(page.getByLabel(/^Título/)).toHaveValue(title);
    await expect(page.getByLabel(/^Precio/)).toHaveValue(caso.opciones.precio ?? '120.50');
    await expect(page.getByLabel(/^Editorial/).locator('option:checked')).toHaveText('Edición por confirmar');
    expect(catalogo()).toEqual(antes);
    await evidencia(page, info, caso.nombre);
  });
}

test('HU-12 enfoca el precio inválido y guarda una vez tras corregirlo', async ({ page, tituloTemporal }, info) => {
  await formulario(page, tituloTemporal, { precio: '-1', anio: '2000' });
  await crear(page).click();
  const precio = page.getByLabel(/^Precio/);
  await expect(precio).toBeFocused();
  await expect(page.getByText(/Usa un precio entre 0 y 99999999[.]99/)).toBeVisible();
  await expect(page.getByLabel(/^Título/)).toHaveValue(tituloTemporal);
  await expect(page.getByLabel(/^Autor/)).toHaveValue('Autor de prueba');
  await expect(page.getByLabel(/Año de publicación/)).toHaveValue('2000');
  await expect(page.getByLabel(/^Editorial/).locator('option:checked')).toHaveText('Edición por confirmar');
  await evidencia(page, info, 'Precio inválido con foco');
  await precio.fill('120.50');
  await precio.press('Enter');
  const registro = fila(page, tituloTemporal);
  await expect(registro).toHaveCount(1);
  await expect(registro.getByRole('cell', { name: 'Autor de prueba' })).toBeVisible();
  await expect(registro.getByRole('cell', { name: '2000' })).toBeVisible();
  await expect(registro.getByRole('cell', { name: '120.50' })).toBeVisible();
  await expect(registro.getByRole('cell', { name: 'Edición por confirmar' })).toBeVisible();
});
