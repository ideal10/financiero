<?php

class InformePagoRubrosModel extends Mysql {
    private $datos = [];
    function __construct(){
        parent::__construct();

        
    }

    private function selectEgresoOrden($data){
        $strFechaInicial = $data['fecha_inicial'];
        $strFechaFinal = $data['fecha_final'];
        $strBuscar = $data["buscar"];

        $sql = "SELECT DISTINCT 
        det.cuentap as cuenta,
        det.bpim,
        det.indicador_producto as indicador, 
        det.fuente, 
        det.seccion_presupuestal as dependencia, 
        det.codigo_vigenciag as vigencia_gasto, 
        det.medio_pago, 
        det.meta,
        det.productoservicio,
        sum(det.valor) as valor,
        cta.tercero,
        t.razonsocial as tercero_nombre,
        cta.ncuentaban as cuenta_banco
        FROM tesoordenpago_det AS det 
        INNER JOIN tesoegresos AS cab ON det.id_orden = cab.id_orden
        INNER JOIN tesobancosctas cta ON cta.ncuentaban = cab.cuentabanco
        LEFT JOIN terceros t ON t.cedulanit = cta.tercero
        WHERE cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
        AND cab.estado != 'N' 
        AND cab.estado != 'R'
        AND (cta.ncuentaban LIKE '$strBuscar%' OR cta.tercero LIKE '$strBuscar%' OR t.razonsocial LIKE '$strBuscar%')
        GROUP BY det.bpim, 
        det.indicador_producto,
        det.fuente, 
        det.seccion_presupuestal,
        det.codigo_vigenciag, 
        det.medio_pago,
        det.meta,
        det.cuentap,
        cab.cuentabanco";

        $request = $this->select_all($sql);

        foreach($request as $req){
            $key = $this->getKey($req);
            $req["key"] = $key;
            if($req["valor"] > 0){
                $this->datos[] = $req;
            }
        }
    }

    private function selectEgresoNomina($data){
        $strFechaInicial = $data['fecha_inicial'];
        $strFechaFinal = $data['fecha_final'];
        $strBuscar = $data["buscar"];

        $sql = "SELECT DISTINCT
        det.cuentap as cuenta,
        det.bpin as bpim,
        det.indicador_producto as indicador, 
        det.fuente, 
        det.seccion_presupuestal as dependencia, 
        det.vigencia_gasto, 
        det.medio_pago,
        det.meta,
        det.productoservicio,
        sum(det.valordevengado) as valor,
        cta.tercero,
        cta.ncuentaban as cuenta_banco,
        t.razonsocial as tercero_nombre  
        FROM tesoegresosnomina_det AS det
        INNER JOIN tesoegresosnomina AS cab ON det.id_egreso = cab.id_egreso
        INNER JOIN tesobancosctas cta ON cta.ncuentaban = cab.cuentabanco
        LEFT JOIN terceros t ON t.cedulanit = cta.tercero
        WHERE cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
        AND cab.estado = 'S'  
        AND NOT(det.tipo='SE' OR det.tipo='PE' OR det.tipo='DS' OR det.tipo='RE' OR det.tipo='FS')
        AND (cta.ncuentaban LIKE '$strBuscar%' OR cta.tercero LIKE '$strBuscar%' OR t.razonsocial LIKE '$strBuscar%')
        GROUP BY 
        det.bpin,
        det.indicador_producto, 
        det.fuente, 
        det.seccion_presupuestal, 
        det.vigencia_gasto, 
        det.medio_pago,
        det.meta,
        det.cuentap,
        cab.cuentabanco";

        $request = $this->select_all($sql);

        foreach($request as $req){
            $key = $this->getKey($req);
            $req["key"] = $key;
            if($req["valor"] > 0){
                $this->datos[] = $req;
            }
        }

    }

    public function selectDatos($data){
        $rubro = new Rubros();
        

        $this->selectEgresoOrden($data);
        $this->selectEgresoNomina($data);
        
        $llaves = array_unique(array_column($this->datos,"key"));
        $cuentas = [];
        $datos = [];
        $resultado = [];
        
        foreach($llaves as $val){
            foreach($this->datos as $d){
                $llaveBanco = $d["cuenta_banco"].$d["tercero"];
                if(!isset($cuentas[$llaveBanco])){
                    $cuentas[$llaveBanco] = [
                        "nombre" =>$d["tercero_nombre"],
                        "cuenta"=>$d["cuenta_banco"],
                        "documento" => $d["tercero"]
                    ];
                }

                if($val == $d["key"] && !isset($datos[$val])){
                    $arrRubro = $rubro->getRubro($d);
                    
                    $d["nombre_rubro"] = $arrRubro["nombre"];
                    $d["rubro"] = $arrRubro["codigo"];
                    $datos[] = $d;
                }else if($val == $d["key"] && isset($datos[$val])){
                    $datos[$val]["valor"] += $d["valor"];
                }
            }
        }

        foreach($cuentas as $key => $val){
            $detalle = array_filter($datos,function($d) use($key){return $key == $d["cuenta_banco"].$d["tercero"]; });
            $total = 0;
            foreach($detalle as $det){
                $total += $det["valor"];
            }

            $val["detalle"] = $detalle;
            $val["total"] = $total;
            $resultado[] = $val;
        }
        
        return $resultado;
    }

    private function getKey($req){
        $key = $req["tercero"].$req["cuenta_banco"]."-".
        $req["cuenta"]."-".
        $req["bpim"]."-".
        $req["indicador"]."-".
        $req["fuente"]."-".
        $req["dependencia"]."-".
        $req["vigencia_gasto"]."-".
        $req["medio_pago"]."-".
        $req["productoservicio"]."-".
        $req["meta"];
        return $key;
    }
}