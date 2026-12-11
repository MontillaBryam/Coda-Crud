SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS tiendas (
    id_tienda INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre_tienda VARCHAR(120) NOT NULL,
    direccion VARCHAR(160) NOT NULL DEFAULT '',
    ciudad VARCHAR(80) NOT NULL DEFAULT '',
    telefono VARCHAR(30) NOT NULL DEFAULT '',
    CONSTRAINT chk_tienda_nombre CHECK (CHAR_LENGTH(TRIM(nombre_tienda)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS publicadores (
    id_pub INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre_pub VARCHAR(120) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS titulos (
    id_titulo INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(150) NOT NULL,
    autor VARCHAR(100) NOT NULL,
    genero VARCHAR(60) NOT NULL DEFAULT '',
    anio_publicacion SMALLINT UNSIGNED NULL,
    precio DECIMAL(10,2) NOT NULL,
    id_pub INT UNSIGNED NOT NULL,
    CONSTRAINT chk_titulo_nombre CHECK (CHAR_LENGTH(TRIM(titulo)) > 0),
    CONSTRAINT chk_titulo_autor CHECK (CHAR_LENGTH(TRIM(autor)) > 0),
    CONSTRAINT chk_titulo_anio CHECK (anio_publicacion BETWEEN 1 AND 9999),
    CONSTRAINT chk_titulo_precio CHECK (precio >= 0),
    CONSTRAINT fk_titulo_publicador FOREIGN KEY (id_pub) REFERENCES publicadores (id_pub)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS titulo_tienda (
    id_titulo INT UNSIGNED NOT NULL,
    id_tienda INT UNSIGNED NOT NULL,
    PRIMARY KEY (id_titulo, id_tienda),
    KEY idx_titulo_tienda_tienda (id_tienda),
    CONSTRAINT fk_disponibilidad_titulo FOREIGN KEY (id_titulo) REFERENCES titulos (id_titulo) ON DELETE CASCADE,
    CONSTRAINT fk_disponibilidad_tienda FOREIGN KEY (id_tienda) REFERENCES tiendas (id_tienda) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO publicadores (nombre_pub) VALUES
    ('Ediciones de la Isla'),
    ('Editorial Horizonte'),
    ('Páginas del Caribe')
ON DUPLICATE KEY UPDATE nombre_pub = publicadores.nombre_pub;

START TRANSACTION;

INSERT INTO publicadores (nombre_pub) VALUES ('Edición por confirmar')
ON DUPLICATE KEY UPDATE nombre_pub = publicadores.nombre_pub;

INSERT INTO titulos (titulo, autor, genero, anio_publicacion, precio, id_pub)
SELECT datos.titulo, datos.autor, datos.genero, datos.anio_publicacion, datos.precio, p.id_pub
FROM (
    SELECT 'Camino real' AS titulo, 'Juan Bosch' AS autor, 'Cuentos' AS genero, 1933 AS anio_publicacion, 550 AS precio
    UNION ALL SELECT 'Cuentos escritos en el exilio', 'Juan Bosch', 'Cuentos', 1962, 650
    UNION ALL SELECT 'Cuentos escritos antes del exilio', 'Juan Bosch', 'Cuentos', 1974, 650
    UNION ALL SELECT 'La muchacha de La Guaira', 'Juan Bosch', 'Cuentos', 1955, 500
    UNION ALL SELECT 'Cien años de soledad', 'Gabriel García Márquez', 'Novela', 1967, 950
    UNION ALL SELECT 'El otoño del patriarca', 'Gabriel García Márquez', 'Novela', 1975, 900
    UNION ALL SELECT 'Crónica de una muerte anunciada', 'Gabriel García Márquez', 'Novela', 1981, 700
    UNION ALL SELECT 'El amor en los tiempos del cólera', 'Gabriel García Márquez', 'Novela', 1985, 950
    UNION ALL SELECT 'La casa de los espíritus', 'Isabel Allende', 'Novela', 1982, 1000
    UNION ALL SELECT 'Eva Luna', 'Isabel Allende', 'Novela', 1987, 850
    UNION ALL SELECT 'Paula', 'Isabel Allende', 'Memorias', 1994, 900
    UNION ALL SELECT 'El amante japonés', 'Isabel Allende', 'Novela', 2015, 950
    UNION ALL SELECT 'Don Quijote de la Mancha', 'Miguel de Cervantes', 'Novela', 1605, 950
    UNION ALL SELECT 'Novelas ejemplares', 'Miguel de Cervantes', 'Novela corta', 1613, 700
    UNION ALL SELECT 'Los trabajos de Persiles y Sigismunda', 'Miguel de Cervantes', 'Novela', 1617, 750
    UNION ALL SELECT 'Viaje al centro de la Tierra', 'Julio Verne', 'Aventura', 1864, 600
    UNION ALL SELECT 'Veinte mil leguas de viaje submarino', 'Julio Verne', 'Aventura', 1870, 750
    UNION ALL SELECT 'La vuelta al mundo en ochenta días', 'Julio Verne', 'Aventura', 1873, 650
    UNION ALL SELECT 'Sentido y sensibilidad', 'Jane Austen', 'Novela', 1811, 800
    UNION ALL SELECT 'Orgullo y prejuicio', 'Jane Austen', 'Novela', 1813, 850
    UNION ALL SELECT 'Emma', 'Jane Austen', 'Novela', 1815, 800
    UNION ALL SELECT 'Cuentos de amor de locura y de muerte', 'Horacio Quiroga', 'Cuentos', 1917, 550
    UNION ALL SELECT 'Cuentos de la selva', 'Horacio Quiroga', 'Cuentos', 1918, 500
    UNION ALL SELECT 'Los desterrados', 'Horacio Quiroga', 'Cuentos', 1926, 550
) AS datos
JOIN publicadores AS p ON p.nombre_pub = 'Edición por confirmar'
WHERE NOT EXISTS (
    SELECT 1 FROM titulos AS t WHERE t.titulo = datos.titulo AND t.autor = datos.autor
);

INSERT INTO tiendas (nombre_tienda, direccion, ciudad, telefono)
SELECT datos.nombre_tienda, datos.direccion, datos.ciudad, datos.telefono
FROM (
    SELECT 'Cuesta Libros - Santo Domingo' AS nombre_tienda, 'Av. 27 de Febrero esq. Abraham Lincoln' AS direccion, 'Santo Domingo' AS ciudad, '809-473-4020' AS telefono
    UNION ALL SELECT 'Cuesta Libros - Santiago', 'Av. Estrella Sadhalá', 'Santiago de los Caballeros', '809-583-0033'
    UNION ALL SELECT 'Librería Paulinas - Santo Domingo', 'Av. Bolívar 203, Gazcue', 'Santo Domingo', '809-685-7542'
    UNION ALL SELECT 'Librería Paulinas - Santiago', 'Calle 16 de Agosto 121', 'Santiago de los Caballeros', '809-583-6452'
    UNION ALL SELECT 'SDQ Lee - Ágora Mall', 'Ágora Mall, segundo nivel', 'Santo Domingo', '849-850-7354'
    UNION ALL SELECT 'Librería San Pablo', 'Av. Abraham Lincoln esq. José Contreras, Zona Universitaria', 'Santo Domingo', '809-563-1148'
    UNION ALL SELECT 'Librería Avante', 'Calle Arzobispo Nouel 53, Ciudad Colonial', 'Santo Domingo', '809-687-1481'
    UNION ALL SELECT 'Librería La Trinitaria', 'Calle Arzobispo Nouel 160, Ciudad Colonial', 'Santo Domingo', '809-682-1032'
    UNION ALL SELECT 'Mamey Librería Café', 'Calle Las Mercedes 315, Ciudad Colonial', 'Santo Domingo', '809-688-9111'
    UNION ALL SELECT 'Librería Cristiana El Camino', 'Av. 27 de Febrero 424, Mirador Norte', 'Santo Domingo', '809-565-2282'
    UNION ALL SELECT 'Librería Cristiana DELE', 'Calle Santiago 454, Gazcue', 'Santo Domingo', '809-689-8462'
    UNION ALL SELECT 'New Horizons Bookshop', 'Av. Sarasota 51, Bella Vista', 'Santo Domingo', '809-533-4915 ext. 501'
) AS datos
WHERE NOT EXISTS (
    SELECT 1 FROM tiendas AS t WHERE t.nombre_tienda = datos.nombre_tienda AND t.ciudad = datos.ciudad
);

COMMIT;
