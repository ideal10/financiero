<?php

class ReconocimientoLiquidacionModel extends Mysql {
    private $intComp;
    private $strFecha;
    private $strVigencia;
    private $strTercero;

    public function __construct(){
        parent::__construct();
        $this->intComp = 1;
        $this->strTercero = configBasica()['nit'];
    }

    public function selectData($data){
        $strFechaInicial = $data['fecha_inicial'];
        $strFechaFinal = $data['fecha_final'];
        $vigencia = explode("-",$strFechaInicial)[0];

        $sql = "SELECT 
        cab.idpredial as id,
        cab.codigocatastral as codigo,
        DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha_formato,
        cab.fecha,
        cab.tercero,
        cab.tasapredial as tasa,
        det.predial as predial,
        det.descuentos as descuento,
        det.medioambiente as ambiente
        FROM tesoliquidapredial cab
        INNER JOIN tesoliquidapredial_det det ON det.idpredial = cab.idpredial
        WHERE cab.estado = 'P' AND det.vigliquidada = $vigencia
        AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' ORDER BY cab.idpredial DESC";

        $request = $this->select_all($sql);
        $predios = $this->selectPrediosReconocidos($data);
        $data = [];

        foreach ($request as $req) {
            if(!in_array($req['codigo'],$predios)){
                $tipoPredio = str_starts_with($req['codigo'], "00") ? 21 : 20;
                $req['predial'] = $req['predial'] + $req['descuento'];
                $req['concepto_predio'] = $tipoPredio;
                $req['concepto_ambiental'] = 33;
                $req['nombre'] = getNombreTercero($req['tercero']);
                $data[] = $req;
            }
        }
            
        return $data;
    }

    public function insertDatos($data){
        $nit = configBasica()['nit'];
        $request = $this->selectData($data);

        foreach ($request as $det) {
            $this->strVigencia = explode("-",$det['fecha'])[0];
            $this->strFecha = $det['fecha'];
            $this->insertComprobante();

            $concepto_predio = $det['concepto_predio'];
            $concepto_ambiental = $det['concepto_ambiental'];

            $detalle_predio = $concepto_predio == 21 ? "URBANO" : "RURAL";
            $detalle_ambiental = "AMBIENTAL";

            $cuentasAmbiental = HelperContabilidad::getCuentaContable([
                "tipo"=>"PR",
                "concepto"=>$concepto_ambiental,
                "centro_costo"=>"01",
                "modulo"=>4,
                "doble"=>true 
            ]);

            $cuentasPredio = HelperContabilidad::getCuentaContable([
                "tipo"=>"PR",
                "concepto"=>$concepto_predio,
                "centro_costo"=>"01",
                "modulo"=>4,
                "doble"=>true 
            ]);

            $det['debito_ambiental'] = $cuentasAmbiental[0]['cuenta'];
            $det['credito_ambiental'] = $cuentasAmbiental[1]['cuenta'];
            $det['debito_predio'] = $cuentasPredio[0]['cuenta'];;
            $det['credito_predio'] = $cuentasPredio[1]['cuenta'];

            //Predial
            $this->insertCompDetalleDeb(
                $det['codigo'],
                $det['debito_predio'],
                $det['predial'],
                $detalle_predio
            );

            $this->insertCompDetalleCred(
                $det['codigo'],
                $det['credito_predio'],
                $det['predial'],
                $detalle_predio
            );

            //Ambiental
            $this->insertCompDetalleDeb(
                $det['codigo'],
                $det['debito_ambiental'],
                $det['ambiente'],
                $detalle_ambiental
            );
            $this->insertCompDetalleCred(
                $det['codigo'],
                $det['credito_ambiental'],
                $det['ambiente'],
                $detalle_ambiental
            );
        }
    }

    private function selectPrediosReconocidos($data){
        $strFechaInicial = $data['fecha_inicial'];
        $strFechaFinal = $data['fecha_final'];
        $vigenciaInicial = explode("-",$strFechaInicial)[0];
        $vigenciaFinal = explode("-",$strFechaFinal)[0];

        $sql = "SELECT cedula_catastral FROM comprobante_det
        WHERE vigencia BETWEEN '$vigenciaInicial' AND '$vigenciaFinal' 
        AND cedula_catastral != ''";

        $request = $this->select_all($sql);
        $request = array_column($request,"cedula_catastral");
        return $request;
    }

    private function selectConsecutivoComp(){
        $sql = "SELECT MAX(numerotipo) as consecutivo FROM comprobante_cab WHERE tipo_comp = 1";
        $request = $this->select($sql)['consecutivo']+1;
        return $request;
    }

    private function insertComprobante(){
        $this->intConsecutivo = $this->selectConsecutivoComp();

        $strDescripcion = "RECONOCIMIENTO PREDIAL VIGENCIA ".$this->strVigencia;
        $sql = "INSERT INTO comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,estado)
        VALUES(?,?,?,?,?,?,?,?)";
        
        $request = $this->insert($sql,[$this->intConsecutivo,1,$this->strFecha,$strDescripcion,0,0,0,1]);
        return $request;
    }

    private function insertCompDetalleDeb($cedula,$cuenta,$valor,$detalle){
        $idComprobante =  $this->intComp." ".$this->intConsecutivo;
        $detalle = "RECONOCIMIENTO PREDIAL ".$detalle." VIGENCIA ".$this->strVigencia;
        $sql = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,valdebito,valcredito,estado,
        vigencia,tipo_comp,numerotipo,cedula_catastral)
        VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ? )";

        $request = $this->insert($sql,[
            $idComprobante,
            $cuenta,
            $this->strTercero,
            '01',
            $detalle,
            $valor,
            0,
            1,
            $this->strVigencia,
            $this->intComp,
            $this->intConsecutivo,
            $cedula
        ]);

        return $request;
    }

    private function insertCompDetalleCred($cedula,$cuenta,$valor,$detalle){
        $idComprobante =  $this->intComp." ".$this->intConsecutivo;
        $detalle = "RECONOCIMIENTO PREDIAL ".$detalle." VIGENCIA ".$this->strVigencia;
        $sql = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,valdebito,valcredito,estado,
        vigencia,tipo_comp,numerotipo,cedula_catastral)
        VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ? )";

        $request = $this->insert($sql,[
            $idComprobante,
            $cuenta,
            $this->strTercero,
            '01',
            $detalle,
            0,
            $valor,
            1,
            $this->strVigencia,
            $this->intComp,
            $this->intConsecutivo,
            $cedula
        ]);

        return $request;
    }

    public function deleteDatos($data){
        $strFechaInicial = $data['fecha_inicial'];
        $strFechaFinal = $data['fecha_final'];
        $vigencia = explode("-",$strFechaInicial)[0];

        $sql = "SELECT det.numerotipo,cab.fecha 
        FROM comprobante_det det
        INNER JOIN comprobante_cab cab ON cab.numerotipo = det.numerotipo AND det.tipo_comp=cab.tipo_comp
        WHERE det.cedula_catastral != '' AND det.vigencia = $vigencia AND det.tipo_comp=1
        AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
        GROUP BY det.numerotipo";

        $comprobantes = array_column($this->select_all($sql),'numerotipo');
        $comprobantes = implode(",",$comprobantes);
        
        $this->delete("DELETE FROM comprobante_det WHERE cedula_catastral != '' AND vigencia = $vigencia AND tipo_comp=1");
        $this->delete("DELETE FROM comprobante_cab WHERE YEAR(fecha) = $vigencia AND tipo_comp=1 AND numerotipo IN ($comprobantes)");
    }
}