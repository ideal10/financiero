<?php

class AsignacionParametrosIngresoModel extends Mysql {
    public function __construct(){
        parent::__construct();
    }

    public function selectRubrosIngresos($strBuscar){
        $vigencia = getVigenciaActual();


        $sql = "SELECT
                IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.codigo, CONCAT(t1.codigo, '-', t1.codigo_auxiliar)) AS codigo,
                IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.nombre, CONCAT(t1.nombre, '-', t1.nombre_auxiliar)) AS nombre,
                t1.tipo,
                t2.fuente,
                t2.seccion_presupuestal as dependencia,
                secp.nombre as nombre_dependencia,
                t2.vigencia_gasto as vigencia,
                t2.vigencia as vigencia_cuenta,
                vig.nombre as nombre_vigencia,
                t2.medio_pago
            FROM cuentasingresosccpet t1
            INNER JOIN ccpetinicialing t2 ON t1.codigo = t2.cuenta
            INNER JOIN pptoseccion_presupuestal secp ON secp.id_seccion_presupuestal = t2.seccion_presupuestal
            INNER JOIN ccpet_vigenciadelgasto vig ON vig.codigo = t2.vigencia_gasto
            WHERE t2.vigencia = $vigencia AND (t1.nombre LIKE '$strBuscar%' OR t1.codigo LIKE '$strBuscar%' 
            OR t2.fuente LIKE '$strBuscar%')
            GROUP BY t2.cuenta,t2.fuente,t2.seccion_presupuestal,t2.vigencia_gasto,t2.medio_pago";

        $request = $this->select_all($sql);
        $detalleSectorial = $this->selectParametros(1);
        $normas = $this->selectParametros(2);

        foreach ($request as &$pro) {
            $params = $this->selectParametro($pro);

            $pro['nombre_fuente'] = getPaginacionFuentes(1,1,$pro['fuente'])['data'][0]['nombre'];
            $pro['detalle_sectorial'] = ["valor"=>$params['detalle_sectorial'],"opciones"=>$detalleSectorial];
            $pro['aplica_destinacion'] = ["valor"=>$params['aplica_destinacion'],"opciones"=>["SI","NO"]];
            $pro['norma_tipo'] = ["valor"=>$params['norma_tipo'],"opciones"=>$normas];
            $pro['norma_numero'] = $params['norma_numero'];
            $pro['fecha'] = $params['norma_fecha'];
        }

        return $request;
    }

    private function selectParametro($data){
        $cuenta = $data['codigo'];
        $fuente = $data['fuente'];
        
        $sql = "SELECT * FROM param_rubro_ingreso WHERE cuenta = '$cuenta' AND fuente = '$fuente'";
        return $this->select($sql);
    }

    public function insertDatos($data){
        $this->delete("TRUNCATE TABLE param_rubro_ingreso");
        foreach ($data as $det) {
            $sql = "INSERT INTO param_rubro_ingreso(
                cuenta,
                fuente,
                detalle_sectorial,
                aplica_destinacion,
                norma_tipo,
                norma_numero,
                norma_fecha
            ) VALUES (?,?,?,?,?,?,?)";

            $this->insert($sql,[
                $det['codigo'],
                $det['fuente'],
                $det['detalle_sectorial']['valor'],
                $det['aplica_destinacion']['valor'],
                $det['norma_tipo']['valor'],
                $det['norma_numero'],
                $det['fecha']
            ]);
        }
    }

    private function selectParametros($tipo){
        $sql = "SELECT codigo, nombre FROM ccpparametroscuipo WHERE tipo = $tipo AND estado = 'S'";
        $request = $this->select_all($sql);
        return $request;
    }
        

}