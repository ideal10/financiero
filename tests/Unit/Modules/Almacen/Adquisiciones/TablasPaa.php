<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Adquisiciones;

use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * The production tables of the procurement plan, with the numbers 9 and 10
 * in 2026 and 50 in 2025 (ids 1, 2 and 3).
 */
trait TablasPaa
{
    use ThrowawayDatabase;

    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        foreach ([
            "SET SESSION sql_mode = ''",
            'CREATE TABLE contraplancompras (codplan VARCHAR(11) NOT NULL, vigencia VARCHAR(4) NOT NULL, fecharegistro DATE NOT NULL, codelaboradopor VARCHAR(20) NOT NULL, codigosunspsc TEXT NOT NULL,
                descripcion VARCHAR(800) NOT NULL, fechaestinicio DATE NOT NULL, duracionest VARCHAR(20) NOT NULL, modalidad VARCHAR(20) NOT NULL, fuente VARCHAR(800) NOT NULL,
                valortotalest DOUBLE NOT NULL, valorestvigactual DOUBLE NOT NULL, requierevigfut VARCHAR(2) NOT NULL, estadovigfut VARCHAR(14) NOT NULL, estado VARCHAR(1) NOT NULL,
                contacto_respon VARCHAR(255) NOT NULL, clasificador VARCHAR(800) NOT NULL, id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, dias INT NOT NULL DEFAULT 0) DEFAULT CHARSET=latin1',
            'CREATE TABLE plan_modalidad_seleccion (id INT AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(20) NOT NULL, nombre VARCHAR(200) NOT NULL) DEFAULT CHARSET=utf8mb4',
            'CREATE TABLE plan_fuentes_paa (id INT AUTO_INCREMENT PRIMARY KEY, codigo INT NOT NULL, nombre TEXT NOT NULL) DEFAULT CHARSET=utf8mb4',
            'CREATE TABLE productospaa (codigo VARCHAR(10) NOT NULL PRIMARY KEY, nombre VARCHAR(200) NOT NULL, tipo VARCHAR(2) NOT NULL, padre VARCHAR(10) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE admbloqueoanio (anio VARCHAR(4) NOT NULL, bloqueado VARCHAR(1) NOT NULL)',
            'CREATE TABLE inve_certificado_paa (id INT AUTO_INCREMENT PRIMARY KEY, codigo INT, codigo_paa INT, vigencia VARCHAR(4), fecha DATE, estado CHAR(1), valor_solicitado DOUBLE) DEFAULT CHARSET=utf8mb4',
            'CREATE TABLE plan_solicitud_cdp (id INT AUTO_INCREMENT PRIMARY KEY, vigencia VARCHAR(4), consecutivo INT, fecha_solicitud DATE, id_paa INT, objeto TEXT, estado CHAR(1)) DEFAULT CHARSET=utf8mb4',
            'CREATE TABLE adm_firma (id INT PRIMARY KEY, nombre VARCHAR(100), estado INT)',
            'CREATE TABLE adm_firma_det (firma_id INT, usuario INT, cargo VARCHAR(100), fecha_inicial DATE, fecha_final DATE, orden INT)',
            'CREATE TABLE usuarios (id_usu INT PRIMARY KEY, nom_usu VARCHAR(100))',
            "CREATE TABLE auditoria (id BIGINT AUTO_INCREMENT PRIMARY KEY, modulo_id INT, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
                accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir'), ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300), fecha DATETIME NOT NULL,
                consecutivo TEXT NOT NULL, detalle TEXT NOT NULL) DEFAULT CHARSET=utf8mb4",
            "INSERT INTO plan_modalidad_seleccion (codigo, nombre) VALUES ('12', 'CONTRATACION_DIRECTA')",
            "INSERT INTO plan_fuentes_paa (codigo, nombre) VALUES (1, 'Recursos propios')",
            "INSERT INTO productospaa VALUES ('80111701', 'Personal', '5', '', 'S'), ('72154000', 'Clase', '4', '', 'S'), ('80111702', 'Inactivo', '5', '', 'N')",
            "INSERT INTO admbloqueoanio VALUES ('2026', 'N'), ('2025', 'N'), ('2024', 'S')",
            "INSERT INTO contraplancompras (codplan, vigencia, descripcion, valortotalest, estado, modalidad, fuente) VALUES
                ('9', '2026', 'UNO', 1, 'S', '12', '1'), ('10', '2026', 'DOS', 2, 'S', '12', '1'), ('50', '2025', 'TRES', 3, 'S', '12', '1')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }
}
