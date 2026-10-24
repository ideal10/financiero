<?php
    class DesprendibleNominaModel extends Mysql {
        private $intConsecutivo;
        private $intNomina;
        private $strFechaInicial;
        private $strFechaFinal;
        public function __construct(){
            parent::__construct();
        }
        public function selectLiquidacion(int $intConsecutivo,string $strFechaInicial,string $strFechaFinal, $intMes, string $strCodigo){
            $this->intConsecutivo = $intConsecutivo;
            $this->strFechaInicial = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            
            $condiciones = [" AND cab.tipo = 1"];

            if($intMes != ""){
                $condiciones[] = "cab.mes = '$intMes'";
            }
            if($strCodigo != '00'){
                $condiciones[] = "EXISTS (
                    SELECT 1 
                    FROM humnomina_det det2 
                    WHERE det2.id_nom = det.id_nom 
                    AND det2.tipopago = '$strCodigo'
                )";
            }

            $where = implode(' AND ', $condiciones);

            $sql = "SELECT det.id_nom,
                det.cedulanit as documento,
                det.salbas as salario,
                det.diaslab as dias,
                det.devendias as total,
                det.ibc as valor_ibc,
                det.salud as valor_salud_empleado,
                det.saludemp as valor_salud_empresa,
                det.pension as valor_pension_empleado,
                det.pensionemp as valor_pension_empresa,
                det.fondosolid as valor_fondo,
                det.retefte as valor_retencion,
                det.otrasdeduc as valor_descuento,
                det.totaldeduc as valor_total_descuentos,
                det.netopagar as valor_neto,
                det.cajacf as valor_aporte_ccf,
                det.sena as valor_aporte_sena,
                det.icbf as valor_aporte_icbf,
                det.instecnicos as valor_aporte_inst,
                det.esap as valor_aporte_esap,
                det.basepara as valor_ibc_para,
                det.basearp as valor_ibc_arl,
                det.arp as valor_arl,
                det.totalsalud as valor_total_salud,
                det.totalpension as valor_total_pension,
                det.tipopago as tipo_pago,
                det.idfuncionario as id,
                det.detalle as descripcion,
                vap.nombre as nombre_variable,
                cab.id_nom,
                cab.fecha,
                m.nombre as mes,
                cab.descripcion as concepto,
                cab.vigencia,
                c.nombrecargo as nombre_cargo,
                CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
                ELSE t.razonsocial END AS nombre
                FROM humnomina_det det
                INNER JOIN humnomina cab ON cab.id_nom = det.id_nom
                LEFT JOIN hum_contratos con ON con.id = det.idfuncionario
                LEFT JOIN planaccargos c ON con.cargo_id = c.codcargo
                LEFT JOIN meses m ON cab.mes = m.id
                LEFT JOIN ccpethumvariables vap ON det.tipopago = vap.codigo
                LEFT JOIN terceros t ON det.cedulanit = t.cedulanit
                WHERE cab.estado = 'P' AND det.idfuncionario = $this->intConsecutivo AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal' $where
                ORDER BY det.id_nom DESC";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectDescuentos(int $intConsecutivo,int $intNomina){
            $this->intConsecutivo = $intConsecutivo;
            $this->intNomina = $intNomina;
            $sql = "SELECT valor as total,descripcion as nombre
            FROM humnomina_det_desc
            WHERE contrato_id = $this->intConsecutivo AND id_nom = $this->intNomina AND estado = 'P'";
            $request = $this->select_all($sql);
            return $request;
        }
    }
?>
