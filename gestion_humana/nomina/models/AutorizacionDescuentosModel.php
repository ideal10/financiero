<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    session_start();
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    class AutorizacionDescuentosModel extends Mysql{
        private $intConsecutivo;
        private $strDescripcion;
        private $strFecha;
        private $intContrato;
        private $intValorDeuda;
        private $intValorCuota;
        private $intCuotas;
        private $strVariablePago;
        private $strVariableRetencion;
        private $strModoPago;
        private $strTercero;

        function __construct(){
            parent::__construct();
        }

        public function insertData(string $strDescripcion,string $strFecha, int $intContrato, float $intValorDeuda,int $intCuotas,
            string $strModoPago, string $strVariableRetencion,string $strTercero ){
            $this->strDescripcion = $strDescripcion;
            $this->strFecha = $strFecha;
            $this->intContrato = $intContrato;
            $this->intValorDeuda = $intValorDeuda;
            $this->intCuotas = $intCuotas;
            $this->strModoPago = $strModoPago;
            $this->strVariableRetencion = $strVariableRetencion;
            $this->strTercero = $strTercero;
            $sql="INSERT INTO humretenempleados(descripcion, id_retencion, fecha, empleado, deuda, ncuotas,
            estado, idfuncionario, modo_pago) VALUES(?,?,?,?,?,?,?,?,?)";
            $request = $this->insert($sql,[
                $this->strDescripcion,
                $this->strVariableRetencion,
                $this->strFecha,
                $this->strTercero,
                $this->intValorDeuda,
                $this->intCuotas,
                "S",
                $this->intContrato,
                $this->strModoPago
            ]);

            return $request;
        }
        public function insertDet(int $intConsecutivo,array $data){
            $this->intConsecutivo = $intConsecutivo;
            foreach ($data as $d) {
                $sql="INSERT INTO humretenempleados_det(cab_id, tipo_pago, cuota, valor,mes, estado) VALUES(?,?,?,?,?,?)";
                $request = $this->insert($sql,[
                    $this->intConsecutivo,
                    $d['tipo_pago'],
                    $d['cuota'],
                    $d['valor'],
                    $d['mes'],
                    "S",
                ]);
            }
            return $request;
        }
        public function updateData(int $intConsecutivo,string $strDescripcion,string $strFecha, int $intContrato, float $intValorDeuda,float $intValorCuota,int $intCuotas,
        string $strModoPago, string $strVariablePago, string $strVariableRetencion,string $strTercero){
            $this->intConsecutivo = $intConsecutivo;
            $this->strDescripcion = $strDescripcion;
            $this->strFecha = $strFecha;
            $this->intContrato = $intContrato;
            $this->intValorDeuda = $intValorDeuda;
            $this->intValorCuota = $intValorCuota;
            $this->intCuotas = $intCuotas;
            $this->strModoPago = $strModoPago;
            $this->strVariablePago = $strVariablePago;
            $this->strVariableRetencion = $strVariableRetencion;
            $this->strTercero = $strTercero;
            $sql="UPDATE humretenempleados SET descripcion=?, id_retencion=?, fecha=?, empleado=?, deuda=?, ncuotas=?,
            sncuotas=?, valorcuota=?, estado=?, tipopago=?, idfuncionario=?, modo_pago=? WHERE id = $this->intConsecutivo";
            $request = $this->update($sql,[
                $this->strDescripcion,
                $this->strVariableRetencion,
                $this->strFecha,
                $this->strTercero,
                $this->intValorDeuda,
                $this->intCuotas,
                $this->intCuotas,
                $this->intValorCuota,
                "S",
                $this->strVariablePago,
                $this->intContrato,
                $this->strModoPago
            ]);
            return $request;
        }
        public function updateStatus(int $intConsecutivo,string $estado){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "UPDATE humretenempleados SET estado = '$estado' WHERE id = $this->intConsecutivo";
            $request = $this->update($sql,[$estado]);
            return $request;
        }
        public function selectEdit($intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT id,descripcion, id_retencion, fecha, empleado, deuda, ncuotas,
            estado, idfuncionario, modo_pago
            FROM humretenempleados WHERE id = $this->intConsecutivo";
            $request = $this->select($sql);
            if(!empty($request)){
                $sqlDet = "SELECT tipo_pago, cuota, valor,mes, estado
                FROM humretenempleados_det
                WHERE cab_id = $this->intConsecutivo ORDER BY cuota";
                $requestDet = $this->select_all($sqlDet);
                $request['detalle'] = $requestDet;
            }
            return $request;
        }
        public function selectSearch($strFechaInicial,$strFechaFinal,$strDocumento,$intContrato,$strDescripcion){
            $sql = "SELECT *,DATE_FORMAT(fecha,'%d/%m/%Y') as fecha
            FROM humretenempleados WHERE estado != '' AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            AND empleado LIKE '$strDocumento%' AND idfuncionario LIKE '$intContrato%' AND descripcion LIKE '$strDescripcion%'
            ORDER BY id DESC";
            $request = $this->select_all($sql);
            $total = count($request);
            for ($i=0; $i < $total; $i++) {
                $id = $request[$i]['id'];
                $sqlDet = "SELECT COUNT(*) as cuotas_pagas,COALESCE(SUM(valor)) AS total_pagado FROM humretenempleados_det WHERE estado = 'P' AND cab_id = $id";
                $arrDet = $this->select($sqlDet);
                $request[$i]['cuotas_pagas'] = 0;
                $request[$i]['total_pagado'] = 0;
                $request[$i]['is_status'] = $request[$i]['estado'] =="S"? 1 : 0;
                if(!empty($arrDet)){
                    $request[$i]['cuotas_pagas'] = $arrDet['cuotas_pagas'];
                    $request[$i]['total_pagado'] = $arrDet['total_pagado'];
                }
            }
            return $request;
        }
        public function selectVariablesPago(){
            $sql = "SELECT * FROM ccpethumvariables WHERE estado = 'S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectVariablesRetenciones(){
            $sql = "SELECT * FROM humvariablesretenciones WHERE estado = 'S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectVariablesSsf(){
            $sql = "SELECT id as codigo, nombre FROM tesomediodepagossf WHERE estado = 'S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectContratos(){
            $sql = "SELECT c.id as codigo,
            t.cedulanit as tercero,
            CASE
                WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
                ELSE t.razonsocial
            END AS nombre
            FROM hum_contratos c
            INNER JOIN terceros t ON t.cedulanit = c.tercero
            WHERE c.estado != 'TERMINADO'";
            $request = $this->select_all($sql);
            return $request;
        }
    }
?>
