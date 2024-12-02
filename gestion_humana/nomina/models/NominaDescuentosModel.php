<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    session_start();
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    class NominaDescuentosModel extends Mysql{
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

        public function insertData(string $strDescripcion,string $strFecha, int $intContrato, float $intValorDeuda,float $intValorCuota,int $intCuotas,
            string $strModoPago, string $strVariablePago, string $strVariableRetencion,string $strTercero ){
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
            $sql="INSERT INTO humretenempleados(descripcion, id_retencion, fecha, empleado, deuda, ncuotas,
            sncuotas, valorcuota, estado, habilitado, tipopago, idfuncionario, modo_pago) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)";
            $request = $this->insert($sql,[
                $this->strDescripcion,
                $this->strVariableRetencion,
                $this->strFecha,
                $this->strTercero,
                $this->intValorDeuda,
                $this->intCuotas,
                $this->intCuotas,
                $this->intValorCuota,
                "S",
                "H",
                $this->strVariablePago,
                $this->intContrato,
                $this->strModoPago
            ]);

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
            $sql = "SELECT * FROM humretenempleados WHERE id = $this->intConsecutivo";
            $request = $this->select($sql);
            $arrMeses = getMeses();
            if(!empty($request)){
                $sqlDet = "SELECT T1.id_nom,T1.id_des,T1.ncta,T1.valor,DATE_FORMAT(T2.fecha,'%d/%m/%Y') as fecha,T2.mes
                FROM humnominaretenemp AS T1
                INNER JOIN humnomina AS T2 ON T1.id_nom = T2.id_nom
                WHERE T1.id = '$this->intConsecutivo' AND T1.estado = 'P' AND T1.tipo_des = 'DS'";
                $requestDet = $this->select_all($sqlDet);
                if(!empty($requestDet)){
                    $totalDet = count($requestDet);
                    for ($i=0; $i < $totalDet ; $i++) {
                        $sqleg = "SELECT T1.id_egreso, T1.ntercero_det, T1.cuentap, DATE_FORMAT(T2.fecha,'%d/%m/%Y') as fecha_egreso
                        FROM tesoegresosnomina_det AS T1
                        INNER JOIN tesoegresosnomina AS T2  ON T1.id_egreso = T2.id_egreso
                        WHERE T1.id_orden = '{$requestDet[$i]['id_nom']}' AND T1.ndes = '$this->intConsecutivo' AND T1.tipo = 'DS'";
                        $arrEgreso = $this->select($sqleg);
                        $mes = intval($requestDet[$i]['mes']);
                        $mes = $mes < 10 ? "0".$mes : $mes;
                        $requestDet[$i]['mes'] = $arrMeses[$mes];
                        $requestDet[$i]['id_egreso'] = $arrEgreso['id_egreso'];
                        $requestDet[$i]['ntercero_det'] = $arrEgreso['ntercero_det'];
                        $requestDet[$i]['cuentap'] = $arrEgreso['cuentap'];
                        $requestDet[$i]['fecha_egreso'] = $arrEgreso['fecha_egreso'];
                    }
                    $request['detalle'] = $requestDet;
                }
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
                $sqlCuotas = "SELECT COUNT(1) as total FROM humnominaretenemp WHERE id = '$id' AND estado = 'P' AND tipo_des = 'DS'";
                $cuotasPagas = $this->select($sqlCuotas)['total'];
                $cuotasFaltantes = $request[$i]['ncuotas'] - $cuotasPagas;
                $estado = $request[$i]['estado'];
                $request[$i]['is_status'] = $estado =="S"? 1 : 0;
                $request[$i]['cuotas_falta'] = $cuotasFaltantes;
                if($cuotasFaltantes == 0 && $request[$i]['estado'] == "S"){
                    $sqlUpdate = "UPDATE humretenempleados SET estado = ?, habilitado = ? WHERE id='$id'";
                    $this->update($sqlUpdate,['P','D']);
                    $estado = "P";
                }
                $request[$i]['estado'];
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
