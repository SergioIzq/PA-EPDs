
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `epd9` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `epd9`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `habito` (
  `id_habito` int(11) NOT NULL AUTO_INCREMENT,
  `id_tipo` int(11) NOT NULL,
  `descripción` varchar(200) NOT NULL,
  `periodicidad` char(1) NOT NULL CHECK (`periodicidad` in ('D','S','Q','M')),
  `frecuencia` int(11) NOT NULL CHECK (`frecuencia` > 0),
  `fecha_comienzo` date NOT NULL,
  `id_cliente` int(11) NOT NULL,
  `id_coach` int(11) NOT NULL,
  PRIMARY KEY (`id_habito`),
  UNIQUE KEY `id_cliente` (`id_cliente`,`id_tipo`),
  KEY `id_tipo` (`id_tipo`),
  KEY `id_coach` (`id_coach`),
  CONSTRAINT `habito_ibfk_1` FOREIGN KEY (`id_tipo`) REFERENCES `tipo` (`id_tipo`),
  CONSTRAINT `habito_ibfk_2` FOREIGN KEY (`id_cliente`) REFERENCES `usuario` (`id_usuario`),
  CONSTRAINT `habito_ibfk_3` FOREIGN KEY (`id_coach`) REFERENCES `usuario` (`id_usuario`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
INSERT INTO `habito` VALUES (1,1,'Dar un paseo de veinte minutos','D',1,'2026-12-01',4,2);
INSERT INTO `habito` VALUES (2,2,'Estirar los hombros y la espalda','S',2,'2026-12-02',5,2);
INSERT INTO `habito` VALUES (3,3,'Practicar respiración consciente','Q',3,'2026-12-03',6,2);
INSERT INTO `habito` VALUES (4,4,'Leer un capítulo antes de dormir','M',1,'2026-12-04',7,2);
INSERT INTO `habito` VALUES (5,5,'Escuchar una lista de música tranquila','D',2,'2026-12-05',8,2);
INSERT INTO `habito` VALUES (6,6,'Quedar con amigos','S',3,'2026-12-06',9,2);
INSERT INTO `habito` VALUES (7,7,'Nadar en la piscina municipal','Q',1,'2026-12-07',10,3);
INSERT INTO `habito` VALUES (8,8,'Hacer una ruta por el parque','M',2,'2026-12-08',11,3);
INSERT INTO `habito` VALUES (9,9,'Tomar un vaso de agua al levantarse','D',3,'2026-12-09',12,3);
INSERT INTO `habito` VALUES (10,10,'Hacer una pausa sin pantallas','S',1,'2026-12-10',4,2);
INSERT INTO `habito` VALUES (11,11,'Asistir a una clase de baile','Q',2,'2026-12-11',5,2);
INSERT INTO `habito` VALUES (12,12,'Hacer ejercicios de movilidad','M',3,'2026-12-12',6,2);
INSERT INTO `habito` VALUES (13,1,'Dar un paseo de veinte minutos','D',1,'2026-12-13',7,2);
INSERT INTO `habito` VALUES (14,2,'Estirar los hombros y la espalda','S',2,'2026-12-14',8,2);
INSERT INTO `habito` VALUES (15,3,'Practicar respiración consciente','Q',3,'2026-12-15',9,2);
INSERT INTO `habito` VALUES (16,4,'Leer un capítulo antes de dormir','M',1,'2026-12-16',10,3);
INSERT INTO `habito` VALUES (17,5,'Escuchar una lista de música tranquila','D',2,'2026-12-17',11,3);
INSERT INTO `habito` VALUES (18,6,'Quedar con amigos','S',3,'2026-12-18',12,3);
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fecha_hora_accion` datetime NOT NULL,
  `descripcion` text NOT NULL CHECK (char_length(`descripcion`) <= 1000),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
INSERT INTO `log` VALUES (1,'2026-12-01 09:00:00','Luis García (usuario 2, rol coach) ha creado el 01/12/2026 09:00:00. Tabla habito, registro 1.');
INSERT INTO `log` VALUES (2,'2026-12-02 09:00:00','Luis García (usuario 2, rol coach) ha creado el 02/12/2026 09:00:00. Tabla habito, registro 2.');
INSERT INTO `log` VALUES (3,'2026-12-03 09:00:00','Luis García (usuario 2, rol coach) ha creado el 03/12/2026 09:00:00. Tabla habito, registro 3.');
INSERT INTO `log` VALUES (4,'2026-12-04 09:00:00','Luis García (usuario 2, rol coach) ha creado el 04/12/2026 09:00:00. Tabla habito, registro 4.');
INSERT INTO `log` VALUES (5,'2026-12-05 09:00:00','Luis García (usuario 2, rol coach) ha creado el 05/12/2026 09:00:00. Tabla habito, registro 5.');
INSERT INTO `log` VALUES (6,'2026-12-06 09:00:00','Luis García (usuario 2, rol coach) ha creado el 06/12/2026 09:00:00. Tabla habito, registro 6.');
INSERT INTO `log` VALUES (7,'2026-12-07 09:00:00','Mar Ramos (usuario 3, rol coach) ha creado el 07/12/2026 09:00:00. Tabla habito, registro 7.');
INSERT INTO `log` VALUES (8,'2026-12-08 09:00:00','Mar Ramos (usuario 3, rol coach) ha creado el 08/12/2026 09:00:00. Tabla habito, registro 8.');
INSERT INTO `log` VALUES (9,'2026-12-09 09:00:00','Mar Ramos (usuario 3, rol coach) ha creado el 09/12/2026 09:00:00. Tabla habito, registro 9.');
INSERT INTO `log` VALUES (10,'2026-12-10 09:00:00','Luis García (usuario 2, rol coach) ha creado el 10/12/2026 09:00:00. Tabla habito, registro 10.');
INSERT INTO `log` VALUES (11,'2026-12-11 09:00:00','Luis García (usuario 2, rol coach) ha creado el 11/12/2026 09:00:00. Tabla habito, registro 11.');
INSERT INTO `log` VALUES (12,'2026-12-12 09:00:00','Luis García (usuario 2, rol coach) ha creado el 12/12/2026 09:00:00. Tabla habito, registro 12.');
INSERT INTO `log` VALUES (13,'2026-12-13 09:00:00','Luis García (usuario 2, rol coach) ha creado el 13/12/2026 09:00:00. Tabla habito, registro 13.');
INSERT INTO `log` VALUES (14,'2026-12-14 09:00:00','Luis García (usuario 2, rol coach) ha creado el 14/12/2026 09:00:00. Tabla habito, registro 14.');
INSERT INTO `log` VALUES (15,'2026-12-15 09:00:00','Luis García (usuario 2, rol coach) ha creado el 15/12/2026 09:00:00. Tabla habito, registro 15.');
INSERT INTO `log` VALUES (16,'2026-12-16 09:00:00','Mar Ramos (usuario 3, rol coach) ha creado el 16/12/2026 09:00:00. Tabla habito, registro 16.');
INSERT INTO `log` VALUES (17,'2026-12-17 09:00:00','Mar Ramos (usuario 3, rol coach) ha creado el 17/12/2026 09:00:00. Tabla habito, registro 17.');
INSERT INTO `log` VALUES (18,'2026-12-18 09:00:00','Mar Ramos (usuario 3, rol coach) ha creado el 18/12/2026 09:00:00. Tabla habito, registro 18.');
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rol` (
  `id_rol` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  PRIMARY KEY (`id_rol`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
INSERT INTO `rol` VALUES (3,'administrador');
INSERT INTO `rol` VALUES (1,'cliente');
INSERT INTO `rol` VALUES (2,'coach');
-- perfiles de ejemplo sin permisos en la aplicación
INSERT INTO `rol` VALUES (4,'orientador'),(5,'coordinador'),(6,'nutricionista'),
(7,'fisioterapeuta'),(8,'monitor'),(9,'psicólogo'),(10,'recepcionista'),(11,'mediador');
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tipo` (
  `id_tipo` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  PRIMARY KEY (`id_tipo`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
INSERT INTO `tipo` VALUES (11,'Bailar');
INSERT INTO `tipo` VALUES (9,'Beber agua');
INSERT INTO `tipo` VALUES (1,'Caminar');
INSERT INTO `tipo` VALUES (10,'Descansar');
INSERT INTO `tipo` VALUES (5,'Escuchar música');
INSERT INTO `tipo` VALUES (2,'Estirar');
INSERT INTO `tipo` VALUES (12,'Hacer gimnasia');
INSERT INTO `tipo` VALUES (4,'Leer');
INSERT INTO `tipo` VALUES (3,'Meditar');
INSERT INTO `tipo` VALUES (8,'Montar en bici');
INSERT INTO `tipo` VALUES (7,'Nadar');
INSERT INTO `tipo` VALUES (6,'Socializar');
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuario` (
  `id_usuario` int(11) NOT NULL AUTO_INCREMENT,
  `apellidos` varchar(200) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `correo_e` varchar(50) NOT NULL,
  `contrasenya` varchar(255) NOT NULL,
  `id_rol` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `correo_e` (`correo_e`),
  KEY `id_rol` (`id_rol`),
  CONSTRAINT `usuario_ibfk_1` FOREIGN KEY (`id_rol`) REFERENCES `rol` (`id_rol`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
INSERT INTO `usuario` VALUES (1,'Vega','Inés','admin@example.com','$2y$12$pBF/ESeYVgi2mmlnZPCaKerPx./rOXu2fuzMT/60.0g8ZG8FJoAL.',3);
INSERT INTO `usuario` VALUES (2,'García','Luis','coach@example.com','$2y$12$/c1CwvddRaFhU1TxxoSgd.CNqlpjl6mGbWblICuG83f.MdfMoIU26',2);
INSERT INTO `usuario` VALUES (3,'Ramos','Mar','coach2@example.com','$2y$12$Va.GFfHThqju7P8o4YJchOEum1xf9Nv4k6YBLlzbpg/4ywrP4wkue',2);
INSERT INTO `usuario` VALUES (4,'Vázquez','Eva','cliente@example.com','$2y$12$yEIfwkL7HiClcXpuR8Hn8OgsgMhheB3HDUpzdqHlJZOgs1L8EhfJK',1);
INSERT INTO `usuario` VALUES (5,'Moreno','Juan','juan@example.com','$2y$12$FdHhyk7DaGoswlMVu/DUvurQUrgn15uzcGFpAzXCiJ7R.MHkjLpr.',1);
INSERT INTO `usuario` VALUES (6,'Cruz','Alba','alba@example.com','$2y$12$8RsdgD.YldGGxa89Ij4/lO22JK4mX88s6SGnWVSIvtp9r1Nky5Zhq',1);
INSERT INTO `usuario` VALUES (7,'Torres','Sofía','sofia@example.com','$2y$12$f5Um.n.tss1NMVWC2gHIHekTosHMg6dgdoOBBYBwEeO/v8hEwD6nu',1);
INSERT INTO `usuario` VALUES (8,'Luna','Hugo','hugo@example.com','$2y$12$gldgCCDvpIjYtp7e8D/L7uSaozV/e5qUbFHyGTEFph7Tck1qITYsy',1);
INSERT INTO `usuario` VALUES (9,'Ruiz','Pablo','pablo@example.com','$2y$12$/eYWl1Z3NxlgPCjVaRmpBe7.Cm98LbQUaaaGk/tzcutf93NBMd/Zy',1);
INSERT INTO `usuario` VALUES (10,'Gil','Celia','celia@example.com','$2y$12$Oqww12vrCVaXHpKpq4MeUuKi0VkFB2FdFoi2I2TL3OrQ77DkqZwfW',1);
INSERT INTO `usuario` VALUES (11,'López','Andrés','andres@example.com','$2y$12$2NuU2ffiMGn/4GwEy03VpebJPd7kZC0AklR01.CJ1fVIUK/Z0JQpW',1);
INSERT INTO `usuario` VALUES (12,'Suárez','Elena','elena@example.com','$2y$12$tTkCo8LrAuFgFcTkF2uyPuVztLWv640cxik9YMKinZrGPRNCnfLHG',1);
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;

