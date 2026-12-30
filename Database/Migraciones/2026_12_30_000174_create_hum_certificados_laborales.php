<?php
/**
 * Certificados laborales: la tabla de los expedidos, su documento en "Firmas pdf"
 * (Modules\GestionHumana\DocumentoFirmado) y las normas de su botón, leídas en su página
 * oficial. No repite lo que ya está, así que volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    /** El módulo de los demás documentos de Gestión Humana en adm_firma. */
    private const GESTION_HUMANA = 2;

    private const LLAVE = 'gestion-humana.certificado-laboral';

    /** norma, artículo, enlace, qué dice */
    private const NORMAS = [
        ['Decreto 1083 de 2015', 'Artículo 2.2.2.3.8', 'https://www.funcionpublica.gov.co/eva/gestornormativo/norma.php?i=62866', 'Para acreditar experiencia, la certificación debe decir por lo menos el nombre de la entidad, el tiempo de servicio y las funciones desempeñadas.'],
        ['Código Sustantivo del Trabajo', 'Artículo 57, numeral 7', 'http://www.secretariasenado.gov.co/senado/basedoc/codigo_sustantivo_trabajo_pr001.html', 'En los contratos que rige ese código, el empleador debe certificar al terminar, si el trabajador lo pide, el tiempo de servicio, la labor y el salario.'],
    ];

    public function up(){
        $this->schema->createTableIfNotExists('hum_certificados_laborales', [
            'id' => ['type' => 'id'],
            'contrato_id' => 'INT NOT NULL',
            'fecha' => 'DATE NOT NULL',
            'nombre' => 'VARCHAR(250) NOT NULL',
            'identificacion' => 'VARCHAR(100) NOT NULL',
            'tipo_vinculacion' => 'VARCHAR(20) NOT NULL',
            'tipo_contrato' => 'TINYINT NOT NULL',
            'cargo_id' => 'INT NOT NULL',
            'cargo' => 'VARCHAR(100) NOT NULL',
            'dependencia' => 'VARCHAR(250) NOT NULL',
            'ingreso' => 'DATE NOT NULL',
            'retiro' => 'DATE NULL',
            'salario' => 'DECIMAL(18,2) NULL',
            'dirigido_a' => "VARCHAR(200) NOT NULL DEFAULT ''",
            'funciones' => 'TEXT NOT NULL',
        ], ['indexes' => ['idx_certificado_contrato' => ['contrato_id'], 'idx_certificado_cargo' => ['cargo_id']]]);
        $this->con->update(
            'INSERT INTO adm_firma (nombre, modulo_id, estado, fecha, llave) SELECT ?, ?, 1, ?, ? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM adm_firma WHERE llave = ?)',
            ['Certificado laboral', self::GESTION_HUMANA, '2026-12-30', self::LLAVE, self::LLAVE]
        );
        foreach (self::NORMAS as [$norma, $articulo, $enlace, $dice]) {
            $this->con->update(
                "INSERT INTO hum_normas (concepto, vigencia, norma, articulo, enlace, dice)
                SELECT 'certificado_laboral', NULL, ?, ?, ?, ? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM hum_normas WHERE concepto = 'certificado_laboral' AND norma = ?)",
                [$norma, $articulo, $enlace, $dice, $norma]
            );
        }
    }

    /** La tabla se queda: puede tener certificados. */
    public function down(){}
};
