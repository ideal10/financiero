<?php

class InformePagoRubrosModel extends Mysql {
    function __construct(){
        parent::__construct();
    }

    public function selectEgresoOrden($data){
        $strFechaInicial = $data['fecha_inicial'];
        $strFechaFinal = $data['fecha_final'];

        $sql = "SELECT DISTINCT 
        det.bpim,
        det.indicador_producto as indicador, 
        det.fuente, 
        det.seccion_presupuestal, 
        det.codigo_vigenciag as vigencia_gasto, 
        det.medio_pago, 
        det.meta,
        det.valor
        FROM tesoordenpago_det AS det 
        INNER JOIN tesoegresos AS cab ON det.id_orden = cab.id_orden
        LEFT JOIN tesobancosctas cta ON cta.ncuentaban = cab.cuentabanco
        WHERE cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
        AND cab.estado != 'N' 
        AND cab.estado != 'R'
        GROUP BY det.bpim, 
        det.indicador_producto,
        det.fuente, 
        det.seccion_presupuestal,
        det.codigo_vigenciag, 
        det.medio_pago,
        det.meta,
        det.cuentap";

        $request = $this->select_all($sql);
        return $request;
    }

    public function selectDatos($data){
        $egresos = $this->selectEgresoOrden($data);
        dep($egresos);exit;
        
        return $request;
    }
}