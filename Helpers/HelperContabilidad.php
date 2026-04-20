<?php
    class HelperContabilidad{
        public static function getCuentaContable($data){
            $concepto = $data['concepto'];
            $modulo = $data['modulo'];
            $cuentaSector = $data['cuenta_sector'] != "" ? "AND cuenta LIKE '$data[cuenta_sector]%'" : "";
            $cuentaSector = $cuentaSector != "" ? "AND cuenta LIKE '$cuentaSector%'" : "";
            $fecha = $data['fecha'] == "" ? date("Y-m-d") : $data['fecha'];
            $tipo = strtoupper($data['tipo']);
            $centroCosto = $data['centro_costo'];
            $doble = isset($data['doble']) && $data['doble'] ? true : false; 

            $con = new Mysql();
            $sql="(SELECT * FROM conceptoscontables_det
            WHERE estado='S' AND modulo='$modulo' AND codigo='$concepto' AND tipo='$tipo' AND cc='$centroCosto'
            AND fechainicial = fechainicial <= '$fecha'
            AND debito = 'S' $cuentaSector
            ORDER BY fechainicial DESC
            LIMIT 1)
            UNION ALL
            (SELECT * FROM conceptoscontables_det
            WHERE estado='S' AND modulo='$modulo' AND codigo='$concepto' AND tipo='$tipo' AND cc='$centroCosto'
            AND fechainicial = fechainicial <= '$fecha'
            AND credito = 'S' $cuentaSector
            ORDER BY fechainicial DESC
            LIMIT 1)
            ";

            if($doble){
                $request = $con->select_all($sql);
            }else{
                $request = $con->select($sql);
            }

            return $request;
        }
    }
?>