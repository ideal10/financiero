<?php
    class RetroactivosModel extends Mysql{
        function __construct(){
            parent::__construct();
        }
        public function selectLiquidaciones(){
            $sql="SELECT cab.id_nom as id,cab.fecha,m.nombre as mes,cab.novedad_id,
            cab.vigencia,cab.estado,cab.descripcion
            FROM humnomina cab
            LEFT JOIN meses m ON cab.mes = m.id
            WHERE cab.estado != 'N' AND cab.retroactivo = 0 ORDER BY cab.id_nom DESC";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectNominaDetalle(int $strLiquidacion){

            $this->strLiquidacion = $strLiquidacion;
            $sql="SELECT fecha
            FROM humnomina cab
            WHERE estado != 'N' AND retroactivo = 0 AND id_nom = $this->strLiquidacion";
            $sqlDet = "SELECT det.id_nom,
                    det.cedulanit as documento,
                    det.salbas as salario,
                    det.diaslab dias,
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
                    det.tipo_contrato,
                    vap.nombre as nombre_variable,
                    det.vinculacion,
                    det.ptto_salario,
                    det.ptto_pago,
                    det.ptto_para,
                    vap.funcionamiento,
                    vap.inversion,
                    vap.gastoscomerc as comercial,
                    det.cc as centro_costo,
                    det.indicador_producto,
                    det.tercero_eps,
                    det.tercero_arl,
                    det.tercero_afp,
                    det.tercero_fondo,
                    CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                    THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
                    ELSE t.razonsocial END AS nombre
                    FROM humnomina_det det
                    LEFT JOIN ccpethumvariables vap ON det.tipopago = vap.codigo
                    LEFT JOIN terceros t ON det.cedulanit = t.cedulanit
                    WHERE det.id_nom = $this->strLiquidacion";
            $fecha = $this->select($sql)['fecha'];
            $request = $this->select_all($sqlDet);
            if(!empty($request)){
                foreach ($request as &$det) {
                    $contrato = getContratoLaboral($det['documento']);
                }
            }
            return $request;
        }
        public function selectNominaHistorico(){

        }
        public function selectNominaDescuentos(int $strLiquidacion){
            $this->strLiquidacion = $strLiquidacion;
            $sql = "SELECT * FROM humnomina_det_desc WHERE id_nom = $this->strLiquidacion";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectVariablesPago(){
            $sql = "SELECT * FROM ccpethumvariables WHERE estado = 'S'";
            $request = $this->select_all($sql);
            if(!empty($request)){
                foreach ($request as &$det) {
                    $sql = "SELECT codigo2 as provision FROM ccpethumvariables_pro WHERE codigo1 = '$det[codigo]'";
                    $det['provisiones'] = array_values(array_column($this->select_all($sql),"provision"));
                    $det['nombre'] = ucfirst(strtolower($det['nombre']));
                }
            }
            return $request;
        }
        public function selectVariablesGenerales(){
            $sql = "SELECT * FROM admfiscales WHERE vigencia = YEAR(NOW())";
            $request = $this->select($sql);
            return $request;
        }
    }
?>
