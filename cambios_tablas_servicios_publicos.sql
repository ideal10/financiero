-- Este cambio se realiza para poder imprimir la facturacion en orden de zona y lado y que los clientes que no tienen asignado ninguna de estas dos van de ultimas
ALTER TABLE `srvclientes` CHANGE `id_zona` `id_zona` INT(11) NULL, CHANGE `id_lado` `id_lado` INT(5) NULL;

-- Creación de tipos de novedades 
CREATE TABLE `srvtipo_novedades` ( `id` INT NOT NULL AUTO_INCREMENT , `nombre` VARCHAR(50) NOT NULL , `estado` ENUM('S','N') NOT NULL , PRIMARY KEY (`id`)) ENGINE = MyISAM;


CREATE TABLE `srvmedidores` ( `id` INT NOT NULL AUTO_INCREMENT , `serial` VARCHAR(15) NOT NULL , `fabricante` VARCHAR(20) NOT NULL , `marca` VARCHAR(15) NOT NULL , `fecha_activacion` DATE NOT NULL , `estado` ENUM('S','N') NOT NULL , PRIMARY KEY (`id`))) ENGINE = MyISAM;
