<?php

class InformePagoRubrosModel extends Mysql {
    function __construct(){
        parent::__construct();
    }

    public function selectEgresoOrden($data){
        $strFechaInicial = $data['fecha_inicial'];
        $strFechaFinal = $data['fecha_final'];
    }

    public function selectData($data){
        $strFechaInicial = $data['fecha_inicial'];
        $strFechaFinal = $data['fecha_final'];
        $strTercero = $data['tercero'];
        $intEgreso = $data['egreso'];

        $sql = "SELECT cab.id_egreso,
        cab.id_orden,
        DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha,
        cab.cuentabanco as cuenta_contable,
        cta.ncuentaban as cuenta_banco,
        cab.tercero,
        cab.valortotal as valor_bruto,
        cab.retenciones as valor_retencion,
        cab.valorpago as valor_neto,
        cab.concepto
        FROM tesoegresos cab
        LEFT JOIN tesoordenpago todet ON cab.id_orden = todet.id_orden
        LEFT JOIN tesobancosctas cta ON cta.ncuentaban = cab.cuentabanco
        LEFT JOIN ccpetrp rp ON todet.id_rp = rp.consvigencia AND rp.vigencia = todet.vigencia 
        WHERE cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
        AND cab.estado = 'S' AND cab.tipo_mov='201' 
        AND cab.tercero like '$strTercero%'
        AND cab.id_egreso like '$intEgreso%'
        ORDER BY cab.id_egreso DESC";
        $request = $this->select_all($sql);

        foreach ($request as &$cab) {
            $sql = "SELECT DISTINCT 
            cuentap as cuenta, 
            fuente, 
            seccion_presupuestal, 
            codigo_vigenciag as vigencia_gasto, 
            medio_pago,
            bpim,
            indicador_producto as indicador, 
            valor,
            meta
            FROM tesoordenpago_det 
            WHERE id_orden = $cab[id_orden]
            GROUP BY cuentap, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago,
            bpim,indicador_producto,meta";
            $detalle = $this->select_all($sql);
            $arrDetalle = [];
            
            foreach ($detalle as $det) {
               $rubro = HelperPresupuesto::orderRubro($det);
               $rubro['valor'] = $det['valor'];
               $arrDetalle[] = $rubro;
            }

            $cab['nombre_tercero'] = $cab['tercero'] != "" ? getNombreTercero($cab['tercero']) : "";
            $cab['nombre_cuenta_contable'] = $cab['tercero_cuenta'] != "" ? getNombreTercero($cab['tercero_cuenta']) : "";
            $cab['detalle'] = $arrDetalle;
        }

        unset($cab);
        return $request;
    }
}