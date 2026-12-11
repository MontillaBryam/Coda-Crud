const { test, expect, formulario, evidencia } = require('./fixtures');

test('HU-05 registra, recarga y encuentra un único título', async ({ page, tituloTemporal }, info) => {
  await formulario(page, tituloTemporal);
  await page.getByRole('button', { name: 'Crear registro' }).click();
  await expect(page.getByText('Registro creado.', { exact: true })).toBeVisible();

  await page.reload();
  const listado = page.locator('main');
  await listado.getByRole('searchbox').fill(tituloTemporal);
  await listado.getByRole('button', { name: 'Buscar', exact: true }).click();

  const fila = page.getByRole('row').filter({ hasText: tituloTemporal });
  await expect(fila).toHaveCount(1);
  await expect(fila.getByRole('cell', { name: tituloTemporal, exact: true })).toBeVisible();
  await expect(fila.getByRole('cell', { name: 'Autor de prueba', exact: true })).toBeVisible();
  await expect(fila.getByRole('cell', { name: '120.50', exact: true })).toBeVisible();
  await evidencia(page, info, 'Registro después de recargar');
});
