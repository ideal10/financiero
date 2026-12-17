<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        // Columnas 'meta' requeridas por vw_ejecucion_gastos
        $tablasMeta = [
            'ccpet_adiciones',
            'ccpet_reducciones',
            'ccpet_traslados',
            'ccpetcdp_detalle',
            'ccpetrp_detalle',
            'tesoordenpago_det',
            'tesoegresosnomina_det',
        ];

        foreach ($tablasMeta as $tabla) {
            $this->schema->addColumnIfNotExists($tabla, 'meta', [
                'type' => 'string',
                'length' => 200,
                'nullable' => false,
                'default' => '',
            ]);
        }

        // Columna 'metas' en proyectos de inversión
        $this->schema->addColumnIfNotExists('ccpproyectospresupuesto_presupuesto', 'metas', [
            'type' => 'string',
            'length' => 20,
            'nullable' => false,
            'default' => '',
        ]);

        // Columnas 'area' opcionales requeridas por vw_ejecucion_gastos
        $tablasArea = [
            'ccpetinicialgastosfun',
            'ccpproyectospresupuesto_presupuesto',
            'ccpet_adiciones',
            'ccpet_reducciones',
            'ccpet_traslados',
            'ccpetcdp_detalle',
            'ccpetrp_detalle',
            'tesoordenpago_det',
        ];

        foreach ($tablasArea as $tabla) {
            $this->schema->addColumnIfNotExists($tabla, 'area', [
                'type' => 'string',
                'length' => 10,
                'nullable' => true,
                'default' => null,
            ]);
        }
    }

    public function down(){}
};
