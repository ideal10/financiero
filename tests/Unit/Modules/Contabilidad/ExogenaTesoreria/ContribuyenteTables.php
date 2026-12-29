<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ExogenaTesoreria;

use Illuminate\Database\Connection;
use Tests\Unit\ThrowawayDatabase;

/** The tables the property tax, industry and commerce and certificate reports read. */
trait ContribuyenteTables
{
    use ThrowawayDatabase;

    private function db(): Connection
    {
        $con = $this->throwawayDatabase();
        foreach ([
            'CREATE TABLE terceros (cedulanit varchar(30), tipodoc varchar(3), persona int, apellido1 varchar(60), apellido2 varchar(60), nombre1 varchar(60), nombre2 varchar(60), razonsocial varchar(200), direccion varchar(200), telefono varchar(30), celular varchar(30), email varchar(100))',
            'CREATE TABLE configbasica (nit varchar(20), sigla varchar(20), razonsocial varchar(100), depto varchar(5), mnpio varchar(5), estado varchar(1))',
            'CREATE TABLE admbloqueoanio (anio varchar(4), bloqueado varchar(1))',
            'CREATE TABLE tesoindustria (id_industria int, tercero varchar(30), estado varchar(1), ageliquidado varchar(4), fecha date)',
            'CREATE TABLE tesoindustria_ciiu (id_industria int, codigociiu varchar(10), ingreso double)',
            'CREATE TABLE tesoindustria_det (id_industria int, industria double, avisos double, bomberil double)',
            'CREATE TABLE exogena_cab (id_exo int, vigencia int, descripcion varchar(100), estado varchar(1))',
            'CREATE TABLE exogena_det (id_exo int, concepto varchar(5), tercero varchar(30), valor double)',
            'CREATE TABLE exogena_cab_2276 LIKE exogena_cab',
            'CREATE TABLE exogena_det_2276 LIKE exogena_det',
            'CREATE TABLE contcodigosinternos (codigo varchar(5), nombre varchar(200), estado varchar(1))',
            'CREATE TABLE contexogenaconceptos (codigo varchar(5), formato varchar(5), nombre varchar(200), estado varchar(1))',
            'CREATE TABLE humnomina (id_nom int, vigencia int, estado varchar(1))',
            'CREATE TABLE humnomina_det (id_nom int, cedulanit varchar(30), salud double, pension double, fondosolid double)',
            "INSERT INTO configbasica VALUES ('800', '0', 'Alcaldía', '50', '223', 'S')",
        ] as $sql) {
            $con->query($sql);
        }

        return $this->throwawayConnection();
    }
}
