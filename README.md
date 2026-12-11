# Coda · Catálogo de libros y tiendas

Coda es una aplicación web de Programación III desarrollada con PHP, MySQL, PDO y Bootstrap. Permite buscar un libro por título o autor, consultar su precio y ver en qué tiendas está disponible. En **Modificar** se pueden registrar, editar y eliminar libros y tiendas, y asociar cada libro con sus puntos de venta.

El catálogo presenta 12 libros por página y muestra una cubierta con el título cuando falta la portada. La ficha se puede abrir y cerrar con el teclado. Si el formulario detecta un precio incorrecto, conserva los demás datos para corregirlo.

> **Código de las pruebas de Playwright → [`tests/`](tests/)**
>
> El caso de la demostración, **HU-05 / SCRUM-12**, está en **[`tests/registro.spec.js`](tests/registro.spec.js)**. La configuración está en [`playwright.config.js`](playwright.config.js), en la raíz del proyecto.

## Iniciar Coda con Laragon

Se necesita PHP 8.1 o superior con `pdo_mysql` y `mbstring`, MySQL y conexión a Internet para cargar Bootstrap desde el CDN. Ejecuta los comandos en PowerShell con PHP disponible en el PATH de Laragon.

1. Inicia MySQL en Laragon. Para descargar el proyecto por primera vez, ejecuta:

   ```powershell
   Set-Location C:\laragon\www
   git clone https://github.com/MontillaBryam/Coda-Crud.git
   Set-Location .\Coda-Crud
   ```

2. En HeidiSQL o phpMyAdmin, crea una base vacía, selecciónala e importa [`database/database.sql`](database/database.sql). El archivo incluye las tablas y datos de ejemplo para 24 libros y 12 tiendas.

   ```sql
   CREATE DATABASE dblibreria CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   USE dblibreria;
   ```

3. La configuración de ejemplo usa `127.0.0.1:3306`, base `dblibreria`, usuario `root` y contraseña vacía. Si tu instalación usa otros valores, crea una copia local y edítala. Git excluye ese archivo.

   ```powershell
   Copy-Item .\config\database.example.php .\config\bookmanager.local.php -Confirm
   notepad .\config\bookmanager.local.php
   ```

4. Desde la raíz del proyecto, inicia el servidor y deja abierta la terminal.

   ```powershell
   php -S 127.0.0.1:8003 -t public
   ```

Abre [Coda en el navegador](http://127.0.0.1:8003/index.php). Para detener el servidor, pulsa Ctrl+C.

## Ejecutar Playwright en Windows

Usa otra ventana de PowerShell en la raíz del proyecto. Se necesitan Node.js con npm, Microsoft Edge, PHP y MySQL activo. La suite inicia su propio servidor en el puerto **8015** y trabaja en la base aislada **`coda_playwright`**. El usuario de MySQL necesita permisos para crear y usar esa base.

### Preparar el entorno

```powershell
Set-Location C:\laragon\www\Coda-Crud
npm.cmd ci
$env:CODA_QA = '1'
try {
    npm.cmd run prepare:qa
} finally {
    Remove-Item Env:CODA_QA
}
```

La preparación comprueba el nombre de la base y verifica que haya 24 títulos. Si la carpeta local tiene otro nombre, ajusta la ruta de `Set-Location`.

### Ver el registro de un libro en Edge (HU-05)

```powershell
npx.cmd playwright test tests/registro.spec.js --grep HU-05 --headed
```

Playwright registra un título único, recarga el listado y vuelve a buscarlo. La prueba exige una sola fila con ese título, «Autor de prueba» y el precio 120.50. Al terminar, la rutina de limpieza elimina el registro temporal por su ID y título. Para ver la captura, abre el reporte y selecciona **HU-05 → Registro después de recargar**.

### Ejecutar las 15 pruebas y abrir el reporte

```powershell
npm.cmd test
npx.cmd playwright show-report output/playwright/reporte
```

El reporte corresponde a la última ejecución. También puedes abrirlo justo después de ejecutar solo HU-05. Las capturas se adjuntan al reporte y las trazas se conservan cuando falla una prueba.

### Dónde revisar cada prueba

| Archivo | Qué contiene |
| --- | --- |
| [tests/registro.spec.js](tests/registro.spec.js) | HU-05. Registro y búsqueda después de recargar. |
| [tests/catalogo.spec.js](tests/catalogo.spec.js) | HU-01 a HU-04 y HU-09 a HU-11. Paginación, búsqueda, disponibilidad, portadas, móvil y teclado. |
| [tests/gestion.spec.js](tests/gestion.spec.js) | HU-06 a HU-08 y HU-12. Edición, validación, eliminación y corrección de errores. |
| [tests/fixtures.js](tests/fixtures.js) | Datos temporales, formularios, capturas y limpieza al terminar cada caso. |
| [tests/db.php](tests/db.php) | Preparación de MySQL, consulta del catálogo y eliminación de registros de prueba. |

## Arquitectura

- `config/database.php` define la clase `Database` y configura PDO.
- `models/Tienda.php` y `models/Titulo.php` encapsulan la persistencia. Las consultas se ejecutan mediante sentencias preparadas.
- `app/bootstrap.php` carga la conexión, los modelos y el código compartido. `app/Crud.php` coordina los formularios y listados, y aplica la validación de títulos y tiendas. `app/Web.php` gestiona sesiones, protección CSRF, redirecciones y escape de texto.
- `public/index.php` muestra el catálogo. Las rutas de `public/views/titulos/` y `public/views/tiendas/` delegan las operaciones en `Crud`. Las rutas antiguas `public/form.php`, `public/save.php` y `public/delete.php` redirigen al módulo de títulos. `app/validation.php` pertenece al CRUD anterior.
- `includes/` contiene las vistas compartidas. Su cabecera y pie cargan Bootstrap 5.3.9. El CSS propio está en `public/assets/style.css`.
- `app/portadas.php` asocia los libros con imágenes de referencia en `public/assets/portadas/`. El catálogo muestra una cubierta tipográfica cuando falta la imagen o falla su carga. Las fuentes se detallan a continuación.

## Fuentes de las portadas

| Obra del catálogo | Edición reproducida y procedencia | Condiciones indicadas en la fuente | Archivo |
|---|---|---|---|
| Don Quijote de la Mancha, Miguel de Cervantes | Portada interior de la primera parte. Madrid, Juan de la Cuesta, 1605. Digitalización de la Biblioteca Nacional de España. [Ficha y original en Wikimedia Commons](https://commons.wikimedia.org/wiki/File:El_ingenioso_hidalgo_don_Quijote_de_la_Mancha.jpg) | Dominio público, Public Domain Mark 1.0 | public/assets/portadas/quijote-1605.jpg |
| Cuentos de la selva, Horacio Quiroga | Cubierta de la primera edición de Cuentos de la selva para los niños. Buenos Aires, Cooperativa Editorial Buenos Aires, 1918. Escaneo de HathiTrust / Internet Archive. [Ficha y original en Wikimedia Commons](https://commons.wikimedia.org/wiki/File:Cuentos_de_la_selva_para_los_niños_(1918)_cover.jpg) | Escaneo de obra de dominio público, Public Domain Mark 1.0 | public/assets/portadas/selva-1918.jpg |

Los originales se comprobaron con los SHA-1 publicados en sus fichas. La cubierta tipográfica por defecto se dibuja con CSS y el título del registro.
