<?php

class ReconocimientoLiquidacionModel extends Mysql {
    private $intComp;
    private $strFecha;
    private $strVigencia;
    private $strTercero;
    /** @var list<\Modules\Contabilidad\Comprobante\ComprobanteLine> */
    private $arrLineas = [];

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

    /**
     * Writes one type 1 voucher per settlement not yet recognized, each
     * with the next number, through VoucherStore for $strUsuario, all of
     * them in one transaction.
     *
     * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite when a voucher is refused (none is written)
     */
    public function insertDatos($data, string $strUsuario = ""){
        $nit = configBasica()['nit'];
        $request = $this->selectData($data);

        $con = \App\Database::mysqli();
        $store = new \Modules\Contabilidad\Comprobante\ComprobanteStore($con);
        $guard = \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($con), $strUsuario);
        $con->begin_transaction();
        try {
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

            $store->create(
                $this->intComp,
                null,
                $this->strFecha,
                "RECONOCIMIENTO PREDIAL VIGENCIA ".$this->strVigencia,
                $this->arrLineas,
                \Modules\Contabilidad\Comprobante\CabeceraTotals::DebitCredit,
                $guard
            );
        }
            $con->commit();
        } catch (\Throwable $e) {
            $con->rollback();
            throw $e;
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

    /**
     * Starts the lines of the next voucher; VoucherStore gives it the next
     * type 1 number when it is written.
     */
    private function insertComprobante(){
        $this->arrLineas = [];
    }

    private function insertCompDetalleDeb($cedula,$cuenta,$valor,$detalle){
        $detalle = "RECONOCIMIENTO PREDIAL ".$detalle." VIGENCIA ".$this->strVigencia;
        $this->arrLineas[] = \Modules\Contabilidad\Comprobante\ComprobanteLine::of(
            (string) $cuenta,
            (string) $this->strTercero,
            '01',
            $detalle,
            (float) $valor,
            0.0,
            ["cadastral_code"=>(string) $cedula]
        );
    }

    private function insertCompDetalleCred($cedula,$cuenta,$valor,$detalle){
        $detalle = "RECONOCIMIENTO PREDIAL ".$detalle." VIGENCIA ".$this->strVigencia;
        $this->arrLineas[] = \Modules\Contabilidad\Comprobante\ComprobanteLine::of(
            (string) $cuenta,
            (string) $this->strTercero,
            '01',
            $detalle,
            0.0,
            (float) $valor,
            ["cadastral_code"=>(string) $cedula]
        );
    }

    /**
     * Deletes the type 1 recognition vouchers of the date range through
     * VoucherStore for $strUsuario, all of them in one transaction.
     *
     * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite when a voucher is refused (none is deleted)
     */
    public function deleteDatos($data, string $strUsuario = ""){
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
        
        $con = \App\Database::mysqli();
        $store = new \Modules\Contabilidad\Comprobante\ComprobanteStore($con);
        $guard = \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($con), $strUsuario);
        $con->begin_transaction();
        try {
            foreach ($comprobantes as $intNumero) {
                $store->delete(new \Modules\Contabilidad\Comprobante\ComprobanteKey($this->intComp, (int) $intNumero), $guard);
            }
            $con->commit();
        } catch (\Throwable $e) {
            $con->rollback();
            throw $e;
        }
    }
}