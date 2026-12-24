<?php
/**
 * Elimina las tablas de la Gestión Documental propia (`gd_*`, migraciones
 * 2026_12_22_000102 a 000106), con sus datos: sus pantallas se eliminaron y la
 * reemplaza la de AMS, que no las lee. Solo se nombran esas trece; las de
 * Documentos de Calidad (`calprocesos`, `calgestiondoc`…) son de otro módulo.
 *
 * No se puede deshacer. Ejecutarla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    /** Cada tabla antes de la que referencia. */
    private const TABLES = [
        'gd_eliminacion_observacion',
        'gd_eliminacion_det',
        'gd_eliminacion',
        'gd_transferencia_det',
        'gd_transferencia',
        'gd_prestamo',
        'gd_expediente_acceso',
        'gd_documento',
        'gd_expediente',
        'gd_ubicacion',
        'gd_trd_tipo',
        'gd_trd_serie',
        'gd_trd_version',
    ];

    public function up(){
        foreach (self::TABLES as $tabla) {
            $this->con->update("DROP TABLE IF EXISTS {$tabla}", []);
        }
    }

    public function down(){}
};
