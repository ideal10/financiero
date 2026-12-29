<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ExogenaTesoreria;

use App\Audit\AuditContext;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * The Treasury documents and the format tables the saved exogenous formats
 * read and write, with the columns of production.
 */
trait TesoreriaTables
{
    use ThrowawayDatabase;

    private function treasuryDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $options = ' ENGINE=InnoDB DEFAULT CHARSET=latin1';
        $tables = [
            'tesoparametros (conta_pago INT NOT NULL)',
            "tesoordenpago (id_orden FLOAT NOT NULL, id_comp FLOAT NOT NULL DEFAULT 0, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, id_rp INT NOT NULL DEFAULT 0, cc VARCHAR(4) NOT NULL DEFAULT '01', tercero VARCHAR(30) NOT NULL, conceptorden VARCHAR(300) NOT NULL, valorrp DOUBLE NOT NULL DEFAULT 0, saldo DOUBLE NOT NULL DEFAULT 0, valorpagar DOUBLE NOT NULL, cuentapagar VARCHAR(30) NOT NULL DEFAULT '', valorretenciones DOUBLE NOT NULL DEFAULT 0, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL DEFAULT '201')",
            "tesoegresos (id_egreso DOUBLE NOT NULL, id_orden DOUBLE NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, valortotal DOUBLE NOT NULL, retenciones DOUBLE NOT NULL DEFAULT 0, valorpago DOUBLE NOT NULL, concepto VARCHAR(300) NOT NULL, cheque VARCHAR(40) NOT NULL DEFAULT '', tercero VARCHAR(40) NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL DEFAULT '201')",
            'tesoegresos_det (id_egreso INT NOT NULL, id_orden_det INT NOT NULL DEFAULT 0, id_orden INT NOT NULL)',
            'tesoordenpago_retenciones (id_retencion VARCHAR(10) NOT NULL, id_orden DOUBLE NOT NULL, valor DOUBLE NOT NULL)',
            'tesoretenciones (id VARCHAR(10) NOT NULL, codigo VARCHAR(10) NOT NULL, iva VARCHAR(1) NOT NULL)',
            'tesoretenciones_det (codigo VARCHAR(10) NOT NULL, destino VARCHAR(2) NOT NULL)',
            "tesoegresosnomina (id_egreso DOUBLE NOT NULL, id_orden DOUBLE NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, valortotal DOUBLE NOT NULL, retenciones DOUBLE NOT NULL, valorpago DOUBLE NOT NULL, concepto VARCHAR(500) NOT NULL, cheque VARCHAR(40) NOT NULL DEFAULT '', tercero VARCHAR(40) NOT NULL, estado VARCHAR(1) NOT NULL)",
            'tesoegresosnomina_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_egreso INT NOT NULL, tipo VARCHAR(2) NOT NULL, tercero VARCHAR(20) NOT NULL, valor DOUBLE NOT NULL, ndes VARCHAR(6) NOT NULL, valordevengado DOUBLE NOT NULL)',
            'humparametrosliquida (cajacompensacion VARCHAR(10), icbf VARCHAR(10), sena VARCHAR(10), iti VARCHAR(10), esap VARCHAR(10), arp VARCHAR(10))',
            'admfiscales (vigencia VARCHAR(4), cajas VARCHAR(20), icbf VARCHAR(20), sena VARCHAR(20), iti VARCHAR(20), esap VARCHAR(20), indiceinca VARCHAR(20))',
            'admbloqueoanio (anio VARCHAR(4), bloqueado VARCHAR(1))',
            "terceros (id_tercero INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre1 VARCHAR(100) NOT NULL DEFAULT '', nombre2 VARCHAR(100) NOT NULL DEFAULT '', apellido1 VARCHAR(100) NOT NULL DEFAULT '', apellido2 VARCHAR(100) NOT NULL DEFAULT '', razonsocial VARCHAR(200) NOT NULL DEFAULT '', direccion VARCHAR(100) NOT NULL DEFAULT '', persona INT NOT NULL DEFAULT 1, tipodoc VARCHAR(5) NOT NULL DEFAULT '', cedulanit VARCHAR(20) NOT NULL, codver VARCHAR(2) NOT NULL DEFAULT '', depto VARCHAR(4) NOT NULL DEFAULT '', mnpio VARCHAR(4) NOT NULL DEFAULT '')",
            'contcodigosinternos (idnum DOUBLE NOT NULL PRIMARY KEY, codigo VARCHAR(5) NOT NULL, nombre VARCHAR(200) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'contcodigosinternos_det (iddet DOUBLE NOT NULL PRIMARY KEY, idnum DOUBLE NOT NULL, codigo VARCHAR(4) NOT NULL, nombre VARCHAR(200) NOT NULL, concepto VARCHAR(40), estado VARCHAR(1) NOT NULL)',
            'ccpethumvariables (codigo VARCHAR(4) NOT NULL, nombre VARCHAR(200) NOT NULL)',
            'humnomina (id_nom INT, vigencia VARCHAR(4), estado VARCHAR(1))',
            'humnomina_det (id_nom INT, cedulanit VARCHAR(20), salud DOUBLE, pension DOUBLE, fondosolid DOUBLE)',
            'hum_retencionesfun (docfuncionario VARCHAR(20), valorretencion DOUBLE, vigencia VARCHAR(4), estado VARCHAR(1))',
            'auditoria (modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL, accion VARCHAR(50) NOT NULL, ip VARCHAR(50) NOT NULL, nombre_funcion VARCHAR(100) NOT NULL, fecha DATETIME NOT NULL, consecutivo VARCHAR(50) NOT NULL, detalle TEXT NOT NULL)',
        ];
        foreach (['', '_1001_2276', '_1009', '_2276'] as $suffix) {
            $source = $suffix === '_1001_2276' ? 'tipoegreso' : 'tipoegre';
            $type = $suffix === '_2276' ? ', tipo VARCHAR(10) NOT NULL' : '';
            $key = $suffix === '_2276' ? 'id_exo, concepto, id_egre, tipoegre, tipo' : "id_exo, id_egre, {$source}";
            $tables[] = "exogena_cab{$suffix} (id_exo INT NOT NULL PRIMARY KEY, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, descripcion VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL)";
            [$id, $key] = $suffix === '_1001_2276' ? ['id INT NOT NULL AUTO_INCREMENT, ', 'id'] : ['', $key];
            $tables[] = "exogena_det{$suffix} ({$id}id_exo INT NOT NULL, concepto VARCHAR(5) NOT NULL, id_egre DOUBLE NOT NULL, id_cxp DOUBLE NOT NULL, fecha DATE NOT NULL, tercero VARCHAR(30) NOT NULL, detalle VARCHAR(300) NOT NULL, valor DOUBLE NOT NULL, retefte DOUBLE NOT NULL, reteiva DOUBLE NOT NULL, {$source} VARCHAR(2) NOT NULL{$type}, PRIMARY KEY ({$key}))";
        }
        foreach ($tables as $table) {
            $con->query('CREATE TABLE '.$table.$options);
        }
        foreach ([
            "INSERT INTO admbloqueoanio VALUES ('2025', 'N'), ('2024', 'S')",
            'INSERT INTO tesoparametros VALUES (1)',
            "INSERT INTO terceros (nombre1, apellido1, cedulanit, tipodoc) VALUES ('ANA', 'PEÑA', '100', '13')",
            "INSERT INTO terceros (razonsocial, persona, cedulanit, tipodoc) VALUES ('CAJA SAS', 2, '900', '31')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    private function audit(): AuditContext
    {
        return new AuditContext(12, 1820, 7, '10.0.0.1', '2026-12-28 09:00:00');
    }

    /**
     * @return list<list<string|null>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return array_map(static fn (array $row): array => array_map(static fn (mixed $value): ?string => $value === null ? null : (string) $value, $row), $con->query($sql)->fetch_all());
    }
}
