<?php

class InformePagoRubrosModel extends Mysql {
    private $datos = [];
    private $filtros = [];

    function __construct(){
        parent::__construct();
    }

    private function selectEgresoOrden(){
        $sql = "SELECT DISTINCT
        cab.id_orden,
        cab.id_egreso,
        det.cuentap as cuenta,
        DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha,
        DATE_FORMAT(todet.fecha,'%d/%m/%Y') as fecha_orden,
        det.bpim,
        det.indicador_producto as indicador, 
        det.fuente, 
        det.seccion_presupuestal as dependencia, 
        det.codigo_vigenciag as vigencia_gasto, 
        det.medio_pago, 
        det.meta,
        det.productoservicio,
        det.valor as valor,
        cta.tercero as banco_tercero,
        t.razonsocial as banco_nombre,
        cta.ncuentaban as banco_cuenta,
        cta.cuenta as cuenta_contable,
        con.nombre as cuenta_contable_nombre,
        CASE WHEN te.razonsocial IS NULL OR te.razonsocial = ''
        THEN CONCAT(te.nombre1,' ',te.nombre2,' ',te.apellido1,' ',te.apellido2)
        ELSE te.razonsocial END AS tercero_nombre,
        cab.tercero as tercero_documento
        FROM tesoordenpago_det AS det 
        INNER JOIN tesoegresos AS cab ON det.id_orden = cab.id_orden
        INNER JOIN tesoordenpago todet ON cab.id_orden = todet.id_orden
        INNER JOIN tesobancosctas cta ON cta.ncuentaban = cab.cuentabanco
        INNER JOIN cuentasnicsp con ON cta.cuenta = con.cuenta
        LEFT JOIN terceros t ON t.cedulanit = cta.tercero
        LEFT JOIN terceros te ON te.cedulanit = cab.tercero
        WHERE cab.fecha BETWEEN '{$this->filtros['fecha_inicial']}' AND '{$this->filtros['fecha_final']}' 
        AND cab.estado != 'N' 
        AND cab.estado != 'R'
        {$this->filtros['fuente']}";

        $request = $this->select_all($sql);

        foreach($request as $req){
            $req["key"] = $this->getKey($req);
            $req["tipo"] = "Egreso";
            if($req["valor"] > 0){
                $this->datos[] = $req;
            }
        }
    }

    private function selectEgresoNomina(){
        $sql = "SELECT DISTINCT
        cab.id_orden,
        cab.id_egreso,
        DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha,
        DATE_FORMAT(todet.fecha,'%d/%m/%Y') as fecha_orden,
        det.cuentap as cuenta,
        det.bpin as bpim,
        det.indicador_producto as indicador, 
        det.fuente, 
        det.seccion_presupuestal as dependencia, 
        det.vigencia_gasto, 
        det.medio_pago,
        det.meta,
        det.productoservicio,
        det.valordevengado as valor,
        cta.tercero as banco_tercero,
        t.razonsocial as banco_nombre,
        cta.ncuentaban as banco_cuenta,
        cta.cuenta as cuenta_contable,
        con.nombre as cuenta_contable_nombre,
        CASE WHEN te.razonsocial IS NULL OR te.razonsocial = ''
        THEN CONCAT(te.nombre1,' ',te.nombre2,' ',te.apellido1,' ',te.apellido2)
        ELSE te.razonsocial END AS tercero_nombre,
        cab.tercero as tercero_documento
        FROM tesoegresosnomina_det AS det
        INNER JOIN tesoegresosnomina AS cab ON det.id_egreso = cab.id_egreso
        INNER JOIN humnomina_aprobado AS todet ON cab.id_orden = todet.id_aprob
        INNER JOIN tesobancosctas cta ON cta.ncuentaban = cab.cuentabanco
        INNER JOIN cuentasnicsp con ON cta.cuenta = con.cuenta
        LEFT JOIN terceros t ON t.cedulanit = cta.tercero
        LEFT JOIN terceros te ON te.cedulanit = cab.tercero
        WHERE cab.fecha BETWEEN '{$this->filtros['fecha_inicial']}' AND '{$this->filtros['fecha_final']}' 
        AND cab.estado = 'S'  
        AND NOT(
            det.tipo='SE' OR 
            det.tipo='PE' OR 
            det.tipo='DS' OR 
            det.tipo='RE' OR 
            det.tipo='FS'
        )
        {$this->filtros['fuente']}";

        $request = $this->select_all($sql);

        foreach($request as $req){
            $req["key"] = $this->getKey($req);
            $req["tipo"] = "Egreso de nomina";
            if($req["valor"] > 0){
                $this->datos[] = $req;
            }
        }

    }

    public function selectDatos($data){
        $rubro = new Rubros();
        $this->filtros = $data;
        $this->filtros["fuente"] = $this->filtros["fuente"] != "" ? " AND det.fuente = '{$this->filtros["fuente"]}'": "";
        $filtroRubro = $this->filtros['rubro'] != "" ? $this->filtros['rubro'] : "";

        $this->selectEgresoOrden();
        $this->selectEgresoNomina();
        
        $llaves = array_unique(array_column($this->datos,"key"));
        $cuentas = [];
        $resultado = [];
        
        foreach($this->datos as $d){
            $llaveBanco = $d["key"];
            $arrRubro = $rubro->getRubro($d);
            $codigoRubro = $arrRubro["codigo"];

            if($filtroRubro != ""){
                $coincideCodigo = (strpos($codigoRubro, $filtroRubro) === 0);
                $coincideLlave  = (strpos($llaveBanco, $filtroRubro) === 0);

                if (!$coincideCodigo && !$coincideLlave) {
                    continue;
                }
            }

            if(!isset($cuentas[$llaveBanco])){
                $cuentas[$llaveBanco] = [
                    "nombre" =>$arrRubro["nombre"],
                    "codigo"=>$arrRubro["codigo"],
                ];
            }
        }
        foreach($llaves as $val){
        }

        foreach($cuentas as $key => $val){
            $detalle = array_filter(is_array($this->datos ?? null) ? $this->datos : [],function($d) use($key){return $key == $d["key"]; });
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
        if($req["indicador"] != ""){
           $key =
            $req["indicador"]."-".
            $req["bpim"]."-".
            $req["meta"]."-".
            $req["fuente"]."-".
            $req["dependencia"]."-".
            $req["vigencia_gasto"]."-".
            $req["medio_pago"];
        }else{
            $key =
            $req["cuenta"]."-".
            $req["fuente"]."-".
            $req["dependencia"]."-".
            $req["vigencia_gasto"]."-".
            $req["medio_pago"];
        }
        
        return $key;
    }
}