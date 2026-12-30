DROP DATABASE IF EXISTS epd09;
CREATE DATABASE epd09 CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci;

CREATE TABLE epd09.rol (
    id_rol INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL
);

CREATE TABLE epd09.tipo (
    id_tipo INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL
);

CREATE TABLE epd09.usuario (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    apellidos VARCHAR(200) NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    correo_e VARCHAR(50) NOT NULL UNIQUE,
    contrasenya VARCHAR(255) NOT NULL,
    id_rol INT NULL,
    FOREIGN KEY (id_rol) REFERENCES epd09.rol (id_rol)
);

CREATE TABLE epd09.habito (
    id_habito INT AUTO_INCREMENT PRIMARY KEY,
    id_tipo INT NOT NULL,
    descripcion VARCHAR(200) NOT NULL,
    periodicidad CHAR(1) NOT NULL,
    frecuencia INT NOT NULL,
    fecha_comienzo DATE NOT NULL,
    id_cliente INT NOT NULL,
    id_coach INT NOT NULL,
    UNIQUE (id_cliente, id_tipo),
    FOREIGN KEY (id_tipo) REFERENCES epd09.tipo (id_tipo),
    FOREIGN KEY (id_cliente) REFERENCES epd09.usuario (id_usuario),
    FOREIGN KEY (id_coach) REFERENCES epd09.usuario (id_usuario)
);

CREATE TABLE epd09.log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha_hora_accion DATETIME NOT NULL,
    descripcion TEXT(1000) NOT NULL
);

INSERT INTO epd09.rol (nombre) VALUES ('Cliente'), ('Coach'), ('Administrador'), ('Nutricionista'),
    ('Fisioterapeuta'), ('Psicólogo'), ('Recepcionista'), ('Monitor'), ('Médico'), ('Enfermero'), ('Voluntario');

INSERT INTO epd09.tipo (nombre) VALUES ('Caminar'), ('Estirar'), ('Gimnasia'), ('Meditar'), ('Leer'), ('Socializar'),
    ('Escuchar música'), ('Videojuegos'), ('Nadar'), ('Yoga'), ('Bicicleta');

SET @clave = '$2y$12$ANPFFFm4j3WvL/SUSrpBOejK96lpyR5gagalIqRcohfMQAo0alY1O';
INSERT INTO epd09.usuario (apellidos, nombre, correo_e, contrasenya, id_rol) VALUES
    ('García', 'Luis', 'admin@epd.es', @clave, 3),
    ('Gil', 'Lidia', 'lidia@epd.es', @clave, 2),
    ('Ruiz', 'Carlos', 'carlos@epd.es', @clave, 2),
    ('Vázquez', 'Eva', 'eva@epd.es', @clave, 1),
    ('Pérez', 'José Antonio', 'jose@epd.es', @clave, 1),
    ('López', 'Ana', 'ana@epd.es', @clave, 1),
    ('Moreno', 'Pablo', 'pablo@epd.es', @clave, 1);

INSERT INTO epd09.habito (id_tipo, descripcion, periodicidad, frecuencia, fecha_comienzo, id_cliente, id_coach) VALUES
    (1, 'Caminar 30 minutos', 'D', 1, '2026-12-01', 4, 2),
    (2, 'Estiramientos de espalda', 'D', 2, '2026-12-01', 4, 2),
    (4, 'Meditación guiada', 'S', 3, '2026-12-02', 4, 2),
    (5, 'Leer un capítulo', 'D', 1, '2026-12-03', 4, 2),
    (7, 'Escuchar música relajante', 'S', 4, '2026-12-03', 4, 2),
    (10, 'Clase de yoga', 'S', 2, '2026-12-04', 4, 2),
    (1, 'Caminar por el parque', 'S', 3, '2026-12-05', 5, 2),
    (9, 'Nadar 20 largos', 'S', 2, '2026-12-05', 5, 2),
    (3, 'Gimnasia de mantenimiento', 'S', 2, '2026-12-06', 6, 3),
    (6, 'Quedar con amigos', 'Q', 1, '2026-12-07', 6, 3),
    (11, 'Ruta en bicicleta', 'M', 2, '2026-12-08', 6, 3),
    (8, 'Jugar en familia', 'S', 1, '2026-12-09', 7, 3);

INSERT INTO epd09.log (fecha_hora_accion, descripcion)
SELECT '2026-12-10 10:00:00', CONCAT('Luis García (id: 1, Rol: Administrador) ha creado el 10/12/2026 a las 10:00h el registro identificado por el id ', id_habito, ' de la tabla "habito".')
FROM epd09.habito ORDER BY id_habito;
