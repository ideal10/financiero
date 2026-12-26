<?php

// Solo lo que usa Seguimiento PDT por fuentes; Seguimiento PDT está en modules/Planeacion/SeguimientoPdt.
class SeguimientoPdtModel extends Mysql {
    public function __construct(){
        parent::__construct();
    }

    private function getMensaje($porcentaje){
        $msg = "No se ejecutó";

        if($porcentaje < 100 && $porcentaje > 0){
            $msg = "Lo ejecutado está por debajo de lo programado";
        }else if($porcentaje == 100){
            $msg = "Se ejecutó al 100% lo programado";
        }else if($porcentaje > 100){
            $msg = "Se ejecutó más de lo programado";
        }
        
        return $msg;
    }
    
    public function selectDefinitivo($data){
        $inicial = (float)$data['valor'];
        $bpin = $data['bpin'];
        $indicador = $data['indicador'];
        $meta = $data['meta'];
        $periodo = $data['periodo'];
        $fuente = $data['fuente'] ?? "";
        $filtroMeta = $meta !== "" ? "AND meta = '$meta'" : "";

        $sql_adicion = "SELECT COALESCE(SUM(valor),0) AS valot_total_adicion 
        FROM plan_adiciones 
        WHERE fuente LIKE '$fuente%' 
        AND vigencia LIKE '$periodo%' 
        AND programatico LIKE '$indicador%' 
        AND bpim LIKE '$bpin%' 
        $filtroMeta";

        $data_adicion = $this->select($sql_adicion);
        $adicion = (float)$data_adicion["valot_total_adicion"];

        $sql_reduccion = "SELECT COALESCE(SUM(valor),0) AS valor_total_reduccion 
        FROM plan_reducciones 
        WHERE fuente LIKE '$fuente%' 
        AND vigencia LIKE '$periodo%' 
        AND programatico LIKE '$indicador%' 
        AND bpim LIKE '$bpin%' 
        $filtroMeta";

        $data_reduccion = $this->select($sql_reduccion);
        $reduccion = (float)$data_reduccion["valor_total_reduccion"];

        $sql_credito = "SELECT COALESCE(SUM(valor),0) AS valor_total_credito 
        FROM plan_traslados 
        WHERE fuente LIKE '$fuente%' 
        AND vigencia LIKE '$periodo%' 
        AND programatico LIKE '$indicador%' 
        AND bpim LIKE '$bpin%' 
        AND tipo = 'C' $filtroMeta";

        $data_credito = $this->select($sql_credito);
        $credito = (float)$data_credito["valor_total_credito"];

        $sql_contracredito = "SELECT COALESCE(SUM(valor),0) AS valor_total_contracredito 
        FROM plan_traslados 
        WHERE fuente LIKE '$fuente%' 
        AND vigencia LIKE '$periodo%' 
        AND programatico LIKE '$indicador%' 
        AND bpim LIKE '$bpin%' 
        AND tipo = 'R' 
        $filtroMeta";
        
        $data_contracredito = $this->select($sql_contracredito);
        $contracredito = (float)$data_contracredito["valor_total_contracredito"];

        $definitivo = $inicial + ($adicion - $reduccion) + ($credito - $contracredito);
        return $definitivo;
    }

    public function calcularEstadoRubro($data){
        $valor = $this->selectDefinitivo($data);

        $compromisos = $this->selectCompromisos($data);
        
        $nomina = $this->selectNominaNueva($data);
        $orden = $this->selectOrdenPago($data);
        
        $obligaciones = $nomina+$orden;

        $egresoOrden = $this->selectNominaNueva($data);
        $egresoNomina = $this->selectOrdenPago($data);
        
        $pagos = $egresoOrden+$egresoNomina;
        $porcentaje = $valor > 0 ? $obligaciones/$valor : 0;
        $porcentaje = $porcentaje*100;
        
        return [
            "compromisos"=>$compromisos,
            "obligaciones"=>$obligaciones,
            "pagos"=>$pagos,
            "porcentaje"=>number_format($porcentaje,2,'.',''),
            "msg"=>$data['msg'] ? $this->getMensaje($porcentaje) : "",
        ];
    }

    public function selectCompromisos($data){
        $bpin=$data['bpin']; 
        $indicador=$data['indicador'];
        $meta=$data['meta'];
        $periodo=$data['periodo'];
        $fuente = $data['fuente'] ?? "";
        
        $sql = "SELECT COALESCE(sum(det.valor),0) as valor 
        FROM ccpetrp_detalle AS det, ccpetrp cab 
        WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia 
        AND cab.vigencia = $periodo AND det.vigencia = $periodo AND cab.tipo_mov='201' AND det.tipo_mov='201'
        AND det.bpim = '$bpin' AND det.indicador_producto='$indicador' 
        AND (det.meta = '$meta' OR det.meta = '' OR det.meta = 0) AND det.fuente LIKE '$fuente%'";
        $request = $this->select($sql)['valor'];
        return $request;
    }

    public function selectNominaNueva($data){
        $bpin=$data['bpin']; 
        $indicador=$data['indicador'];
        $meta=$data['meta'];
        $periodo=$data['periodo'];
        $fuente = $data['fuente'] ?? "";

        $sql = "SELECT COALESCE(sum(det.valor),0) as valor  
        FROM ccpetrp_detalle AS det
        INNER JOIN ccpetrp AS cab ON cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia
        INNER JOIN humnomina_aprobado AS HN ON cab.vigencia = HN.vigencia AND cab.consvigencia = HN.id_rp 
        WHERE  HN.estado != 'N'  AND cab.tipo_mov='201' AND det.tipo_mov='201' AND cab.vigencia =$periodo AND  HN.vigencia = $periodo
        AND det.bpim = '$bpin' AND det.indicador_producto = '$indicador' 
        AND (det.meta = '$meta' OR det.meta = '' OR det.meta = 0) AND det.fuente LIKE '$fuente%'";
        $valor = $this->select($sql)['valor'];

        $sql = "SELECT coalesce(sum(det.valor),0) as valor  
        FROM ccpetrp_detalle AS det
        INNER JOIN ccpetrp AS cab ON cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia
        INNER JOIN humnomina_aprobado AS HN ON cab.vigencia = HN.vigencia AND cab.consvigencia = HN.id_rp  
        WHERE HN.estado != 'N' AND cab.tipo_mov like '4%' AND det.tipo_mov like '4%'
        AND cab.vigencia =$periodo AND  HN.vigencia = $periodo
        AND det.bpim = '$bpin' AND det.indicador_producto = '$indicador' 
        AND (det.meta = '$meta' OR det.meta = '' OR det.meta = 0) AND det.fuente LIKE '$fuente%'";

        $valorRev = $this->select($sql)['valor'];
        $valor = $valor-$valorRev;
        return $valor;
    }

    public function selectOrdenPago($data){
        $bpin=$data['bpin']; 
        $indicador=$data['indicador'];
        $meta=$data['meta'];
        $periodo=$data['periodo'];
        $fuente = $data['fuente'] ?? "";

        $sql = "SELECT COALESCE(sum(det.valor),0) as valor  
        FROM tesoordenpago_det AS det
        INNER JOIN tesoordenpago AS cab ON cab.id_orden = det.id_orden 
        WHERE cab.estado != 'R' AND cab.estado != 'N' AND det.vigencia = $periodo AND cab.vigencia = $periodo
        AND det.bpim = '$bpin' AND det.indicador_producto = '$indicador' 
        AND (det.meta = '$meta' OR det.meta = '' OR det.meta = 0) AND det.fuente LIKE '$fuente%'";
        $request = $this->select($sql)['valor'];
        return $request;
    }

}
