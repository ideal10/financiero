<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        
        // Arreglo con TODAS las tablas que participan en la vista vw_ejecucion_ingresos
        $tablas = [
            // Rama 1, 2, 3 (Inicial, Adiciones, Reducciones)
            'ccpetinicialing',
            'ccpet_adiciones',
            'ccpet_reducciones',
            
            // Rama 4 (Recaudo)
            'pptorecibocajappto',
            'tesoreciboscaja',
            
            // Rama 5 (Recaudo)
            'tesoindustriaretencione_ppto',
            'tesoindustriaretenciones_cab',
            
            // Rama 6 (Recaudo)
            'pptosinrecibocajappto',
            'tesosinreciboscaja',
            
            // Rama 7 (Recaudo)
            'pptobienesyservicios',
            'tesobienesservicios',
            
            // Rama 8 (Recaudo)
            'ppto_trans_sin_recibocajappto',
            'trans_sin_recibos_cab',
            
            // Rama 9 (Recaudo)
            'ppto_trans_impuesto_vehicular',
            'trans_recaudo_impuesto',
            
            // Rama 10 (Recaudo)
            'pptonotasbanppto',
            'tesonotasbancarias_cab',
            
            // Rama 11 (Recaudo)
            'pptoingtranppto',
            'tesorecaudotransferencia',
            
            // Rama 12 (Recaudo)
            'pptoretencionpago',
            'tesoegresos',
            
            // Rama 13 (Recaudo)
            'pptoretencionotrosegresos',
            'tesopagotercerosvigant',
            
            // Rama 14 (Recaudo)
            'pptoretencionpago', // Ya estaba arriba, pero se usa de nuevo
            'tesopagotercerosvigant',
            
            // Rama 15 (Recaudo)
            'pptoretencionpago',
            'tesoordenpago',
            
            // Rama 16 (Recaudo)
            'srv_recaudo_factura_ppto',
            'srv_recaudo_factura',
            
            // Rama 17 (Recaudo)
            'srv_acuerdo_ppto',
            'srv_acuerdo_cab',
            
            // Rama 18 (Recaudo)
            'tesosuperavit',
            'tesosuperavit_det',
            
            // Rama 19 (Recaudo)
            'ccpet_reversion_rubros',
            'ccpet_reversion_rubros_det'
        ];
        
        foreach(array_unique($tablas) as $tabla) {
            $this->con->update("ALTER TABLE {$tabla} CONVERT TO CHARACTER SET latin1 COLLATE latin1_swedish_ci", [0]);
        }


    }

    public function down(){}
};
?>