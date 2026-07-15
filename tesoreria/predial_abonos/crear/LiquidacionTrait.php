<?php
    require_once '../../../Librerias/vendor/autoload.php';
    require '../../../vendor/autoload.php';

    use AMS\PropertyTax;

    trait LiquidacionTrait{
        /* public function revertLiquidacion($con,$id){
            //ANULO FACTURA
            $sql = "UPDATE factura_predials SET data = (SELECT JSON_REPLACE(data, '$.factura_pagada', false) FROM factura_predials WHERE id =$id),
            deleted_at=NOW() WHERE id =$id";
            mysqli_query($con,$sql);
            //ANULO LIQUIDACIÓN
            $sql = "UPDATE tesoliquidapredial SET estado = 'N' WHERE idpredial = $id";
            mysqli_query($con,$sql);
            $sql = "UPDATE tesoliquidapredial_det SET estado = 'N' WHERE idpredial = $id";
            mysqli_query($con,$sql);
            $sql = "UPDATE tesoliquidapredial_desc SET estado = 'N' WHERE id_predial = $id";
            mysqli_query($con,$sql);

            $sql = "SELECT data FROM factura_predials WHERE id = $id";
            $factura = mysqli_query($this->linkbd,$sql)->fetch_assoc()['data'];
            $factura = json_decode($factura,true);
            $vigencias = $factura['liquidacion']['vigencias'];
            return $vigencias;
        } */

        /**
         * Revierte una liquidación y sus registros relacionados
         *
         * @param mixed $con Conexión a la base de datos (deprecated)
         * @param int $id ID de la factura a revertir
         * @return array Array de vigencias de la factura
         * @throws \Exception Si hay errores en el proceso
         */
        /**
         * @throws \Exception This backs payment agreements/installments
         *         (predial_acuerdos/predial_abonos), a domain with no AMS 0.2
         *         model yet (no Agreement/PaymentPlan concept exists) —
         *         needs its own domain design before it can be bridged.
         */
        public function revertLiquidacion($con, int $id): array
        {
            throw new \Exception("revertLiquidacion: no AMS API endpoint exists yet for payment agreements/installments.");
        }
        
        /**
         * @throws \Exception This backs payment agreements/installments
         *         (predial_acuerdos/predial_abonos), a domain with no AMS 0.2
         *         model yet (no Agreement/PaymentPlan concept exists) —
         *         needs its own domain design before it can be bridged.
         */
        public function insertLiquidacion($con,array $arrData,string $strFecha){
            throw new \Exception("insertLiquidacion: no AMS API endpoint exists yet for payment agreements/installments.");
        }
        public function insertLiquidaPredial($con,array $data,int $idLiquidacion){
            $arrLiquidacion = $data['liquidacion'];
            $arrVigencias = $arrLiquidacion['vigencias'];
            usort($arrVigencias,function($a,$b){return $a['vigencia'] > $b['vigencia']; });
            $strPeriodos = "";
            foreach ($arrVigencias as $e) {
                $strPeriodos.=" ".$e['vigencia'];
            }
            //Cabecera
            $strConcepto = "Años liquidados: ".$strPeriodos;
            $sql = "INSERT INTO tesoliquidapredial(idpredial,codigocatastral,fecha,vigencia,tercero,tasamora,descuento,tasapredial,totaliquida,totalpredial,totalbomb,
            totalmedio,totalinteres,intpredial,intbomb,intmedio,totaldescuentos,concepto,estado,ord,tot)
            VALUES ('$idLiquidacion',
            '{$data['codigo_catastro']}',
            NOW(),
            '{$data['vigencia']}',
            '{$data['documento']}',
            '{$data['interes_vigente']}',
            '{$data['descuento_vigente']}',
            '{$data['tasa']}',
            '{$arrLiquidacion['total_liquidacion']}',
            '{$arrLiquidacion['total_predial']}',
            '{$arrLiquidacion['total_bomberil']}',
            '{$arrLiquidacion['total_ambiental']}',
            '{$arrLiquidacion['total_intereses']}',
            '{$arrLiquidacion['total_predial_intereses']}',
            '{$arrLiquidacion['total_bomberil_intereses']}',
            '{$arrLiquidacion['total_ambiental_intereses']}',
            '{$arrLiquidacion['total_predial_descuento']}',
            '$strConcepto',
            'P',
            '{$data['orden']}',
            '{$data['total']}')";
            mysqli_query($con,$sql);
            //Detalle
            foreach ($arrVigencias as $e) {
                $sql_det = "INSERT INTO tesoliquidapredial_det(idpredial,vigliquidada,avaluo,tasav,predial,intpredial,bomberil,
                intbomb,medioambiente,intmedioambiente,descuentos,totaliquidavig,estado)
                VALUES('$idLiquidacion','{$e['vigencia']}','{$e['valor_avaluo']}','{$e['tasa_por_mil']}','{$e['predial']}',
                '{$e['predial_intereses']}','{$e['bomberil']}','{$e['bomberil_intereses']}','{$e['ambiental']}','{$e['ambiental_intereses']}',
                '{$e['predial_descuento']}','{$e['total_liquidacion']}','S')";
                mysqli_query($con,$sql_det);

                $sql_det = "INSERT INTO tesoliquidapredial_desc(id_predial,cod_catastral,vigencia,descuentointpredial,descuentointbomberil,
                descuentointambiental,val_alumbrado,estado,user)
                VALUES('$idLiquidacion','{$data['codigo_catastro']}','{$e['vigencia']}','{$e['predial_descuento_intereses']}',
                '{$e['bomberil_descuento_intereses']}','{$e['ambiental_descuento_intereses']}',
                '{$e['alumbrado']}','S','$_SESSION[cedulausu]')";
                mysqli_query($con,$sql_det);
            }
            return $strConcepto;
        }

        /**
         * @throws \Exception This backs payment agreements/installments
         *         (predial_acuerdos/predial_abonos), a domain with no AMS 0.2
         *         model yet (no Agreement/PaymentPlan concept exists) —
         *         needs its own domain design before it can be bridged.
         */
        public function insertFactura($con, string $data, int $idAbono) {
            throw new \Exception("insertFactura: no AMS API endpoint exists yet for payment agreements/installments.");
        }

        public function selectInfoPredio($con,$codcatastral,$tercero){
            $property = (new PropertyTax())->lookupProperty($codcatastral, $tercero);

            if (!$property) {
                return null;
            }

            return [
                'id' => $property['id'],
                'codigo_catastro' => $property['cadastral_code'],
                'documento' => $property['identification_number'] ?? null,
                'nombrepropietario' => $property['owner_name'] ?? null,
                'tasa' => $property['rate_per_mille'] ?? null,
                'vigencia' => $property['fiscal_year'] ?? null,
                'destino' => $property['economic_destination'] ?? null,
                'tipopredio' => $property['property_type'] ?? null,
            ];
        }

        /**
         * @throws \Exception This backs payment agreements/installments
         *         (predial_acuerdos/predial_abonos), a domain with no AMS 0.2
         *         model yet (no Agreement/PaymentPlan concept exists) —
         *         needs its own domain design before it can be bridged.
         */
        public function selectEstadoCuenta($con, $id) {
            throw new \Exception("selectEstadoCuenta: no AMS API endpoint exists yet for payment agreements/installments.");
        }

        /**
         * @throws \Exception This backs payment agreements/installments
         *         (predial_acuerdos/predial_abonos), a domain with no AMS 0.2
         *         model yet (no Agreement/PaymentPlan concept exists) —
         *         needs its own domain design before it can be bridged.
         */
        public function selectCodigoBarras($con,$total,$fecha){
            throw new \Exception("selectCodigoBarras: no AMS API endpoint exists yet for payment agreements/installments.");
        }
    }
?>
