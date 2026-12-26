<?php
/**
 * El valor de cada recurso del banco de proyectos se guarda con sus partes:
 * inicial, adición, reducción, crédito y contracrédito. `valor` sigue siendo el
 * vigente. Los que ya había se separan con lo que tiene Presupuesto
 * (Modules\Planeacion\BancoProyectos\SeparacionValores).
 *
 * Volver a correrla no separa de nuevo.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const TABLE = 'plan_banco_proyectos_det';

    /** Las que lee la separación. */
    private const SOURCES = [
        'plan_banco_proyectos', 'plan_acuerdos', 'plan_adiciones', 'plan_reducciones', 'plan_traslados', 'ccpetacuerdos', 'ccpet_adiciones', 'ccpet_reducciones',
        'ccpet_traslados', 'ccpproyectospresupuesto', 'ccpproyectospresupuesto_presupuesto',
    ];

    public function up(){
        foreach (['inicial', 'adicion', 'reduccion', 'credito', 'contracredito'] as $column) {
            $this->schema->addColumnIfNotExists(self::TABLE, $column, 'DOUBLE NOT NULL DEFAULT 0');
        }
        if (!empty($this->con->select('SELECT id FROM '.self::TABLE.' WHERE inicial <> 0 OR adicion <> 0 OR credito <> 0 LIMIT 1', []))) {
            return;
        }
        if (!empty($this->schema->missingTables(self::SOURCES))) {
            $this->con->update('UPDATE '.self::TABLE.' SET inicial = valor', []);

            return;
        }
        (new \Modules\Planeacion\BancoProyectos\SeparacionValores(new \Illuminate\Database\MySqlConnection($this->con->getPdo())))->separar();
    }

    /** No se devuelve: `valor` no cambió de sentido y las partes se perderían. */
    public function down(){}
};
