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

        public static function setComprobanteDet($data){
            $con = new Mysql();
            $arrConcepto = $data['conceptos'];
            $intIdConcepto = $data['concepto'];
            $strCentroCosto = $data['centro'];
            $intIdComp = $data['comprobante'];
            $intConsecutivo = $data['consecutivo'];
            $intValor = $data['valor'];
            $strTercero = $data['tercero'];
            $strDescripcion = $data['descripcion'];
            $strVigencia = $data['vigencia'];
            $intModulo = $data['modulo'];
            $strTipo = $data['tipo'];
            $intEstado = 1;
            $orden = $data['orden'] != "" ? $data['orden'] : "";
            $empleado = $data['empleado'];

            $arrConcepto = empty($arrConcepto) ? getConceptoDet($intIdConcepto,$intModulo,$strTipo,$strCentroCosto) : $arrConcepto;
            $request = 0;
            foreach($arrConcepto as $concepto){

                $debito = $concepto['debito'] == "S" ? $intValor : 0 ;
                $credito = $concepto['debito'] != "S" ? $intValor : 0 ;
                $sql="INSERT INTO comprobante_det (
                    id_comp,
                    cuenta,
                    tercero,
                    centrocosto,
                    detalle,
                    valdebito,
                    valcredito,
                    estado,
                    vigencia,
                    tipo_comp,
                    numerotipo,
                    bodega_ubicacion,
                    cedula_catastral
                )
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)";

                $strIdComp = $intIdComp.' '.$intConsecutivo;
                $arrValuesDet = [
                    $strIdComp,
                    $concepto['cuenta'],
                    $strTercero,
                    $strCentroCosto,
                    $strDescripcion,
                    $debito,
                    $credito,
                    $intEstado,
                    $strVigencia,
                    $intIdComp,
                    $intConsecutivo,
                    $orden,
                    $empleado
                ];

                $request = $con->insert($sql,$arrValuesDet);
            }
            return $request;
        }
    }
?>